<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreditPackage;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Services\AuditLogger;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Revisión de pagos, paquetes de recarga e instrucciones de pago. */
class PaymentAdminController extends Controller
{
    public function __construct(private PaymentService $payments, private AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected', 'cancelled'], true) ? $request->query('status') : 'pending';
        $payments = Payment::where('status', $status)->with(['user:id,name,email', 'payable', 'reviewer:id,name'])->oldest()->paginate(25)->withQueryString();
        $qr = PlatformSetting::get('payment_qr_path');

        return Inertia::render('admin/Payments', [
            'status' => $status,
            'payments' => $payments->through(fn (Payment $p) => [
                'id' => $p->id,
                'user' => $p->user->only(['id', 'name', 'email']),
                'description' => $p->payable?->paymentDescription(),
                'amount_bs' => (string) $p->amount_bs,
                'method' => Payment::METHODS[$p->method] ?? $p->method,
                'reference' => $p->reference,
                'payer_code' => Payment::payerCode($p->user),
                'has_proof' => $p->proof_path !== null,
                'status' => $p->status,
                'rejection_reason' => $p->rejection_reason,
                'reviewer' => $p->reviewer?->name,
                'created_at' => $p->created_at->toIso8601String(),
            ]),
            'packages' => CreditPackage::orderBy('sort_order')->orderBy('price_bs')->get(),
            'instructions' => PlatformSetting::get('payment_instructions'),
            'qrUrl' => $qr ? Storage::disk('public')->url($qr) : null,
        ]);
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        $this->payments->approve($payment, $request->user());

        return back()->with('success', 'Pago aprobado y entregado.');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'motivo'])['reason'];
        $this->payments->reject($payment, $request->user(), $reason);

        return back()->with('success', 'Pago rechazado.');
    }

    public function savePackage(Request $request, ?CreditPackage $package = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'price_bs' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'credits' => ['required', 'integer', 'min:1', 'max:1000000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], ['name' => 'nombre', 'price_bs' => 'precio', 'credits' => 'créditos']);

        DB::transaction(function () use ($package, $data) {
            $package ??= new CreditPackage;
            $old = $package->exists ? $package->auditSnapshot() : null;
            $package->fill($data)->save();
            $this->audit->record($old ? 'package.updated' : 'package.created', $package, $old, $package->auditSnapshot());
        });

        return back()->with('success', 'Paquete guardado. Las recargas ya solicitadas conservan su precio original.');
    }

    public function saveInstructions(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'instructions' => ['required', 'string', 'max:2000'],
            'qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [], ['instructions' => 'instrucciones', 'qr' => 'imagen del QR']);

        DB::transaction(function () use ($request, $data) {
            $this->setSetting('payment_instructions', $data['instructions']);
            if ($request->hasFile('qr')) {
                $old = PlatformSetting::get('payment_qr_path');
                $this->setSetting('payment_qr_path', $request->file('qr')->store('payment', 'public'));
                if ($old) {
                    Storage::disk('public')->delete($old);
                }
            }
        });

        return back()->with('success', 'Instrucciones de pago actualizadas.');
    }

    private function setSetting(string $key, string $value): void
    {
        $setting = PlatformSetting::firstOrNew(['key' => $key], ['type' => 'string', 'description' => PlatformSetting::DEFAULTS[$key]['description']]);
        $old = $setting->exists ? $setting->value : null;
        $setting->value = $value;
        $setting->save();
        $this->audit->record('setting.updated', $setting, [$key => $old], [$key => $value]);
    }
}
