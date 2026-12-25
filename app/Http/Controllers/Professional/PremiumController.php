<?php

namespace App\Http\Controllers\Professional;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\PremiumPlan;
use App\Models\PremiumSubscription;
use App\Services\PremiumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PremiumController extends Controller
{
    public function __construct(private PremiumService $premium) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $plan = PremiumPlan::annual()?->load(['benefits' => fn ($q) => $q->where('is_active', true)]);
        $current = $this->premium->currentSubscription($user);
        $qr = PlatformSetting::get('payment_qr_path');

        return Inertia::render('professional/Premium', [
            'plan' => $plan ? [
                'name' => $plan->name, 'price_bs' => (string) $plan->price_bs, 'duration_days' => $plan->duration_days, 'is_active' => $plan->is_active,
                'benefits' => $plan->benefits->map(fn ($b) => ['label' => $b->label, 'type' => $b->type, 'value' => $b->type === 'json' ? null : $b->value])->values(),
            ] : null,
            'current' => $current ? ['starts_at' => $current->starts_at->toIso8601String(), 'ends_at' => $current->ends_at->toIso8601String(), 'days_left' => (int) ceil(now()->diffInDays($current->ends_at))] : null,
            'subscriptions' => PremiumSubscription::where('user_id', $user->id)->with('payment')->latest()->limit(10)->get()->map(fn (PremiumSubscription $s) => [
                'id' => $s->id, 'status' => $s->status, 'status_label' => PremiumSubscription::STATUS_LABELS[$s->status] ?? $s->status,
                'price_bs' => (string) $s->price_bs, 'starts_at' => $s->starts_at?->toIso8601String(), 'ends_at' => $s->ends_at?->toIso8601String(),
                'rejection_reason' => $s->payment?->rejection_reason, 'payment_id' => $s->payment?->id,
            ]),
            'hasPending' => PremiumSubscription::where('user_id', $user->id)->where('status', 'pending')->exists(),
            'instructions' => PlatformSetting::get('payment_instructions'),
            'qrUrl' => $qr ? Storage::disk('public')->url($qr) : null,
            'methods' => Payment::METHODS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'reference' => ['required', 'string', 'min:4', 'max:80'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [], ['method' => 'método de pago', 'reference' => 'número de transacción', 'proof' => 'comprobante']);

        $this->premium->purchase($request->user(), $data['method'], $data['reference'], $request->file('proof'));

        return back()->with('success', 'Recibimos tu comprobante. Activaremos tu plan Premium cuando se verifique el pago.');
    }
}
