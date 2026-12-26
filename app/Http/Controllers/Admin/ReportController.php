<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    /** @return array{0: Carbon, 1: Carbon} período (por defecto, los últimos 12 meses) */
    private function period(Request $request): array
    {
        $valid = fn ($v) => is_string($v) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $v);
        $from = $valid($request->query('from')) ? Carbon::createFromFormat('Y-m-d', $request->query('from').'-01')->startOfDay() : now()->subMonths(11)->startOfMonth();
        $to = $valid($request->query('to')) ? Carbon::createFromFormat('Y-m-d', $request->query('to').'-01')->endOfMonth() : now()->endOfMonth();
        if ($from->gt($to) || $from->diffInMonths($to) > 36) {
            $from = $to->copy()->subMonths(11)->startOfMonth();
        }

        return [$from, $to];
    }

    public function index(Request $request): Response
    {
        [$from, $to] = $this->period($request);

        return Inertia::render('admin/Reports', [
            'period' => ['from' => $from->format('Y-m'), 'to' => $to->format('Y-m')],
            'revenue' => $this->reports->revenueByMonth($from, $to),
            'credits' => $this->reports->creditsByMonth($from, $to),
            'outstanding' => $this->reports->outstandingCredits(),
            'funnel' => $this->reports->funnel($from, $to),
            'activity' => $this->reports->activityByMonth($from, $to),
            'categories' => $this->reports->topCategories($from, $to),
            'users' => $this->reports->userStats($from, $to),
        ]);
    }

    /** Exporta el reporte financiero mensual (CSV, separador ';' para Excel en español). */
    public function exportFinancial(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $revenue = collect($this->reports->revenueByMonth($from, $to))->keyBy('month');
        $credits = collect($this->reports->creditsByMonth($from, $to))->keyBy('month');

        return response()->streamDownload(function () use ($revenue, $credits) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea UTF-8
            fputcsv($out, ['Mes', 'Ingresos recargas (Bs)', 'Ingresos Premium (Bs)', 'Ingresos totales (Bs)', 'Créditos emitidos', 'Créditos consumidos', 'Devoluciones (créd.)', 'Promocionales (créd.)'], ';');
            foreach ($revenue as $month => $r) {
                $c = $credits[$month];
                fputcsv($out, [$month, $r['recharges'], $r['premium'], $r['total'], $c['issued'], $c['consumed'], $c['refund'], $c['promotional_credit']], ';');
            }
            fclose($out);
        }, "reporte-financiero-{$from->format('Y-m')}-{$to->format('Y-m')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
