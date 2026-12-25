<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceArea extends Model
{
    protected $fillable = ['label', 'lat', 'lng', 'radius_km'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'radius_km' => 'integer'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class, 'professional_profile_id');
    }
}
