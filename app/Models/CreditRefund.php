<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditRefund extends Model
{
    protected $guarded = ['*'];

    public function charge(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'charge_transaction_id');
    }

    public function refundTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'refund_transaction_id');
    }
}
