<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientCreditsException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Professional\WalletController;
use App\Models\PlatformSetting;
use App\Models\PricingRule;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\AuditLogger;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Billeteras y tarifas desde administración. Todo queda auditado. */
class WalletAdminController extends Controller
{
    public function __construct(private WalletService $wallets, private AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q'));
        $pros = User::where('role', 'professional')
            ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%")))
            ->leftJoin('wallets', 'wallets.user_id', '=', 'users.id')
            ->select('users.id', 'users.name', 'users.email', 'wallets.balance')
            ->orderBy('users.name')
            ->paginate(25)->withQueryString();

        return Inertia::render('admin/Wallets', ['professionals' => $pros, 'q' => $search]);
    }

    public function show(User $user): Response
    {
        abort_unless($user->isProfessional(), 404);
        $wallet = $this->wallets->walletFor($user);

        return Inertia::render('admin/WalletShow', [
            'professional' => $user->only(['id', 'name', 'email']),
            'balance' => $wallet->balance,
            'transactions' => $wallet->transactions()->with('refund')->paginate(25)->through(fn (WalletTransaction $t) => WalletController::row($t) + [
                'refundable' => $t->type->isRefundableCharge() && ! $t->refund,
            ]),
        ]);
    }

    /** Ajuste administrativo (+/−) o créditos promocionales (+). Motivo obligatorio. */
    public function adjust(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isProfessional(), 404);
        $data = $request->validate([
            'type' => ['required', 'in:administrative_adjustment,promotional_credit'],
            'credits' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'idempotency_key' => ['required', 'uuid'],
        ], [], ['credits' => 'créditos', 'reason' => 'motivo']);

        $type = WalletTransactionType::from($data['type']);
        if ($type === WalletTransactionType::PromotionalCredit && $data['credits'] < 0) {
            return back()->withErrors(['credits' => 'Los créditos promocionales solo pueden sumar.']);
        }

        try {
            $tx = $data['credits'] > 0
                ? $this->wallets->credit($user, $data['credits'], $type, $data['reason'], 'admin:'.$data['idempotency_key'])
                : $this->wallets->debit($user, abs($data['credits']), $type, $data['reason'], 'admin:'.$data['idempotency_key']);
        } catch (InsufficientCreditsException $e) {
            return back()->withErrors(['credits' => $e->getMessage()]);
        }
        $this->audit->record('credits.adjusted', $tx, null, ['user_id' => $user->id, 'type' => $type->value, 'credits' => $tx->amount, 'reason' => $data['reason']]);

        return back()->with('success', 'Movimiento registrado.');
    }

    public function refund(Request $request, WalletTransaction $transaction): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'motivo'])['reason'];

        try {
            $this->wallets->refund($transaction, $reason, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Créditos devueltos.');
    }

    public function tariffs(): Response
    {
        return Inertia::render('admin/Tariffs', [
            'tariffs' => collect(array_keys(PricingRule::INITIAL))->map(fn ($code) => [
                'code' => $code,
                'current' => PricingRule::current($code)?->only(['name', 'credits', 'valid_from']),
                'history' => PricingRule::where('code', $code)->orderByDesc('valid_from')->limit(10)->get(['credits', 'valid_from', 'valid_to']),
            ]),
            'creditValueBs' => (string) PlatformSetting::get('credit_value_bs'),
        ]);
    }

    /** Cambiar una tarifa cierra la versión vigente y abre una nueva desde ahora (queda el historial). */
    public function updateTariff(Request $request, string $code): RedirectResponse
    {
        abort_unless(array_key_exists($code, PricingRule::INITIAL), 404);
        $credits = (int) $request->validate(['credits' => ['required', 'integer', 'min:0', 'max:100000']], [], ['credits' => 'créditos'])['credits'];

        DB::transaction(function () use ($code, $credits, $request) {
            $current = PricingRule::current($code);
            if ($current && $current->credits === $credits) {
                return;
            }
            $now = now();
            $current?->update(['valid_to' => $now]);
            $new = new PricingRule(['code' => $code, 'name' => PricingRule::INITIAL[$code][0], 'credits' => $credits, 'valid_from' => $now]);
            $new->created_by = $request->user()->id;
            $new->save();
            $this->audit->record('tariff.updated', $new, ['credits' => $current?->credits], ['credits' => $credits]);
        });

        return back()->with('success', 'Tarifa actualizada. Rige desde ahora; el historial se conserva.');
    }

    public function updateCreditValue(Request $request): RedirectResponse
    {
        $value = $request->validate(['value' => ['required', 'regex:/^\d{1,6}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/']], [], ['value' => 'valor del crédito'])['value'];

        DB::transaction(function () use ($value) {
            $setting = PlatformSetting::firstOrNew(['key' => 'credit_value_bs'], ['type' => 'decimal', 'description' => 'Valor comercial de 1 crédito en Bs']);
            $old = $setting->exists ? $setting->value : null;
            $setting->value = number_format((float) $value, 2, '.', '');
            $setting->save();
            $this->audit->record('setting.updated', $setting, ['credit_value_bs' => $old], ['credit_value_bs' => $setting->value]);
        });

        return back()->with('success', 'Valor del crédito actualizado.');
    }
}
