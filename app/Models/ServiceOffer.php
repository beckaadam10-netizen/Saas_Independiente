<?php

namespace App\Models;

use App\Enums\OfferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $service_request_id
 * @property int $professional_profile_id
 * @property string $amount
 * @property OfferStatus $status
 */
class ServiceOffer extends Model
{
    protected $fillable = ['amount', 'message'];

    protected function casts(): array
    {
        return ['status' => OfferStatus::class, 'amount' => 'decimal:2'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class, 'professional_profile_id');
    }
}
