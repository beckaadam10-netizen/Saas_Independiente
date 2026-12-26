<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $user_id
 * @property \Illuminate\Support\Carbon|null $verified_at
 */
class ProfessionalProfile extends Model
{
    /** verified_at NO es asignable: solo administración lo fija. */
    protected $fillable = ['headline', 'bio', 'years_experience', 'city', 'is_available'];

    protected function casts(): array
    {
        return ['is_available' => 'boolean', 'verified_at' => 'datetime', 'verification_requested_at' => 'datetime', 'years_experience' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(ProfessionalExperience::class)->orderByDesc('started_on');
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(ProfessionalCertification::class)->orderByDesc('issued_on');
    }

    public function portfolio(): HasMany
    {
        return $this->hasMany(ProfessionalPortfolio::class)->latest();
    }

    public function specialties(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'professional_specialties')->withTimestamps();
    }

    public function serviceAreas(): HasMany
    {
        return $this->hasMany(ServiceArea::class);
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(ProfessionalAvailability::class)->orderBy('weekday')->orderBy('starts_at');
    }

    public function serviceAreasLimit(): int
    {
        return app(\App\Services\PremiumService::class)->limit($this->user, 'service_areas_max', 'service_areas_max');
    }

    public function specialtiesLimit(): int
    {
        return app(\App\Services\PremiumService::class)->limit($this->user, 'specialties_max', 'specialties_max_free');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** Límite de fotos del portafolio. Premium (Fase 9) podrá ampliarlo. */
    public function portfolioLimit(): int
    {
        return app(\App\Services\PremiumService::class)->limit($this->user, 'portfolio_max_items', 'portfolio_max_items_free');
    }
}
