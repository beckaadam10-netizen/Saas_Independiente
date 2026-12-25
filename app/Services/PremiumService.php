<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\PremiumPlan;
use App\Models\PremiumSubscription;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Plan Anual Premium. Da visibilidad y herramientas; NO da créditos ni
 * contrataciones gratis. Al vencer, el profesional vuelve a la modalidad
 * gratuita sin perder datos ni créditos.
 */
class PremiumService
{
    /** @var array<int, PremiumSubscription|null> caché por petición */
    private array $current = [];

    public function __construct(private PaymentService $payments, private AuditLogger $audit) {}

    public function currentSubscription(User $user): ?PremiumSubscription
    {
        if (! array_key_exists($user->id, $this->current)) {
            $this->current[$user->id] = PremiumSubscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>', now())
                ->with('plan.benefits')
                ->orderByDesc('ends_at')
                ->first();
        }

        return $this->current[$user->id];
    }

    public function isPremium(User $user): bool
    {
        return $this->currentSubscription($user) !== null;
    }

    /** Valor de un beneficio para el usuario, o null si no es Premium o el beneficio está inactivo. */
    public function benefit(User $user, string $code): mixed
    {
        $benefit = $this->currentSubscription($user)?->plan?->benefits->first(fn ($b) => $b->code === $code && $b->is_active);

        return $benefit?->typedValue();
    }

    /** Límite efectivo: el del plan si es Premium (y es mayor), si no el gratuito. */
    public function limit(User $user, string $benefitCode, string $freeSettingKey): int
    {
        $free = (int) PlatformSetting::get($freeSettingKey);
        $premium = $this->benefit($user, $benefitCode);

        return is_int($premium) ? max($free, $premium) : $free;
    }

    public function forgetCache(): void
    {
        $this->current = [];
    }

    public function purchase(User $user, string $method, string $reference, UploadedFile $proof): PremiumSubscription
    {
        abort_unless($user->isProfessional(), 404);
        $plan = PremiumPlan::annual();
        if (! $plan || ! $plan->is_active) {
            throw ValidationException::withMessages(['plan' => 'El plan Premium no está disponible en este momento.']);
        }
        if (PremiumSubscription::where('user_id', $user->id)->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['plan' => 'Ya tienes una compra de Premium en revisión.']);
        }

        return $this->payments->withPayment($user, $method, $reference, $proof, (string) $plan->price_bs, fn () => PremiumSubscription::forceCreate([
            'user_id' => $user->id,
            'premium_plan_id' => $plan->id,
            'price_bs' => $plan->price_bs,
            'duration_days' => $plan->duration_days,
            'status' => 'pending',
        ]));
    }

    /** Vence los planes cuyo período terminó. Solo cambia el estado: no borra nada. */
    public function expireDue(): int
    {
        $count = PremiumSubscription::where('status', 'active')->where('ends_at', '<=', now())->update(['status' => 'expired', 'updated_at' => now()]);
        $this->forgetCache();

        return $count;
    }

    public function suspend(PremiumSubscription $subscription, User $admin, string $reason): void
    {
        $this->changeStatus($subscription, 'active', 'suspended', $reason);
    }

    public function reactivate(PremiumSubscription $subscription, User $admin): void
    {
        $this->changeStatus($subscription, 'suspended', 'active', null);
    }

    private function changeStatus(PremiumSubscription $subscription, string $from, string $to, ?string $reason): void
    {
        DB::transaction(function () use ($subscription, $from, $to, $reason) {
            $subscription = PremiumSubscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if ($subscription->status !== $from) {
                throw ValidationException::withMessages(['subscription' => 'Acción no disponible en el estado actual.']);
            }
            $subscription->forceFill(['status' => $to, 'suspension_reason' => $reason])->save();
            $this->audit->record("premium.{$to}", $subscription, ['status' => $from], ['status' => $to, 'reason' => $reason]);
        });
        $this->forgetCache();
    }
}
