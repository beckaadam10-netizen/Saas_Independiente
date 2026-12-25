<?php

namespace App\Models;

use App\Enums\WalletTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * Línea del libro de créditos. Inmutable: no se edita ni se borra.
 *
 * @property int $id
 * @property int $wallet_id
 * @property WalletTransactionType $type
 * @property int $amount
 * @property int $balance_before
 * @property int $balance_after
 */
class WalletTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'type' => WalletTransactionType::class,
            'amount' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Los movimientos de créditos no se modifican: usa un movimiento compensatorio.'));
        static::deleting(fn () => throw new LogicException('Los movimientos de créditos no se eliminan.'));
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function refund(): HasOne
    {
        return $this->hasOne(CreditRefund::class, 'charge_transaction_id');
    }
}
