<?php

namespace App\Services;

use App\Enums\HiringStatus;
use App\Models\PlatformSetting;
use App\Support\Money;
use Brick\Math\BigDecimal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Reportes calculados SIEMPRE desde los registros (pagos aprobados, libro de
 * créditos, solicitudes, contrataciones). Ninguna cifra se ingresa a mano.
 */
class ReportService
{
    /** @return list<string> meses 'YYYY-MM' del período */
    public static function months(Carbon $from, Carbon $to): array
    {
        $out = [];
        for ($d = $from->copy()->startOfMonth(); $d->lte($to); $d->addMonth()) {
            $out[] = $d->format('Y-m');
        }

        return $out;
    }

    /** Ingresos (Bs) por mes desde pagos APROBADOS, separados por concepto. */
    public function revenueByMonth(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('payments')->where('status', 'approved')
            ->whereBetween('reviewed_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(reviewed_at, '%Y-%m') AS ym, payable_type, SUM(amount_bs) AS total")
            ->groupBy('ym', 'payable_type')->get();

        $out = [];
        foreach (self::months($from, $to) as $ym) {
            $out[$ym] = ['month' => $ym, 'recharges' => BigDecimal::zero(), 'premium' => BigDecimal::zero()];
        }
        foreach ($rows as $r) {
            $key = $r->payable_type === 'premium_subscription' ? 'premium' : 'recharges';
            $out[$r->ym][$key] = $out[$r->ym][$key]->plus(Money::of((string) $r->total));
        }

        return array_values(array_map(fn ($m) => [
            'month' => $m['month'],
            'recharges' => Money::str($m['recharges']),
            'premium' => Money::str($m['premium']),
            'total' => Money::str($m['recharges']->plus($m['premium'])),
        ], $out));
    }

    /** Créditos que entran y que se consumen por mes, por tipo de movimiento. */
    public function creditsByMonth(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('wallet_transactions')->whereBetween('created_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS ym, type, SUM(amount) AS total")
            ->groupBy('ym', 'type')->get();

        $types = ['recharge', 'promotional_credit', 'refund', 'administrative_adjustment', 'hiring_charge', 'promotion_charge'];
        $out = [];
        foreach (self::months($from, $to) as $ym) {
            $out[$ym] = ['month' => $ym] + array_fill_keys($types, 0);
        }
        foreach ($rows as $r) {
            $out[$r->ym][$r->type] = (int) $r->total;
        }

        return array_values(array_map(fn ($m) => $m + [
            'issued' => $m['recharge'] + $m['promotional_credit'] + $m['refund'] + max(0, $m['administrative_adjustment']),
            'consumed' => -($m['hiring_charge'] + $m['promotion_charge']) + max(0, -$m['administrative_adjustment']),
        ], $out));
    }

    /**
     * Créditos en circulación: suma de saldos. Valorizados al valor vigente del
     * crédito son un dato de referencia del servicio cobrado aún no utilizado.
     */
    public function outstandingCredits(): array
    {
        $credits = (int) DB::table('wallets')->sum('balance');
        $value = Money::of((string) PlatformSetting::get('credit_value_bs'));

        return ['credits' => $credits, 'value_bs' => Money::str($value->multipliedBy($credits)), 'credit_value_bs' => Money::str($value)];
    }

    public function funnel(Carbon $from, Carbon $to): array
    {
        $requests = DB::table('service_requests')->whereBetween('created_at', [$from, $to]);
        $total = (clone $requests)->count();
        $withOffers = (clone $requests)->whereExists(fn ($q) => $q->selectRaw(1)->from('service_offers')->whereColumn('service_offers.service_request_id', 'service_requests.id'))->count();
        $hired = (clone $requests)->whereExists(fn ($q) => $q->selectRaw(1)->from('service_hirings')->whereColumn('service_hirings.service_request_id', 'service_requests.id'))->count();
        $completed = (clone $requests)->whereExists(fn ($q) => $q->selectRaw(1)->from('service_hirings')->whereColumn('service_hirings.service_request_id', 'service_requests.id')->where('service_hirings.status', HiringStatus::Completed->value))->count();

        return [
            ['stage' => 'Solicitudes publicadas', 'count' => $total],
            ['stage' => 'Con al menos una oferta', 'count' => $withOffers],
            ['stage' => 'Contratadas', 'count' => $hired],
            ['stage' => 'Completadas', 'count' => $completed],
        ];
    }

    public function activityByMonth(Carbon $from, Carbon $to): array
    {
        $req = DB::table('service_requests')->whereBetween('created_at', [$from, $to])->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c")->groupBy('ym')->pluck('c', 'ym');
        $hir = DB::table('service_hirings')->whereBetween('confirmed_at', [$from, $to])->selectRaw("DATE_FORMAT(confirmed_at, '%Y-%m') AS ym, COUNT(*) AS c")->groupBy('ym')->pluck('c', 'ym');

        return array_map(fn ($ym) => ['month' => $ym, 'requests' => (int) ($req[$ym] ?? 0), 'hirings' => (int) ($hir[$ym] ?? 0)], self::months($from, $to));
    }

    public function topCategories(Carbon $from, Carbon $to, int $limit = 8): array
    {
        return DB::table('service_requests as r')
            ->join('categories as c', 'c.id', '=', 'r.category_id')
            ->leftJoin('service_hirings as h', 'h.service_request_id', '=', 'r.id')
            ->whereBetween('r.created_at', [$from, $to])
            ->selectRaw('c.name, COUNT(DISTINCT r.id) AS requests, COUNT(DISTINCT h.id) AS hirings')
            ->groupBy('c.id', 'c.name')->orderByDesc('requests')->limit($limit)->get()
            ->map(fn ($r) => ['name' => $r->name, 'requests' => (int) $r->requests, 'hirings' => (int) $r->hirings])->all();
    }

    public function userStats(Carbon $from, Carbon $to): array
    {
        return [
            'new_clients' => DB::table('users')->where('role', 'client')->whereBetween('created_at', [$from, $to])->count(),
            'new_professionals' => DB::table('users')->where('role', 'professional')->whereBetween('created_at', [$from, $to])->count(),
            'active_premium' => DB::table('premium_subscriptions')->where('status', 'active')->where('starts_at', '<=', now())->where('ends_at', '>', now())->distinct()->count('user_id'),
        ];
    }

    /** Estadísticas de un profesional. Las "completas" (mensuales) son beneficio Premium. */
    public function professionalStats(int $profileId, int $userId, bool $advanced): array
    {
        $offers = DB::table('service_offers')->where('professional_profile_id', $profileId);
        $hirings = DB::table('service_hirings')->where('professional_profile_id', $profileId);
        $sent = (clone $offers)->count();
        $won = (clone $hirings)->count();

        $basic = [
            'offers_sent' => $sent,
            'hirings' => $won,
            'completed' => (clone $hirings)->where('status', HiringStatus::Completed->value)->count(),
            'rating' => ReviewService::summaryFor($userId),
        ];
        if (! $advanced) {
            return ['basic' => $basic, 'advanced' => null];
        }

        $from = now()->subMonths(11)->startOfMonth();
        $to = now()->endOfMonth();
        $offersByMonth = (clone $offers)->whereBetween('created_at', [$from, $to])->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c")->groupBy('ym')->pluck('c', 'ym');
        $hiringsByMonth = (clone $hirings)->whereBetween('confirmed_at', [$from, $to])->selectRaw("DATE_FORMAT(confirmed_at, '%Y-%m') AS ym, COUNT(*) AS c")->groupBy('ym')->pluck('c', 'ym');
        $wallet = DB::table('wallets')->where('user_id', $userId)->value('id');
        $spent = $wallet ? (int) -DB::table('wallet_transactions')->where('wallet_id', $wallet)->whereIn('type', ['hiring_charge', 'promotion_charge'])->sum('amount') : 0;
        $refunded = $wallet ? (int) DB::table('wallet_transactions')->where('wallet_id', $wallet)->where('type', 'refund')->sum('amount') : 0;

        return ['basic' => $basic, 'advanced' => [
            'win_rate' => $sent ? round($won * 100 / $sent, 1) : null,
            'credits_spent' => $spent - $refunded,
            'monthly' => array_map(fn ($ym) => ['month' => $ym, 'offers' => (int) ($offersByMonth[$ym] ?? 0), 'hirings' => (int) ($hiringsByMonth[$ym] ?? 0)], self::months($from, $to)),
        ]];
    }
}
