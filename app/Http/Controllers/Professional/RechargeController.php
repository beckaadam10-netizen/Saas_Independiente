<?php

namespace App\Http\Controllers\Professional;

use App\Http\Controllers\Controller;
use App\Models\CreditPackage;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Recharge;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RechargeController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request): Response
    {
        $qr = PlatformSetting::get('payment_qr_path');

        return Inertia::render('professional/Recharges', [
            'packages' => CreditPackage::where('is_active', true)->orderBy('sort_order')->orderBy('price_bs')->get(['id', 'name', 'price_bs', 'credits']),
            'instructions' => PlatformSetting::get('payment_instructions'),
            'qrUrl' => $qr ? Storage::disk('public')->url($qr) : null,
            'methods' => Payment::METHODS,
            'recharges' => Recharge::where('user_id', $request->user()->id)->with('payment')->latest()->limit(30)->get()->map(fn (Recharge $r) => [
                'id' => $r->id,
                'package_name' => $r->package_name,
                'price_bs' => (string) $r->price_bs,
                'credits' => $r->credits,
                'status' => $r->status,
                'status_label' => Recharge::STATUS_LABELS[$r->status] ?? $r->status,
                'reference' => $r->payment?->reference,
                'rejection_reason' => $r->payment?->rejection_reason,
                'created_at' => $r->created_at->toIso8601String(),
                'payment_id' => $r->payment?->id,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', Rule::exists('credit_packages', 'id')->where('is_active', true)],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'reference' => ['required', 'string', 'min:4', 'max:80'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [], ['package_id' => 'paquete', 'method' => 'método de pago', 'reference' => 'número de transacción', 'proof' => 'comprobante']);

        $this->payments->requestRecharge($request->user(), CreditPackage::findOrFail($data['package_id']), $data['method'], $data['reference'], $request->file('proof'));

        return back()->with('success', 'Recibimos tu comprobante. Acreditaremos los créditos cuando se verifique el pago.');
    }

    public function cancel(Request $request, int $id): RedirectResponse
    {
        $recharge = Recharge::where('user_id', $request->user()->id)->with('payment')->findOrFail($id);
        $this->payments->cancel($recharge->payment, $request->user());

        return back()->with('success', 'Recarga cancelada.');
    }
}
