<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\ProfessionalProfile;
use App\Models\Specialty;
use App\Models\User;
use App\Services\GeoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeolocationTest extends TestCase
{
    use RefreshDatabase;

    // Plaza Murillo (La Paz) y Plaza 14 de Septiembre (Cochabamba).
    private const LA_PAZ = [-16.4955, -68.1336];
    private const COCHABAMBA = [-17.3935, -66.1570];

    private function makeUser(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function professional(array $area, bool $available = true, ?Specialty $specialty = null): ProfessionalProfile
    {
        $profile = $this->makeUser(UserRole::Professional)->professionalProfile()->create(['is_available' => $available]);
        $profile->serviceAreas()->create(['label' => 'Zona', 'lat' => $area[0], 'lng' => $area[1], 'radius_km' => $area[2]]);
        if ($specialty) {
            $profile->specialties()->attach($specialty);
        }

        return $profile;
    }

    public function test_haversine_distance_is_accurate(): void
    {
        // La Paz – Cochabamba: ~235 km en línea recta.
        $d = GeoService::distanceKm(...self::LA_PAZ, ...self::COCHABAMBA);
        $this->assertEqualsWithDelta(235, $d, 5);
        $this->assertEqualsWithDelta(0, GeoService::distanceKm(...self::LA_PAZ, ...self::LA_PAZ), 0.0001);
    }

    public function test_approximate_location_hides_the_exact_point(): void
    {
        $approx = GeoService::approximate(...self::LA_PAZ);

        $this->assertNotEquals(self::LA_PAZ[0], $approx['lat']);
        $this->assertLessThan(1.0, GeoService::distanceKm(...self::LA_PAZ, ...array_values($approx)));
        // Determinístico: dos puntos cercanos en la misma celda dan el mismo resultado.
        $this->assertSame($approx, GeoService::approximate(self::LA_PAZ[0] + 0.001, self::LA_PAZ[1] + 0.001));
    }

    public function test_search_returns_only_available_professionals_whose_area_covers_the_point(): void
    {
        $category = Category::create(['name' => 'Electricidad', 'is_active' => true]);
        $electric = Specialty::create(['category_id' => $category->id, 'name' => 'Instalaciones']);
        $other = Specialty::create(['category_id' => Category::create(['name' => 'Belleza', 'is_active' => true])->id, 'name' => 'Peluquería']);

        $near = $this->professional([-16.50, -68.13, 5], specialty: $electric);       // ~0,6 km, cubre
        $farButWide = $this->professional([-16.60, -68.13, 20], specialty: $electric); // ~12 km, radio 20: cubre
        $this->professional([-16.60, -68.13, 5], specialty: $electric);              // ~12 km, radio 5: no cubre
        $this->professional([-16.50, -68.13, 5], available: false, specialty: $electric);
        $this->professional([...self::COCHABAMBA, 50], specialty: $electric);
        $wrongSpecialty = $this->professional([-16.50, -68.13, 5], specialty: $other);
        $suspended = $this->professional([-16.50, -68.13, 5], specialty: $electric);
        $suspended->user->forceFill(['suspended_at' => now()])->save();

        $results = app(GeoService::class)->professionalsCovering(...self::LA_PAZ, specialtyIds: [$electric->id]);

        $this->assertSame([$near->id, $farButWide->id], $results->pluck('id')->all());
        $this->assertEqualsWithDelta(0.6, $results->first()->distance_km, 0.3);
        $this->assertNotContains($wrongSpecialty->id, $results->pluck('id'));
    }

    public function test_client_saves_location_and_sees_only_approximate_professional_markers(): void
    {
        $client = $this->makeUser(UserRole::Client);
        $pro = $this->professional([-16.5012345, -68.1312345, 5]);

        $this->actingAs($client)->put('/cliente/ubicacion', ['lat' => 40.4, 'lng' => -3.7])->assertSessionHasErrors(['lat', 'lng']);
        $this->actingAs($client)->put('/cliente/ubicacion', ['lat' => self::LA_PAZ[0], 'lng' => self::LA_PAZ[1], 'label' => 'Casa'])->assertSessionHasNoErrors();

        $this->actingAs($client)->get('/cliente/cerca')
            ->assertInertia(fn ($page) => $page
                ->component('client/Nearby')
                ->where('professionals.0.id', $pro->id)
                ->where('professionals.0.markers.0', GeoService::approximate(-16.5012345, -68.1312345)))
            ->assertDontSee('-16.5012345')
            ->assertDontSee('-68.1312345');
    }

    public function test_all_scope_shows_every_available_professional_with_approximate_markers(): void
    {
        $client = $this->makeUser(UserRole::Client);
        $near = $this->professional([-16.50, -68.13, 5]);                     // cubre al cliente
        $cocha = $this->professional([-17.3935123, -66.1570123, 10]);         // lejos: no lo cubre
        $this->professional([-16.50, -68.13, 5], available: false);          // no disponible
        $suspended = $this->professional([-16.50, -68.13, 5]);
        $suspended->user->forceFill(['suspended_at' => now()])->save();
        $this->makeUser(UserRole::Professional)->professionalProfile()->create(['is_available' => true]); // sin zona: no se ubica

        // Sin ubicación guardada, "todos" igual muestra a todos (sin distancia).
        $this->actingAs($client)->get('/cliente/cerca?alcance=todos')->assertInertia(fn ($p) => $p
            ->where('scope', 'todos')
            ->has('professionals', 2)
            ->where('professionals.0.distance_km', null));

        $this->actingAs($client)->put('/cliente/ubicacion', ['lat' => self::LA_PAZ[0], 'lng' => self::LA_PAZ[1]]);

        // "Me atienden": solo el que cubre la ubicación.
        $this->actingAs($client)->get('/cliente/cerca')->assertInertia(fn ($p) => $p->where('scope', 'cobertura')->has('professionals', 1)->where('professionals.0.id', $near->id));

        // "Todos": ambos, el más cercano primero, con marcadores aproximados.
        $this->actingAs($client)->get('/cliente/cerca?alcance=todos')
            ->assertInertia(fn ($p) => $p
                ->has('professionals', 2)
                ->where('professionals.0.id', $near->id)
                ->where('professionals.1.id', $cocha->id)
                ->where('professionals.1.markers.0', GeoService::approximate(-17.3935123, -66.1570123)))
            ->assertDontSee('-17.3935123');
    }

    public function test_radius_buttons_filter_by_distance_in_both_scopes(): void
    {
        $client = $this->makeUser(UserRole::Client);
        $near = $this->professional([-16.50, -68.13, 5]);    // ~0,6 km
        $mid = $this->professional([-16.60, -68.13, 20]);    // ~12 km, su zona cubre al cliente
        $this->professional([...self::COCHABAMBA, 10]);      // ~235 km

        // Sin ubicación, el radio se ignora.
        $this->actingAs($client)->get('/cliente/cerca?alcance=todos&radio=1')->assertInertia(fn ($p) => $p->where('radius', null)->has('professionals', 3));

        $this->actingAs($client)->put('/cliente/ubicacion', ['lat' => self::LA_PAZ[0], 'lng' => self::LA_PAZ[1]]);

        $this->actingAs($client)->get('/cliente/cerca?alcance=todos&radio=1')->assertInertia(fn ($p) => $p->where('radius', 1)->where('radii', [1, 3, 5, 15, 30])->has('professionals', 1)->where('professionals.0.id', $near->id));
        $this->actingAs($client)->get('/cliente/cerca?alcance=todos&radio=15')->assertInertia(fn ($p) => $p->has('professionals', 2)->where('professionals.1.id', $mid->id));
        $this->actingAs($client)->get('/cliente/cerca?alcance=todos')->assertInertia(fn ($p) => $p->where('radius', null)->has('professionals', 3));
        // Un valor que no está en la lista se ignora.
        $this->actingAs($client)->get('/cliente/cerca?alcance=todos&radio=7')->assertInertia(fn ($p) => $p->where('radius', null)->has('professionals', 3));
        // También aplica a "Me atienden".
        $this->actingAs($client)->get('/cliente/cerca')->assertInertia(fn ($p) => $p->has('professionals', 2));
        $this->actingAs($client)->get('/cliente/cerca?radio=3')->assertInertia(fn ($p) => $p->has('professionals', 1)->where('professionals.0.id', $near->id));
    }

    public function test_service_areas_respect_limits_bounds_and_ownership(): void
    {
        PlatformSetting::create(['key' => 'service_areas_max', 'value' => '1', 'type' => 'int']);
        $user = $this->makeUser(UserRole::Professional);
        $area = ['label' => 'Centro', 'lat' => self::LA_PAZ[0], 'lng' => self::LA_PAZ[1], 'radius_km' => 10];

        $this->actingAs($user)->post('/profesional/zonas', [...$area, 'radius_km' => 999])->assertSessionHasErrors('radius_km');
        $this->actingAs($user)->post('/profesional/zonas', [...$area, 'lat' => 48.85])->assertSessionHasErrors('lat');
        $this->actingAs($user)->post('/profesional/zonas', $area)->assertSessionHasNoErrors();
        $this->actingAs($user)->post('/profesional/zonas', $area)->assertSessionHas('error');
        $this->assertSame(1, $user->professionalProfile->serviceAreas()->count());

        $id = $user->professionalProfile->serviceAreas()->value('id');
        $this->actingAs($this->makeUser(UserRole::Professional))->delete("/profesional/zonas/$id")->assertNotFound();
    }

    public function test_availability_rejects_inverted_and_overlapping_slots(): void
    {
        $user = $this->makeUser(UserRole::Professional);

        $this->actingAs($user)->put('/profesional/horario', ['slots' => [['weekday' => 1, 'starts_at' => '18:00', 'ends_at' => '08:00']]])
            ->assertSessionHasErrors('slots');
        $this->actingAs($user)->put('/profesional/horario', ['slots' => [
            ['weekday' => 1, 'starts_at' => '08:00', 'ends_at' => '12:00'],
            ['weekday' => 1, 'starts_at' => '11:00', 'ends_at' => '15:00'],
        ]])->assertSessionHasErrors('slots');
        $this->actingAs($user)->put('/profesional/horario', ['slots' => [
            ['weekday' => 1, 'starts_at' => '08:00', 'ends_at' => '12:00'],
            ['weekday' => 1, 'starts_at' => '14:00', 'ends_at' => '18:00'],
            ['weekday' => 6, 'starts_at' => '09:00', 'ends_at' => '13:00'],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(3, $user->professionalProfile->availabilities()->count());
    }
}
