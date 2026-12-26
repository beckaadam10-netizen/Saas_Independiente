<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Parámetros configurables por administración. Los valores por defecto viven
 * en DEFAULTS y se usan mientras el administrador no los cambie.
 */
class PlatformSetting extends Model
{
    public const DEFAULTS = [
        'portfolio_max_items_free' => ['value' => '6', 'type' => 'int', 'description' => 'Máximo de fotos de portafolio (cuenta gratuita)'],
        'specialties_max_free' => ['value' => '5', 'type' => 'int', 'description' => 'Máximo de especialidades por profesional (cuenta gratuita)'],
        'service_areas_max' => ['value' => '3', 'type' => 'int', 'description' => 'Máximo de zonas de atención por profesional'],
        'service_area_max_radius_km' => ['value' => '50', 'type' => 'int', 'description' => 'Radio máximo de una zona de atención (km)'],
        'request_expiration_hours' => ['value' => '72', 'type' => 'int', 'description' => 'Horas hasta que vence una solicitud sin oferta elegida'],
        'request_default_radius_km' => ['value' => '10', 'type' => 'int', 'description' => 'Radio de búsqueda por defecto de una solicitud (km)'],
        'request_max_radius_km' => ['value' => '50', 'type' => 'int', 'description' => 'Radio de búsqueda máximo de una solicitud (km)'],
        'request_max_attachments' => ['value' => '4', 'type' => 'int', 'description' => 'Máximo de fotos por solicitud'],
        'hiring_confirmation_hours' => ['value' => '24', 'type' => 'int', 'description' => 'Horas que tiene el profesional elegido para confirmar o rechazar'],
        'hiring_refund_policy' => ['value' => 'claim_review', 'type' => 'string', 'description' => 'Devolución al cancelar una contratación: claim_review | auto_if_client_cancels | never'],
        'hiring_auto_refund_hours' => ['value' => '2', 'type' => 'int', 'description' => 'Con auto_if_client_cancels: horas desde la confirmación en que la cancelación del cliente devuelve los créditos'],
        'recharge_max_pending' => ['value' => '3', 'type' => 'int', 'description' => 'Recargas en revisión simultáneas por profesional'],
        'payment_instructions' => ['value' => 'Configura en Administración > Recargas los datos de la cuenta bancaria.', 'type' => 'string', 'description' => 'Instrucciones de pago (banco, titular, número de cuenta)'],
        'payment_qr_path' => ['value' => '', 'type' => 'string', 'description' => 'Imagen del QR de pago (disco público)'],
        'ranking_points_lost_per_km' => ['value' => '3', 'type' => 'int', 'description' => 'Posicionamiento: puntos que se restan por km de distancia (base 100)'],
        'ranking_points_verified' => ['value' => '15', 'type' => 'int', 'description' => 'Posicionamiento: puntos por perfil verificado'],
        'ranking_points_per_experience_year' => ['value' => '1', 'type' => 'int', 'description' => 'Posicionamiento: puntos por año de experiencia'],
        'ranking_experience_cap_years' => ['value' => '20', 'type' => 'int', 'description' => 'Posicionamiento: años de experiencia máximos que suman'],
        'ranking_points_per_completed_job' => ['value' => '2', 'type' => 'int', 'description' => 'Posicionamiento: puntos por trabajo completado'],
        'ranking_completed_cap' => ['value' => '25', 'type' => 'int', 'description' => 'Posicionamiento: trabajos completados máximos que suman'],
        'ranking_points_per_rating_star' => ['value' => '8', 'type' => 'int', 'description' => 'Posicionamiento: puntos por estrella de calificación (con reseñas)'],
        'ranking_points_featured' => ['value' => '25', 'type' => 'int', 'description' => 'Posicionamiento: puntos por promoción vigente (destacado o especialidad)'],
        'ranking_sponsored_slots' => ['value' => '3', 'type' => 'int', 'description' => 'Posicionamiento: lugares patrocinados máximos al inicio de la lista'],
        'credit_value_bs' => ['value' => '2.00', 'type' => 'decimal', 'description' => 'Valor comercial de 1 crédito en Bs'],
        'certifications_max_items' => ['value' => '20', 'type' => 'int', 'description' => 'Máximo de certificaciones por profesional'],
    ];

    protected $fillable = ['key', 'value', 'type', 'description'];

    public static function get(string $key): mixed
    {
        $row = Cache::remember("setting:$key", 300, fn () => static::where('key', $key)->first()?->only(['value', 'type']));
        $row ??= self::DEFAULTS[$key] ?? throw new \InvalidArgumentException("Parámetro desconocido: $key");

        return match ($row['type']) {
            'int' => (int) $row['value'],
            'bool' => filter_var($row['value'], FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($row['value'], true),
            default => $row['value'], // string y decimal se devuelven como texto exacto
        };
    }

    protected static function booted(): void
    {
        static::saved(fn (self $s) => Cache::forget("setting:{$s->key}"));
        static::deleted(fn (self $s) => Cache::forget("setting:{$s->key}"));
    }
}
