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
            'payerCode' => Payment::payerCode($request->user()),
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
        ], [], ['package_id' => 'paquete']);

        $this->payments->requestRecharge($request->user(), CreditPackage::findOrFail($data['package_id']));

        return back()->with('success', 'Gracias. Acreditaremos los créditos cuando administración verifique tu pago.');
    }

    public function cancel(Request $request, int $id): RedirectResponse
    {
        $recharge = Recharge::where('user_id', $request->user()->id)->with('payment')->findOrFail($id);
        $this->payments->cancel($recharge->payment, $request->user());

        return back()->with('success', 'Recarga cancelada.');
    }
}
