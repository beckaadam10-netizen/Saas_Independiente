<?php

namespace Tests\Feature;

use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\ProfessionalProfile;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Models\Specialty;
use App\Models\User;
use App\Services\GeoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequestsAndOffersTest extends TestCase
{
    use RefreshDatabase;

    private const POINT = [-16.5012345, -68.1312345]; // La Paz

    private User $client;

    private Category $electric;

    private Specialty $install;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->client = $this->makeUser(UserRole::Client, 'Carla Mendoza');
        $this->electric = Category::create(['name' => 'Electricidad', 'is_active' => true]);
        $this->install = Specialty::create(['category_id' => $this->electric->id, 'name' => 'Instalaciones']);
    }

    private function makeUser(UserRole $role, string $name = 'Usuario'): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function pro(array $area = [-16.50, -68.13, 5], ?Specialty $specialty = null, bool $available = true): ProfessionalProfile
    {
        $profile = $this->makeUser(UserRole::Professional, 'Pedro Pérez')->professionalProfile()->create(['is_available' => $available]);
        $profile->serviceAreas()->create(['label' => 'Zona', 'lat' => $area[0], 'lng' => $area[1], 'radius_km' => $area[2]]);
        $profile->specialties()->attach($specialty ?? $this->install);

        return $profile;
    }

    private function publish(array $overrides = []): ServiceRequest
    {
        $this->actingAs($this->client)->post('/cliente/solicitudes', $overrides + [
            'category_id' => $this->electric->id, 'title' => 'Cambiar enchufes', 'description' => 'Necesito cambiar tres enchufes de la cocina.',
            'budget' => '80', 'lat' => self::POINT[0], 'lng' => self::POINT[1], 'address_label' => 'Calle Comercio 123, depto 4B', 'radius_km' => 10,
        ])->assertSessionHasNoErrors();

        return ServiceRequest::latest('id')->firstOrFail();
    }

    private function offer(ProfessionalProfile $pro, ServiceRequest $r, string $amount = '80')
    {
        return $this->actingAs($pro->user)->post("/profesional/solicitudes/{$r->id}/oferta", ['amount' => $amount, 'message' => 'Puedo ir hoy.']);
    }

    public function test_client_publishes_request_with_private_photos(): void
    {
        $r = $this->publish(['photos' => [UploadedFile::fake()->image('enchufe.jpg', 800, 600)]]);

        $this->assertSame(RequestStatus::Published, $r->status);
        $this->assertSame('80.00', (string) $r->budget);
        $this->assertNotNull($r->expires_at);
        Storage::disk('local')->assertExists($r->attachments()->first()->path);

        $this->actingAs($this->client)->post('/cliente/solicitudes', ['category_id' => $this->electric->id, 'title' => 'x', 'description' => 'corta', 'budget' => '0', 'lat' => 40, 'lng' => -3, 'radius_km' => 999])
            ->assertSessionHasErrors(['description', 'budget', 'lat', 'lng', 'radius_km']);
        $this->actingAs($this->pro()->user)->post('/cliente/solicitudes', [])->assertForbidden();
    }

    public function test_only_matching_nearby_available_professionals_see_the_request(): void
    {
        $r = $this->publish();
        $other = Specialty::create(['category_id' => Category::create(['name' => 'Belleza', 'is_active' => true])->id, 'name' => 'Peluquería']);

        $match = $this->pro();
        $wrongSpecialty = $this->pro(specialty: $other);
        $tooFar = $this->pro([-17.39, -66.15, 20]);
        $unavailable = $this->pro(available: false);

        $this->actingAs($match->user)->get('/profesional/solicitudes')->assertInertia(fn ($p) => $p->has('requests.data', 1)->where('requests.data.0.id', $r->id));
        foreach ([$wrongSpecialty, $tooFar, $unavailable] as $p) {
            $this->actingAs($p->user)->get('/profesional/solicitudes')->assertInertia(fn ($page) => $page->has('requests.data', 0));
            $this->actingAs($p->user)->get("/profesional/solicitudes/{$r->id}")->assertNotFound();
            $this->offer($p, $r)->assertNotFound();
        }
    }

    public function test_professional_never_sees_exact_address_or_contact(): void
    {
        $this->client->update(['phone' => '+591 79999999']);
        $r = $this->publish();
        $pro = $this->pro();

        $this->actingAs($pro->user)->get("/profesional/solicitudes/{$r->id}")
            ->assertOk()
            ->assertInertia(fn ($p) => $p
                ->where('request.client_first_name', 'Carla')
                ->where('request.approx_location', GeoService::approximate(...self::POINT))
                ->missing('request.location'))
            ->assertDontSee('Calle Comercio')
            ->assertDontSee('-16.5012345')
            ->assertDontSee('Mendoza')
            ->assertDontSee('79999999')
            ->assertDontSee($this->client->email);
    }

    public function test_offer_flow_counter_offer_edit_withdraw_and_reoffer(): void
    {
        $r = $this->publish();
        $pro = $this->pro();

        $this->offer($pro, $r, '120.50')->assertSessionHasNoErrors();
        $this->assertSame(RequestStatus::ReceivingOffers, $r->fresh()->status);
        $this->offer($pro, $r, '100')->assertSessionHasNoErrors(); // edita, no duplica
        $this->assertSame(1, ServiceOffer::count());
        $this->assertSame('100.00', (string) ServiceOffer::sole()->amount);

        $this->actingAs($pro->user)->delete("/profesional/solicitudes/{$r->id}/oferta")->assertSessionHasNoErrors();
        $this->assertSame(OfferStatus::Withdrawn, ServiceOffer::sole()->status);
        $this->offer($pro, $r, '90')->assertSessionHasNoErrors();
        $this->assertSame(OfferStatus::Pending, ServiceOffer::sole()->status);

        $this->offer($pro, $r, '0')->assertSessionHasErrors('amount');
    }

    public function test_client_selects_an_offer_and_others_cannot_interfere(): void
    {
        $r = $this->publish();
        [$a, $b] = [$this->pro(), $this->pro()];
        $this->offer($a, $r, '80');
        $this->offer($b, $r, '70');
        $offerA = ServiceOffer::where('professional_profile_id', $a->id)->sole();

        // Otro cliente no puede ver ni elegir.
        $intruder = $this->makeUser(UserRole::Client);
        $this->actingAs($intruder)->get("/cliente/solicitudes/{$r->id}")->assertNotFound();
        $this->actingAs($intruder)->post("/cliente/solicitudes/{$r->id}/ofertas/{$offerA->id}/elegir")->assertNotFound();

        $this->actingAs($this->client)->get("/cliente/solicitudes/{$r->id}")->assertInertia(fn ($p) => $p->has('request.offers', 2)->where('request.offers.0.amount', '70.00'));
        $this->actingAs($this->client)->post("/cliente/solicitudes/{$r->id}/ofertas/{$offerA->id}/elegir")->assertSessionHasNoErrors();
        $this->actingAs($this->client)->post("/cliente/solicitudes/{$r->id}/ofertas/{$offerA->id}/elegir")->assertSessionHasNoErrors(); // idempotente

        $r->refresh();
        $this->assertSame(RequestStatus::AwaitingProfessionalConfirmation, $r->status);
        $this->assertSame($offerA->id, $r->selected_offer_id);
        $this->assertSame(OfferStatus::Selected, $offerA->fresh()->status);

        // Ya no recibe ofertas ni se puede elegir otra.
        // B ya había ofertado: recibe un error claro (no 404) y su oferta no cambia.
        $this->offer($b, $r, '60')->assertSessionHasErrors('amount');
        $offerB = ServiceOffer::where('professional_profile_id', $b->id)->sole();
        $this->actingAs($this->client)->post("/cliente/solicitudes/{$r->id}/ofertas/{$offerB->id}/elegir")->assertSessionHasErrors('offer');
    }

    public function test_cancel_and_expiration(): void
    {
        $r = $this->publish();
        $pro = $this->pro();
        $this->offer($pro, $r);

        $this->actingAs($this->client)->post("/cliente/solicitudes/{$r->id}/cancelar")->assertSessionHasNoErrors();
        $this->assertSame(RequestStatus::Cancelled, $r->fresh()->status);
        $this->assertSame(OfferStatus::Rejected, ServiceOffer::sole()->status);
        $this->actingAs($this->client)->post("/cliente/solicitudes/{$r->id}/cancelar")->assertSessionHasErrors('request');

        $old = $this->publish();
        $this->offer($pro, $old);
        $this->travel(73)->hours();
        $this->artisan('requests:expire')->assertSuccessful();
        $this->assertSame(RequestStatus::Expired, $old->fresh()->status);
        $this->assertSame(OfferStatus::Expired, ServiceOffer::where('service_request_id', $old->id)->sole()->status);
    }

    public function test_all_request_pages_render(): void
    {
        $r = $this->publish();
        $pro = $this->pro();

        $this->actingAs($this->client)->get('/cliente/solicitudes')->assertInertia(fn ($p) => $p->component('client/requests/Index'));
        $this->actingAs($this->client)->get('/cliente/solicitudes/nueva')->assertInertia(fn ($p) => $p->component('client/requests/Create'));
        $this->actingAs($this->client)->get("/cliente/solicitudes/{$r->id}")->assertInertia(fn ($p) => $p->component('client/requests/Show'));
        $this->actingAs($pro->user)->get('/profesional/solicitudes')->assertInertia(fn ($p) => $p->component('professional/requests/Index')->where('ready', true));
        $this->actingAs($pro->user)->get("/profesional/solicitudes/{$r->id}")->assertInertia(fn ($p) => $p->component('professional/requests/Show'));
    }

    public function test_photos_are_only_visible_to_allowed_users(): void
    {
        $r = $this->publish(['photos' => [UploadedFile::fake()->image('a.jpg', 600, 600)]]);
        $url = "/solicitudes/fotos/{$r->attachments()->first()->id}";

        $this->actingAs($this->client)->get($url)->assertOk();
        $this->actingAs($this->pro()->user)->get($url)->assertOk();
        $this->actingAs($this->makeUser(UserRole::Client))->get($url)->assertNotFound();
        $this->actingAs($this->pro([-17.39, -66.15, 5])->user)->get($url)->assertNotFound();
    }
}
