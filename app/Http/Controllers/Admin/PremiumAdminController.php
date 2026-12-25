<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PremiumBenefit;
use App\Models\PremiumPlan;
use App\Models\PremiumSubscription;
use App\Services\AuditLogger;
use App\Services\PremiumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Plan Premium, beneficios y suscripciones. Los pagos se aprueban en Administración > Pagos. */
class PremiumAdminController extends Controller
{
    public function __construct(private PremiumService $premium, private AuditLogger $audit) {}

    public function index(): Response
    {
        $plan = PremiumPlan::annual()?->load('benefits');

        return Inertia::render('admin/Premium', [
            'plan' => $plan,
            'subscriptions' => PremiumSubscription::whereIn('status', ['active', 'suspended', 'pending'])
                ->with('user:id,name,email')->orderBy('ends_at')->paginate(30)
                ->through(fn (PremiumSubscription $s) => [
                    'id' => $s->id, 'user' => $s->user->only(['id', 'name', 'email']), 'status' => $s->status,
                    'status_label' => PremiumSubscription::STATUS_LABELS[$s->status] ?? $s->status,
                    'starts_at' => $s->starts_at?->toIso8601String(), 'ends_at' => $s->ends_at?->toIso8601String(),
                    'suspension_reason' => $s->suspension_reason,
                ]),
        ]);
    }

    public function updatePlan(Request $request): RedirectResponse
    {
        $plan = PremiumPlan::annual() ?? abort(404);
        $data = $request->validate([
            'price_bs' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'is_active' => ['required', 'boolean'],
        ], [], ['price_bs' => 'precio', 'duration_days' => 'duración']);

        DB::transaction(function () use ($plan, $data) {
            $old = $plan->auditSnapshot();
            $plan->update($data);
            $this->audit->record('premium_plan.updated', $plan, $old, $plan->auditSnapshot());
        });

        return back()->with('success', 'Plan actualizado. Las compras anteriores conservan su precio y duración.');
    }

    public function updateBenefit(Request $request, PremiumBenefit $benefit): RedirectResponse
    {
        $data = $request->validate(['value' => ['required', 'string', 'max:500'], 'is_active' => ['required', 'boolean']]);

        $valid = match ($benefit->type) {
            'int' => ctype_digit($data['value']),
            'bool' => in_array($data['value'], ['true', 'false'], true),
            'json' => is_array(json_decode($data['value'], true)),
            default => true,
        };
        if (! $valid) {
            throw ValidationException::withMessages(['value' => "Valor inválido para un beneficio de tipo {$benefit->type}."]);
        }

        DB::transaction(function () use ($benefit, $data) {
            $old = $benefit->only(['value', 'is_active']);
            $benefit->update($data);
            $this->audit->record('premium_benefit.updated', $benefit, $old, $benefit->only(['value', 'is_active']));
        });

        return back()->with('success', 'Beneficio actualizado.');
    }

    public function suspend(Request $request, PremiumSubscription $subscription): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'motivo'])['reason'];
        $this->premium->suspend($subscription, $request->user(), $reason);

        return back()->with('success', 'Plan suspendido.');
    }

    public function reactivate(Request $request, PremiumSubscription $subscription): RedirectResponse
    {
        $this->premium->reactivate($subscription, $request->user());

        return back()->with('success', 'Plan reactivado.');
    }
}
