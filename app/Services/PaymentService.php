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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Pagos con comprobante y su revisión. Metaline cobra recargas y Premium;
 * NUNCA el precio de un servicio entre cliente y profesional.
 */
class PaymentService
{
    public function __construct(private AuditLogger $audit) {}

    /** El profesional solicita una recarga con su comprobante. */
    public function requestRecharge(User $user, CreditPackage $package, string $method, string $reference, UploadedFile $proof): Recharge
    {
        abort_unless($user->isProfessional() && $package->is_active, 404);

        if (Recharge::where('user_id', $user->id)->where('status', 'pending')->count() >= PlatformSetting::get('recharge_max_pending')) {
            throw ValidationException::withMessages(['package_id' => 'Tienes recargas en revisión. Espera a que se aprueben antes de solicitar otra.']);
        }

        return $this->withPayment($user, $method, $reference, $proof, (string) $package->price_bs, function () use ($user, $package) {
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
     * Crea el objeto comprado y su pago pendiente en una transacción. El
     * número de transacción normalizado es único: el mismo pago no se usa dos veces.
     *
     * @param  callable(): Model  $createPayable
     */
    public function withPayment(User $user, string $method, string $reference, UploadedFile $proof, string $amountBs, callable $createPayable): Model
    {
        $key = Payment::normalizeReference($reference);
        if (Payment::where('method', $method)->where('reference_key', $key)->exists()) {
            throw ValidationException::withMessages(['reference' => 'Ese número de transacción ya fue registrado.']);
        }

        $path = $proof->store("payments/{$user->id}", 'local');

        try {
            return DB::transaction(function () use ($user, $method, $reference, $key, $path, $amountBs, $createPayable) {
                $payable = $createPayable();
                Payment::forceCreate([
                    'user_id' => $user->id,
                    'payable_type' => $payable->getMorphClass(),
                    'payable_id' => $payable->getKey(),
                    'amount_bs' => $amountBs,
                    'method' => $method,
                    'reference' => trim($reference),
                    'reference_key' => $key,
                    'proof_path' => $path,
                    'status' => 'pending',
                ]);
                $this->audit->record('payment.submitted', $payable, null, ['amount_bs' => $amountBs, 'method' => $method, 'reference' => trim($reference)]);

                return $payable;
            });
        } catch (UniqueConstraintViolationException) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages(['reference' => 'Ese número de transacción ya fue registrado.']);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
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
