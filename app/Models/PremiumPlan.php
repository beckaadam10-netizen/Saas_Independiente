<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PremiumPlan extends Model
{
    public const ANNUAL = 'ANNUAL_PREMIUM';

    /**
     * Beneficios iniciales: [código, etiqueta, tipo, valor].
     * Premium compra visibilidad y herramientas; NUNCA créditos ni contrataciones gratis.
     */
    public const INITIAL_BENEFITS = [
        ['portfolio_max_items', 'Fotos de portafolio', 'int', '30'],
        ['specialties_max', 'Especialidades', 'int', '15'],
        ['service_areas_max', 'Zonas de atención', 'int', '6'],
        ['premium_badge', 'Insignia Premium en el perfil', 'bool', 'true'],
        ['ranking_boost', 'Posicionamiento preferencial (puntos extra)', 'int', '20'],
        ['included_promotions', 'Promociones incluidas sin descontar créditos', 'json', '["promo_featured_24h","promo_featured_7d","promo_featured_15d","promo_featured_30d","promo_specialty","promo_cv"]'],
        ['advanced_stats', 'Estadísticas completas', 'bool', 'true'],
        ['priority_support', 'Soporte prioritario', 'bool', 'true'],
    ];

    protected $fillable = ['code', 'name', 'price_bs', 'duration_days', 'is_active'];

    protected function casts(): array
    {
        return ['price_bs' => 'decimal:2', 'duration_days' => 'integer', 'is_active' => 'boolean'];
    }

    public function benefits(): HasMany
    {
        return $this->hasMany(PremiumBenefit::class);
    }

    public static function annual(): ?self
    {
        return static::where('code', self::ANNUAL)->first();
    }

    public function auditSnapshot(): array
    {
        return ['name' => $this->name, 'price_bs' => (string) $this->price_bs, 'duration_days' => $this->duration_days, 'is_active' => $this->is_active];
    }
}
