<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $client_id
 * @property int $category_id
 * @property int|null $specialty_id
 * @property string $budget
 * @property float $lat
 * @property float $lng
 * @property int $radius_km
 * @property RequestStatus $status
 * @property int|null $selected_offer_id
 */
class ServiceRequest extends Model
{
    /** client_id, status y selected_offer_id solo los fija el backend. */
    protected $fillable = ['category_id', 'specialty_id', 'title', 'description', 'budget', 'needed_on', 'lat', 'lng', 'address_label', 'radius_km'];

    protected $hidden = ['lat', 'lng', 'address_label'];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'budget' => 'decimal:2',
            'lat' => 'float',
            'lng' => 'float',
            'needed_on' => 'date:Y-m-d',
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'confirmation_due_at' => 'datetime',
            'radius_km' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ServiceRequestAttachment::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(ServiceOffer::class);
    }

    public function hiring(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ServiceHiring::class);
    }

    public function selectedOffer(): BelongsTo
    {
        return $this->belongsTo(ServiceOffer::class, 'selected_offer_id');
    }
}
