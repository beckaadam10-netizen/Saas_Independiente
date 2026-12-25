<?php

namespace App\Models;

use App\Enums\HiringStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $service_request_id
 * @property int $client_id
 * @property int $professional_profile_id
 * @property HiringStatus $status
 * @property int $credits_charged
 * @property int $wallet_transaction_id
 */
class ServiceHiring extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => HiringStatus::class,
            'agreed_amount' => 'decimal:2',
            'credits_charged' => 'integer',
            'confirmed_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(ServiceOffer::class, 'service_offer_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class, 'professional_profile_id');
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'wallet_transaction_id');
    }

    public function involves(User $user): bool
    {
        return $this->client_id === $user->id || $this->professional?->user_id === $user->id;
    }
}
