<?php

namespace App\Http\Controllers\Professional;

use App\Exceptions\InsufficientCreditsException;
use App\Http\Controllers\Controller;
use App\Models\PricingRule;
use App\Models\ProfessionalProfile;
use App\Models\Promotion;
use App\Models\PromotionCampaign;
use App\Services\PromotionService;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    public function __construct(private PromotionService $promotions) {}

    private function profile(Request $request): ProfessionalProfile
    {
        return $request->user()->professionalProfile()->firstOrCreate([]);
    }

    public function index(Request $request, WalletService $wallets): Response
    {
        $profile = $this->profile($request);

        return Inertia::render('professional/Promotions', [
            'balance' => $wallets->walletFor($request->user())->balance,
            'promotions' => Promotion::where('is_active', true)->orderBy('id')->get()->map(fn (Promotion $p) => [
                'id' => $p->id, 'code' => $p->code, 'name' => $p->name, 'type' => $p->type, 'duration_hours' => $p->duration_hours,
                'credits' => PricingRule::current($p->code)?->credits,
                'included' => $this->promotions->isIncludedByPremium($profile, $p),
            ]),
            'specialties' => $profile->specialties()->get(['specialties.id', 'specialties.name']),
            'campaigns' => PromotionCampaign::where('professional_profile_id', $profile->id)->where('ends_at', '>', now())
                ->with(['promotion:id,name', 'specialty:id,name'])->orderBy('ends_at')->get()->map(fn (PromotionCampaign $c) => [
                    'id' => $c->id, 'name' => $c->promotion->name, 'specialty' => $c->specialty?->name,
                    'starts_at' => $c->starts_at->toIso8601String(), 'ends_at' => $c->ends_at->toIso8601String(),
                    'credits_charged' => $c->credits_charged, 'included_by_premium' => $c->included_by_premium,
                ]),
        ]);
    }

    public function activate(Request $request, Promotion $promotion): RedirectResponse
    {
        $specialtyId = $request->validate(['specialty_id' => ['nullable', 'integer']])['specialty_id'] ?? null;

        try {
            $campaign = $this->promotions->activate($this->profile($request), $promotion, $specialtyId);
        } catch (InsufficientCreditsException $e) {
            return back()->with('error', "No tienes créditos suficientes: tienes {$e->balance} y se necesitan {$e->required}.");
        }

        return back()->with('success', $campaign->included_by_premium
            ? 'Promoción activada con tu plan Premium, sin descontar créditos.'
            : "Promoción activada. Se descontaron {$campaign->credits_charged} créditos.");
    }
}
