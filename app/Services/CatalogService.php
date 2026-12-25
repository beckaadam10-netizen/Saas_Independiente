<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Specialty;
use Illuminate\Support\Collection;

/** Lectura del catálogo activo para clientes y profesionales. */
class CatalogService
{
    /** Categorías principales activas con sus subcategorías activas. */
    public function activeTree(): Collection
    {
        return Category::active()->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->active()])
            ->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'slug', 'icon']);
    }

    /** Especialidades seleccionables agrupadas por categoría (para el perfil profesional). */
    public function selectableSpecialties(): Collection
    {
        return Specialty::selectable()->with('category.parent')->orderBy('name')->get()
            ->groupBy(fn (Specialty $s) => $s->category->parent ? "{$s->category->parent->name} › {$s->category->name}" : $s->category->name)
            ->sortKeys()
            ->map(fn ($items, $group) => [
                'group' => $group,
                'items' => $items->map(fn (Specialty $s) => ['id' => $s->id, 'name' => $s->name])->values(),
            ])
            ->values();
    }
}
