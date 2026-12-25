<?php

namespace App\Http\Controllers\Professional;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\ProfessionalAvailability;
use App\Models\ProfessionalProfile;
use App\Services\GeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Zonas de atención y horario del propio profesional. */
class ServiceAreaController extends Controller
{
    private function profile(Request $request): ProfessionalProfile
    {
        return $request->user()->professionalProfile()->firstOrCreate([]);
    }

    public function edit(Request $request): Response
    {
        $profile = $this->profile($request)->load(['serviceAreas', 'availabilities']);

        return Inertia::render('professional/Areas', [
            'areas' => $profile->serviceAreas->map->only(['id', 'label', 'lat', 'lng', 'radius_km'])->values(),
            'availabilities' => $profile->availabilities->map(fn (ProfessionalAvailability $a) => [
                'weekday' => $a->weekday, 'starts_at' => substr($a->starts_at, 0, 5), 'ends_at' => substr($a->ends_at, 0, 5),
            ])->values(),
            'weekdays' => ProfessionalAvailability::WEEKDAYS,
            'limits' => ['areas' => PlatformSetting::get('service_areas_max'), 'radius' => PlatformSetting::get('service_area_max_radius_km')],
            'bounds' => config('marketplace.geo.bounds'),
        ]);
    }

    public function storeArea(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        $maxRadius = PlatformSetting::get('service_area_max_radius_km');
        $data = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            ...GeoService::coordinateRules(),
            'radius_km' => ['required', 'integer', 'min:1', "max:$maxRadius"],
        ], ['lat.between' => 'La ubicación debe estar dentro de Bolivia.', 'lng.between' => 'La ubicación debe estar dentro de Bolivia.'],
            ['label' => 'nombre de la zona', 'radius_km' => 'radio']);

        $created = DB::transaction(function () use ($profile, $data) {
            ProfessionalProfile::whereKey($profile->id)->lockForUpdate()->first();
            if ($profile->serviceAreas()->count() >= PlatformSetting::get('service_areas_max')) {
                return false;
            }
            $profile->serviceAreas()->create($data);

            return true;
        });

        return $created
            ? back()->with('success', 'Zona de atención agregada.')
            : back()->with('error', 'Alcanzaste el máximo de zonas de atención.');
    }

    public function destroyArea(Request $request, int $area): RedirectResponse
    {
        $this->profile($request)->serviceAreas()->findOrFail($area)->delete();

        return back()->with('success', 'Zona eliminada.');
    }

    /** Reemplaza el horario semanal completo. */
    public function syncAvailability(Request $request): RedirectResponse
    {
        $slots = $request->validate([
            'slots' => ['present', 'array', 'max:21'],
            'slots.*.weekday' => ['required', 'integer', 'between:1,7'],
            'slots.*.starts_at' => ['required', 'date_format:H:i'],
            'slots.*.ends_at' => ['required', 'date_format:H:i'],
        ])['slots'];

        // Cada franja debe terminar después de empezar y no solaparse con otra del mismo día.
        $byDay = collect($slots)->groupBy('weekday');
        foreach ($byDay as $day => $daySlots) {
            $sorted = $daySlots->sortBy('starts_at')->values();
            foreach ($sorted as $i => $slot) {
                if ($slot['ends_at'] <= $slot['starts_at']) {
                    throw ValidationException::withMessages(['slots' => 'Cada franja debe terminar después de empezar.']);
                }
                if ($i > 0 && $slot['starts_at'] < $sorted[$i - 1]['ends_at']) {
                    throw ValidationException::withMessages(['slots' => 'Hay franjas que se superponen el '.ProfessionalAvailability::WEEKDAYS[$day].'.']);
                }
            }
        }

        $profile = $this->profile($request);
        DB::transaction(function () use ($profile, $slots) {
            $profile->availabilities()->delete();
            $profile->availabilities()->createMany($slots);
        });

        return back()->with('success', 'Horario guardado.');
    }
}
