<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    /**
     * [código, nombre, tipo, horas, activa]. Especialidad (7 días) y CV (30 días): duración asumida, editable.
     * Destacar CV nace desactivada (2026-12-26): el perfil ya no tiene sección de CV. Administración puede reactivarla.
     */
    public const INITIAL = [
        ['promo_featured_24h', 'Perfil destacado 24 horas', 'featured', 24, true],
        ['promo_featured_7d', 'Perfil destacado 7 días', 'featured', 168, true],
        ['promo_featured_15d', 'Perfil destacado 15 días', 'featured', 360, true],
        ['promo_featured_30d', 'Perfil destacado 30 días', 'featured', 720, true],
        ['promo_specialty', 'Promoción de especialidad', 'specialty', 168, true],
        ['promo_cv', 'Destacar CV profesional', 'cv', 720, false],
    ];

    protected $fillable = ['code', 'name', 'type', 'duration_hours', 'is_active'];

    protected function casts(): array
    {
        return ['duration_hours' => 'integer', 'is_active' => 'boolean'];
    }
}
