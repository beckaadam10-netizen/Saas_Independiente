<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tarifa en créditos con vigencia. El precio vigente de un código es la
 * versión con valid_from <= ahora y (valid_to nulo o futuro) más reciente.
 */
class PricingRule extends Model
{
    public const HIRING_CONFIRMED = 'hiring_confirmed';

    /** Tarifas iniciales del modelo comercial (se cargan con PricingSeeder; luego las edita administración). */
    public const INITIAL = [
        self::HIRING_CONFIRMED => ['Contratación confirmada', 5],
        'promo_featured_24h' => ['Perfil destacado 24 horas', 3],
        'promo_featured_7d' => ['Perfil destacado 7 días', 10],
        'promo_featured_15d' => ['Perfil destacado 15 días', 18],
        'promo_featured_30d' => ['Perfil destacado 30 días', 30],
        'promo_specialty' => ['Promoción de especialidad', 8],
        'promo_cv' => ['Destacar CV profesional', 10],
    ];

    protected $fillable = ['code', 'name', 'credits', 'valid_from', 'valid_to'];

    protected function casts(): array
    {
        return ['credits' => 'integer', 'valid_from' => 'datetime', 'valid_to' => 'datetime'];
    }

    public static function current(string $code): ?self
    {
        return static::where('code', $code)
            ->where('valid_from', '<=', now())
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>', now()))
            ->orderByDesc('valid_from')->orderByDesc('id')
            ->first();
    }

    /** Créditos vigentes de un código. Falla si no hay tarifa: nunca se cobra un precio inventado. */
    public static function creditsFor(string $code): int
    {
        return static::current($code)?->credits
            ?? throw new \RuntimeException("No hay tarifa vigente para '$code'. Configúrala en administración.");
    }
}
