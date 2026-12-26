<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\ServiceHiring;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reclamos sobre una contratación. Con la política por defecto
 * (claim_review), devolver los créditos de una contratación requiere que
 * administración resuelva un reclamo y decida la devolución.
 */
class ComplaintService
{
    public function __construct(private WalletService $wallets, private AuditLogger $audit) {}

    public function open(ServiceHiring $hiring, User $user, string $type, string $description): Complaint
    {
        $hiring->loadMissing('professional');
        abort_unless($hiring->involves($user), 404);

        return DB::transaction(function () use ($hiring, $user, $type, $description) {
            ServiceHiring::whereKey($hiring->id)->lockForUpdate()->first();
            if (Complaint::where('service_hiring_id', $hiring->id)->where('complainant_id', $user->id)->where('status', 'open')->exists()) {
                throw ValidationException::withMessages(['description' => 'Ya tienes un reclamo abierto sobre esta contratación.']);
            }
            $complaint = Complaint::forceCreate([
                'service_hiring_id' => $hiring->id,
                'complainant_id' => $user->id,
                'type' => $type,
                'description' => $description,
                'status' => 'open',
            ]);
            $this->audit->record('complaint.opened', $complaint, null, ['hiring_id' => $hiring->id, 'type' => $type]);

            return $complaint;
        });
    }

    /** Resuelve (o rechaza) un reclamo. Si se aprueba la devolución, se devuelven los créditos del cobro una sola vez. */
    public function resolve(Complaint $complaint, User $admin, string $status, string $resolution, bool $refund): void
    {
        DB::transaction(function () use ($complaint, $admin, $status, $resolution, $refund) {
            $complaint = Complaint::whereKey($complaint->id)->lockForUpdate()->firstOrFail();
            if ($complaint->status !== 'open') {
                throw ValidationException::withMessages(['resolution' => 'Este reclamo ya fue resuelto.']);
            }

            $refunded = false;
            if ($status === 'resolved' && $refund) {
                $charge = $complaint->hiring->charge;
                if ($charge->refund()->exists()) {
                    throw ValidationException::withMessages(['refund' => 'Los créditos de esta contratación ya fueron devueltos.']);
                }
                $this->wallets->refund($charge, "Reclamo #{$complaint->id}: {$resolution}", $admin);
                $refunded = true;
            }

            $complaint->forceFill([
                'status' => $status, 'resolution' => $resolution, 'credits_refunded' => $refunded,
                'resolved_by' => $admin->id, 'resolved_at' => now(),
            ])->save();
            $this->audit->record("complaint.{$status}", $complaint, ['status' => 'open'], ['status' => $status, 'refunded' => $refunded, 'resolution' => $resolution]);

            Notifier::send($complaint->complainant, 'Tu reclamo fue revisado', $status === 'resolved' ? 'Resolvimos tu reclamo.' : 'Tu reclamo fue rechazado.');
            if ($refunded) {
                $credits = abs($charge->amount);
                Notifier::send($complaint->hiring->professional->user, 'Créditos devueltos', "Te devolvimos {$credits} créditos por un reclamo resuelto.");
            }
        });
    }
}
