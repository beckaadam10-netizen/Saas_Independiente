<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ProfessionalProfile;
use App\Models\Specialty;
use App\Services\CatalogService;
use App\Services\GeoService;
use App\Services\RankingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Ubicación del cliente y profesionales cercanos. */
class NearbyController extends Controller
{
    public function updateLocation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...GeoService::coordinateRules(),
            'label' => ['nullable', 'string', 'max:120'],
        ], ['lat.between' => 'La ubicación debe estar dentro de Bolivia.', 'lng.between' => 'La ubicación debe estar dentro de Bolivia.']);

        $request->user()->forceFill([
            'location_lat' => $data['lat'],
            'location_lng' => $data['lng'],
            'location_label' => $data['label'] ?? null,
        ])->save();

        return back()->with('success', 'Ubicación guardada.');
    }

    public function index(Request $request, GeoService $geo, CatalogService $catalog, RankingService $ranking): Response
    {
        $user = $request->user();
        $categoryId = $request->integer('category_id') ?: null;
        // "cobertura": los que atienden la ubicación del cliente. "todos": todos los disponibles en la aplicación.
        $scope = $request->query('alcance') === 'todos' ? 'todos' : 'cobertura';

        $specialtyIds = $categoryId
            ? Specialty::selectable()->whereHas('category', fn ($q) => $q->where('id', $categoryId)->orWhere('parent_id', $categoryId))->pluck('specialties.id')->all()
            : [];

        $professionals = collect();
        if ($categoryId && ! $specialtyIds) {
            // Categoría sin especialidades activas: nadie puede atenderla.
        } elseif ($scope === 'todos') {
            $professionals = $geo->availableProfessionals($user->location_lat, $user->location_lng, $specialtyIds);
        } elseif ($user->location_lat !== null) {
            $professionals = $ranking->rank($geo->professionalsCovering($user->location_lat, $user->location_lng, $specialtyIds), $specialtyIds);
        }

        return Inertia::render('client/Nearby', [
            // El cliente ve su propio punto exacto; los profesionales, aproximados.
            'location' => $user->location_lat !== null
                ? ['lat' => $user->location_lat, 'lng' => $user->location_lng, 'label' => $user->location_label]
                : null,
            'categories' => $catalog->activeTree(),
            'categoryId' => $categoryId,
            'scope' => $scope,
            'professionals' => $professionals->map(fn (ProfessionalProfile $p) => [
                'id' => $p->id,
                'name' => $p->user->name,
                'headline' => $p->headline,
                'photo_url' => $p->photoUrl(),
                'verified' => $p->verified_at !== null,
                'sponsored' => (bool) $p->sponsored,
                'featured' => (bool) $p->featured,
                'cv_highlighted' => (bool) $p->cv_highlighted,
                'rating' => \App\Services\ReviewService::summaryFor($p->user_id),
                'specialties' => $p->specialties->pluck('name')->take(3)->values(),
                // Distancia redondeada a 0,5 km: no permite triangular la ubicación.
                'distance_km' => $p->distance_km === null ? null : max(0.5, round($p->distance_km * 2) / 2),
                'markers' => $p->serviceAreas->map(fn ($a) => GeoService::approximate($a->lat, $a->lng))->values(),
            ])->values(),
            'bounds' => config('marketplace.geo.bounds'),
        ]);
    }
}
