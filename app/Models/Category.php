<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property bool $is_active
 */
class Category extends Model
{
    use HasUniqueSlug;

    protected $fillable = ['parent_id', 'name', 'icon', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function specialties(): HasMany
    {
        return $this->hasMany(Specialty::class)->orderBy('name');
    }

    public function scopeActive(Builder $q): void
    {
        $q->where('is_active', true);
    }

    public function auditSnapshot(): array
    {
        return $this->only(['parent_id', 'name', 'slug', 'icon', 'sort_order', 'is_active']);
    }
}
