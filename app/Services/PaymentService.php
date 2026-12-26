<?php

namespace App\Services;

use App\Contracts\PaidThroughPayment;
use App\Models\CreditPackage;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Recharge;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pagos con comprobante y su revisión. Metaline cobra recargas y Premium;
 * NUNCA el precio de un servicio entre cliente y profesional.
 */
class PaymentService
{
    public function __construct(private AuditLogger $audit) {}

    /** El profesional avisa que pagó el paquete por QR ("Ya pagué"); administración verifica. */
    public function requestRecharge(User $user, CreditPackage $package): Recharge
    {
        abort_unless($user->isProfessional() && $package->is_active, 404);

        if (Recharge::where('user_id', $user->id)->where('status', 'pending')->count() >= PlatformSetting::get('recharge_max_pending')) {
            throw ValidationException::withMessages(['package_id' => 'Tienes recargas en revisión. Espera a que se aprueben antes de solicitar otra.']);
        }

        return $this->withPayment($user, (string) $package->price_bs, function () use ($user, $package) {
            return Recharge::forceCreate([
                'user_id' => $user->id,
                'credit_package_id' => $package->id,
                'package_name' => $package->name,
                'price_bs' => $package->price_bs,
                'credits' => $package->credits,
                'status' => 'pending',
            ]);
        });
    }

    /**
     * Crea el objeto comprado y su pago pendiente (QR, sin comprobante) en una
     * transacción. La referencia la genera el servidor: el código de pago del
     * profesional más un sufijo único, para que administración la ubique en la cuenta.
     *
     * @param  callable(): Model  $createPayable
     */
    public function withPayment(User $user, string $amountBs, callable $createPayable): Model
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $reference = Payment::payerCode($user).'-'.Str::upper(Str::random(6));
            try {
                return DB::transaction(function () use ($user, $reference, $amountBs, $createPayable) {
                    $payable = $createPayable();
                    Payment::forceCreate([
                        'user_id' => $user->id,
                        'payable_type' => $payable->getMorphClass(),
                        'payable_id' => $payable->getKey(),
                        'amount_bs' => $amountBs,
                        'method' => 'qr',
                        'reference' => $reference,
                        'reference_key' => Payment::normalizeReference($reference),
                        'proof_path' => null,
                        'status' => 'pending',
                    ]);
                    $this->audit->record('payment.submitted', $payable, null, ['amount_bs' => $amountBs, 'method' => 'qr', 'reference' => $reference]);

                    return $payable;
                });
            } catch (UniqueConstraintViolationException) {
                // Sufijo repetido (muy improbable): se reintenta con otro.
            }
        }

        throw new \RuntimeException('No se pudo generar una referencia de pago única.');
    }

    /** Aprobación por administración. Idempotente: aprobar dos veces no entrega dos veces. */
    public function approve(Payment $payment, User $admin): void
    {
        DB::transaction(function () use ($payment, $admin) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status === 'approved') {
                return;
            }
            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => 'Este pago ya fue revisado.']);
            }

            /** @var PaidThroughPayment&Model $payable */
            $payable = $payment->payable()->lockForUpdate()->firstOrFail();
            $payable->onPaymentApproved($payment);
            $payment->forceFill(['status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now()])->save();
            Notifier::send($payment->user, 'Pago aprobado', $payable->paymentDescription());
            $this->audit->record('payment.approved', $payment, ['status' => 'pending'], ['status' => 'approved', 'payable' => $payable->paymentDescription()]);
        });
    }

    public function reject(Payment $payment, User $admin, string $reason): void
    {
        $this->void($payment, 'rejected', $reason, $admin);
    }

    /** El dueño cancela un pago aún pendiente. */
    public function cancel(Payment $payment, User $owner): void
    {
        abort_unless($payment->user_id === $owner->id, 404);
        $this->void($payment, 'cancelled', 'Cancelado por el usuario', null);
    }

    private function void(Payment $payment, string $status, string $reason, ?User $admin): void
    {
        DB::transaction(function () use ($payment, $status, $reason, $admin) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => 'Este pago ya fue revisado.']);
            }

            $payment->payable->onPaymentVoided($payment, $status);
            // Se libera el número de transacción para que pueda volver a enviarse correctamente.
            $payment->forceFill([
                'status' => $status,
                'reference_key' => mb_substr($payment->reference_key, 0, 60).":{$status}:{$payment->id}",
                'rejection_reason' => $status === 'rejected' ? $reason : null,
                'reviewed_by' => $admin?->id,
                'reviewed_at' => $admin ? now() : null,
            ])->save();
            if ($status === 'rejected') {
                Notifier::send($payment->user, 'Pago rechazado', "Motivo: {$reason}");
            }
            $this->audit->record("payment.{$status}", $payment, ['status' => 'pending'], ['status' => $status, 'reason' => $reason]);
        });
    }
}
