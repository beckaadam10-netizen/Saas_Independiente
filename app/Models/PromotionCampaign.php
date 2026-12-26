<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionCampaign extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'credits_charged' => 'integer', 'included_by_premium' => 'boolean'];
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class, 'professional_profile_id');
    }

    /** Vigente ahora (la vigencia la define el tiempo, no solo el estado). */
    public function scopeRunning(Builder $q): void
    {
        $q->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }
}
