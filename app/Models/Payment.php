<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Pago con comprobante pendiente de revisión por administración.
 *
 * @property int $id
 * @property int $user_id
 * @property string $status
 */
class Payment extends Model
{
    public const METHODS = ['qr' => 'Pago por QR', 'bank_transfer' => 'Transferencia bancaria'];

    protected $guarded = ['*'];

    protected $hidden = ['proof_path', 'reference_key'];

    protected function casts(): array
    {
        return ['amount_bs' => 'decimal:2', 'reviewed_at' => 'datetime'];
    }

    /** Código fijo del profesional para escribir en el concepto del pago por QR. */
    public static function payerCode(User $user): string
    {
        return 'MTL-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);
    }

    public static function normalizeReference(string $reference): string
    {
        return mb_strtoupper(preg_replace('/[\s\-_.\/]+/', '', $reference));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
