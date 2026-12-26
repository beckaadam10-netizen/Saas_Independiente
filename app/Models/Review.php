<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    public const TO_PROFESSIONAL = 'client_to_professional';

    public const TO_CLIENT = 'professional_to_client';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'hidden_at' => 'datetime'];
    }

    public function hiring(): BelongsTo
    {
        return $this->belongsTo(ServiceHiring::class, 'service_hiring_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }

    public function scopeVisible(Builder $q): void
    {
        $q->whereNull('hidden_at');
    }
}
