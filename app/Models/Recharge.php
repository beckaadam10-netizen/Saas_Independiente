<?php

namespace App\Models;

use App\Contracts\PaidThroughPayment;
use App\Enums\WalletTransactionType;
use App\Services\WalletService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * @property int $id
 * @property int $user_id
 * @property int $credits
 * @property string $status
 */
class Recharge extends Model implements PaidThroughPayment
{
    public const STATUS_LABELS = ['pending' => 'En revisión', 'approved' => 'Aprobada', 'rejected' => 'Rechazada', 'cancelled' => 'Cancelada'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['price_bs' => 'decimal:2', 'credits' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payable');
    }

    /** Acredita los créditos una sola vez (clave recharge:{id}). */
    public function onPaymentApproved(Payment $payment): void
    {
        if ($this->status === 'approved') {
            return;
        }
        $tx = app(WalletService::class)->credit($this->user, $this->credits, WalletTransactionType::Recharge, "Recarga {$this->package_name}", "recharge:{$this->id}", $this);
        $this->forceFill(['status' => 'approved', 'wallet_transaction_id' => $tx->id])->save();
    }

    public function onPaymentVoided(Payment $payment, string $status): void
    {
        $this->forceFill(['status' => $status])->save();
    }

    public function paymentDescription(): string
    {
        return "Recarga {$this->package_name}: {$this->credits} créditos";
    }
}