<?php

namespace App\Http\Controllers\Professional;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\PricingRule;
use App\Models\Promotion;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Billetera del propio profesional (solo lectura: los créditos se mueven por recargas y cobros). */
class WalletController extends Controller
{
    public function __invoke(Request $request, WalletService $wallets): Response
    {
        $wallet = $wallets->walletFor($request->user());
        // La tarifa de una promoción desactivada no se muestra: no se puede comprar.
        $inactivePromotions = Promotion::where('is_active', false)->pluck('code')->all();

        return Inertia::render('professional/Wallet', [
            'balance' => $wallet->balance,
            'creditValueBs' => (string) PlatformSetting::get('credit_value_bs'),
            'tariffs' => collect(array_keys(PricingRule::INITIAL))
                ->reject(fn ($code) => in_array($code, $inactivePromotions, true))
                ->map(fn ($code) => PricingRule::current($code))->filter()
                ->map(fn (PricingRule $r) => ['code' => $r->code, 'name' => $r->name, 'credits' => $r->credits])->values(),
            'transactions' => $wallet->transactions()->paginate(25)->through(fn (WalletTransaction $t) => self::row($t)),
        ]);
    }

    public static function row(WalletTransaction $t): array
    {
        return [
            'id' => $t->id,
            'type' => $t->type->value,
            'type_label' => $t->type->label(),
            'amount' => $t->amount,
            'balance_before' => $t->balance_before,
            'balance_after' => $t->balance_after,
            'reason' => $t->reason,
            'status' => $t->status,
            'created_at' => $t->created_at->toIso8601String(),
        ];
    }
}
