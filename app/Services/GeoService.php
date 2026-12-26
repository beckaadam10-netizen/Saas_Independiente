<?php

namespace App\Services;

use App\Models\ProfessionalProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GeoService
{
    public const EARTH_RADIUS_KM = 6371.0;

    /** Distancia en km entre dos puntos (haversine). */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * asin(min(1.0, sqrt($a)));
    }

    /**
     * Punto aproximado: se lleva al centro de la celda de la cuadrícula.
     * Es determinístico (siempre el mismo para el mismo punto) para que no se
     * pueda promediar varias consultas y deducir el punto exacto.
     *
     * @return array{lat: float, lng: float}
     */
    public static function approximate(float $lat, float $lng): array
    {
        $g = (float) config('marketplace.geo.approx_grid');

        return [
            'lat' => round((floor($lat / $g) + 0.5) * $g, 5),
            'lng' => round((floor($lng / $g) + 0.5) * $g, 5),
        ];
    }

    /** Reglas de validación de coordenadas dentro de Bolivia. */
    public static function coordinateRules(): array
    {
        $b = config('marketplace.geo.bounds');

        return [
            'lat' => ['required', 'numeric', "between:{$b['min_lat']},{$b['max_lat']}"],
            'lng' => ['required', 'numeric', "between:{$b['min_lng']},{$b['max_lng']}"],
        ];
    }

    /** Expresión SQL de haversine entre una columna lat/lng y un punto (en km). */
    private static function distanceSql(string $latCol, string $lngCol): string
    {
        $r = self::EARTH_RADIUS_KM;

        return "($r * 2 * ASIN(LEAST(1, SQRT(POW(SIN(RADIANS($latCol - ?) / 2), 2) + COS(RADIANS(?)) * COS(RADIANS($latCol)) * POW(SIN(RADIANS($lngCol - ?) / 2), 2)))))";
    }

    /** Haversine entre dos pares de columnas (sin parámetros), en km. */
    public static function columnDistanceSql(string $latA, string $lngA, string $latB, string $lngB): string
    {
        $r = self::EARTH_RADIUS_KM;

        return "($r * 2 * ASIN(LEAST(1, SQRT(POW(SIN(RADIANS($latB - $latA) / 2), 2) + COS(RADIANS($latA)) * COS(RADIANS($latB)) * POW(SIN(RADIANS($lngB - $lngA) / 2), 2)))))";
    }

    /** Distancia mostrable: redondeada a 0,5 km (mínimo 0,5) para no permitir triangular. */
    public static function displayDistance(float $km): float
    {
        return max(0.5, round($km * 2) / 2);
    }

    /**
     * Profesionales disponibles cuya zona de atención cubre el punto,
     * opcionalmente filtrados por especialidades, ordenados por distancia.
     *
     * @param  list<int>  $specialtyIds
     * @return Collection<int, ProfessionalProfile> cada uno con `distance_km`
     */
    public function professionalsCovering(float $lat, float $lng, array $specialtyIds = [], int $limit = 50): Collection
    {
        $distance = self::distanceSql('service_areas.lat', 'service_areas.lng');

        // Distancia mínima a cualquiera de sus zonas que cubra el punto.
        $areas = DB::table('service_areas')
            ->selectRaw("professional_profile_id, MIN($distance) AS distance_km", [$lat, $lat, $lng])
            ->whereRaw("$distance <= service_areas.radius_km", [$lat, $lat, $lng])
            ->groupBy('professional_profile_id');

        return ProfessionalProfile::query()
            ->joinSub($areas, 'cov', 'cov.professional_profile_id', '=', 'professional_profiles.id')
            ->select('professional_profiles.*', 'cov.distance_km')
            ->where('professional_profiles.is_available', true)
            ->whereHas('user', fn (Builder $u) => $u->where('role', 'professional')->whereNull('suspended_at'))
            ->when($specialtyIds, fn (Builder $q) => $q->whereHas('specialties', fn ($s) => $s->whereIn('specialties.id', $specialtyIds)))
            ->with(['user:id,name', 'specialties:id,name', 'serviceAreas'])
            ->orderBy('cov.distance_km')
            ->limit($limit)
            ->get();
    }

    /**
     * Todos los profesionales disponibles con al menos una zona de atención,
     * cubran o no el punto del cliente. Con punto, se ordenan por la distancia
     * a su zona más cercana; sin punto, por nombre (distance_km queda nulo).
     */
    public function availableProfessionals(?float $lat, ?float $lng, array $specialtyIds = [], int $limit = 200): Collection
    {
        $areas = DB::table('service_areas')->select('professional_profile_id')->groupBy('professional_profile_id');
        if ($lat !== null && $lng !== null) {
            $distance = self::distanceSql('service_areas.lat', 'service_areas.lng');
            $areas->selectRaw("MIN($distance) AS distance_km", [$lat, $lat, $lng]);
        } else {
            $areas->selectRaw('NULL AS distance_km');
        }

        return ProfessionalProfile::query()
            ->joinSub($areas, 'near', 'near.professional_profile_id', '=', 'professional_profiles.id')
            ->join('users', 'users.id', '=', 'professional_profiles.user_id')
            ->select('professional_profiles.*', 'near.distance_km')
            ->where('professional_profiles.is_available', true)
            ->where('users.role', 'professional')->whereNull('users.suspended_at')
            ->when($specialtyIds, fn (Builder $q) => $q->whereHas('specialties', fn ($s) => $s->whereIn('specialties.id', $specialtyIds)))
            ->with(['user:id,name', 'specialties:id,name', 'serviceAreas'])
            ->when($lat !== null, fn (Builder $q) => $q->orderBy('near.distance_km'), fn (Builder $q) => $q->orderBy('users.name'))
            ->limit($limit)
            ->get();
    }
}
