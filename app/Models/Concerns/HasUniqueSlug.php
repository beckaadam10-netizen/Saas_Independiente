<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** Genera un slug único al crear. No cambia al renombrar, para que las URLs sean estables. */
trait HasUniqueSlug
{
    protected static function bootHasUniqueSlug(): void
    {
        static::creating(function ($model) {
            if (! empty($model->slug)) {
                return;
            }
            $base = Str::slug($model->name) ?: 'item';
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $model->slug = $slug;
        });
    }
}
