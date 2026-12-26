<?php

namespace App\Services;

use App\Enums\WalletTransactionType;
use App\Models\PricingRule;
use App\Models\ProfessionalProfile;
use App\Models\Promotion;
use App\Models\PromotionCampaign;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Compra/activación de promociones. Gratuitos pagan créditos (tarifa vigente);
 * Premium activa sin descuento las promociones incluidas en su plan.
 */
class PromotionService
{
    public function __construct(private WalletService $wallets, private PremiumService $premium, private AuditLogger $audit) {}

    public function isIncludedByPremium(ProfessionalProfile $profile, Promotion $promotion): bool
    {
        $included = $this->premium->benefit($profile->user, 'included_promotions');

        return is_array($included) && in_array($promotion->code, $included, true);
    }

    public function activate(ProfessionalProfile $profile, Promotion $promotion, ?int $specialtyId = null): PromotionCampaign
    {
        if (! $promotion->is_active) {
            throw ValidationException::withMessages(['promotion' => 'Esta promoción no está disponible.']);
        }
        if ($promotion->type === 'specialty') {
            if (! $specialtyId || ! $profile->specialties()->where('specialties.id', $specialtyId)->exists()) {
                throw ValidationException::withMessages(['specialty_id' => 'Elige una de tus especialidades.']);
            }
        } else {
            $specialtyId = null;
        }

        return DB::transaction(function () use ($profile, $promotion, $specialtyId) {
            ProfessionalProfile::whereKey($profile->id)->lockForUpdate()->first();
            $included = $this->isIncludedByPremium($profile, $promotion);

            // Misma promoción (y especialidad) vigente o en cola: la nueva empieza al terminar la última.
            $lastEnd = PromotionCampaign::where('professional_profile_id', $profile->id)
                ->where('promotion_id', $promotion->id)
                ->where('specialty_id', $specialtyId)
                ->where('ends_at', '>', now())
                ->max('ends_at');

            if ($included && $lastEnd) {
                throw ValidationException::withMessages(['promotion' => 'Ya tienes esta promoción activa con tu plan Premium.']);
            }

            $start = $lastEnd ? Carbon::parse($lastEnd) : now();
            $campaign = PromotionCampaign::forceCreate([
                'professional_profile_id' => $profile->id,
                'promotion_id' => $promotion->id,
                'specialty_id' => $specialtyId,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addHours($promotion->duration_hours),
                'credits_charged' => 0,
                'included_by_premium' => $included,
                'status' => 'active',
            ]);

            if (! $included) {
                $credits = PricingRule::creditsFor($promotion->code);
                $tx = $this->wallets->debit($profile->user, $credits, WalletTransactionType::PromotionCharge, $promotion->name, "promotion:{$campaign->id}", $campaign);
                $campaign->forceFill(['credits_charged' => $credits, 'wallet_transaction_id' => $tx->id])->save();
            }

            $this->audit->record('promotion.activated', $campaign, null, [
                'code' => $promotion->code, 'credits' => $campaign->credits_charged, 'included_by_premium' => $included,
                'ends_at' => $campaign->ends_at->toDateTimeString(),
            ]);

            return $campaign;
        });
    }

    public function expireDue(): int
    {
        return PromotionCampaign::where('status', 'active')->where('ends_at', '<=', now())->update(['status' => 'expired', 'updated_at' => now()]);
    }
}
