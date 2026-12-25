<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property bool $is_active
 */
class Specialty extends Model
{
    use HasUniqueSlug;

    protected $fillable = ['category_id', 'name', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function professionals(): BelongsToMany
    {
        return $this->belongsToMany(ProfessionalProfile::class, 'professional_specialties')->withTimestamps();
    }

    /** Seleccionable: activa y con categoría (y categoría padre) activas. */
    public function scopeSelectable(Builder $q): void
    {
        $q->where('specialties.is_active', true)
            ->whereHas('category', fn ($c) => $c->where('is_active', true)
                ->where(fn ($p) => $p->whereNull('parent_id')->orWhereHas('parent', fn ($pp) => $pp->where('is_active', true))));
    }

    public function auditSnapshot(): array
    {
        return $this->only(['category_id', 'name', 'slug', 'is_active']);
    }
}
