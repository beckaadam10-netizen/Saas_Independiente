<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    public const TYPES = [
        'no_show' => 'La otra parte no se presentó',
        'quality' => 'Problema con la calidad del trabajo',
        'behavior' => 'Comportamiento inapropiado',
        'refund_request' => 'Solicitud de devolución de créditos',
        'other' => 'Otro',
    ];

    public const STATUS_LABELS = ['open' => 'Abierto', 'resolved' => 'Resuelto', 'rejected' => 'Rechazado'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['credits_refunded' => 'boolean', 'resolved_at' => 'datetime'];
    }

    public function hiring(): BelongsTo
    {
        return $this->belongsTo(ServiceHiring::class, 'service_hiring_id');
    }

    public function complainant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'complainant_id');
    }
}
