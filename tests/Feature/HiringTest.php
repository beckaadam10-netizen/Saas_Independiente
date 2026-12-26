<?php

namespace Tests\Feature;

use App\Enums\HiringStatus;
use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Enums\WalletTransactionType as T;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\PricingRule;
use App\Models\ProfessionalProfile;
use App\Models\ServiceHiring;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Models\Specialty;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\HiringService;
use App\Services\WalletService;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HiringTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private Specialty $specialty;

    private ServiceRequest $request;

    private ProfessionalProfile $chosen;

    private ProfessionalProfile $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
        $this->client = $this->makeUser(UserRole::Client, 'Carla Mendoza', '+591 70000001');
        $category = Category::create(['name' => 'Electricidad', 'is_active' => true]);
        $this->specialty = Specialty::create(['category_id' => $category->id, 'name' => 'Instalaciones']);

        $this->actingAs($this->client)->post('/cliente/solicitudes', [
            'category_id' => $category->id, 'title' => 'Cambiar enchufes', 'description' => 'Tres enchufes de la cocina dañados.',
            'budget' => '80', 'lat' => -16.5012345, 'lng' => -68.1312345, 'address_label' => 'Calle Comercio 123, depto 4B', 'radius_km' => 10,
        ]);
        $this->request = ServiceRequest::sole();

        $this->chosen = $this->pro('+591 71111111');
        $this->other = $this->pro('+591 72222222');
        $this->offer($this->chosen, '90');
        $this->offer($this->other, '85');
        $this->actingAs($this->client)->post("/cliente/solicitudes/{$this->request->id}/ofertas/{$this->offerOf($this->chosen)->id}/elegir");
    }

    private function makeUser(UserRole $role, string $name = 'Usuario', ?string $phone = null): User
    {
        $user = User::factory()->create(['name' => $name, 'phone' => $phone]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function pro(string $phone): ProfessionalProfile
    {
        $profile = $this->makeUser(UserRole::Professional, 'Pedro Pérez', $phone)->professionalProfile()->create(['is_available' => true]);
        $profile->serviceAreas()->create(['label' => 'Centro', 'lat' => -16.50, 'lng' => -68.13, 'radius_km' => 5]);
        $profile->specialties()->attach($this->specialty);

        return $profile;
    }

    private function offer(ProfessionalProfile $p, string $amount): void
    {
        $this->actingAs($p->user)->post("/profesional/solicitudes/{$this->request->id}/oferta", ['amount' => $amount])->assertSessionHasNoErrors();
    }

    private function offerOf(ProfessionalProfile $p): ServiceOffer
    {
        return ServiceOffer::where('professional_profile_id', $p->id)->sole();
    }

    private function fund(ProfessionalProfile $p, int $credits): void
    {
        app(WalletService::class)->credit($p->user, $credits, T::Recharge, 'Recarga de prueba', 'test:'.$p->id.':'.$credits);
    }

    private function confirm(ProfessionalProfile $p)
    {
        return $this->actingAs($p->user)->post("/profesional/solicitudes/{$this->request->id}/confirmar");
    }

    public function test_confirmation_charges_the_current_tariff_once_and_closes_the_request(): void
    {
        $this->fund($this->chosen, 12);

        $this->confirm($this->chosen)->assertRedirect(route('professional.hirings'));
        $this->confirm($this->chosen); // doble clic

        $hiring = ServiceHiring::sole();
        $this->assertSame(HiringStatus::Confirmed, $hiring->status);
        $this->assertSame(5, $hiring->credits_charged);
        $this->assertSame('90.00', (string) $hiring->agreed_amount);
        $this->assertSame(7, Wallet::where('user_id', $this->chosen->user_id)->value('balance'));
        $this->assertSame(1, WalletTransaction::where('type', T::HiringCharge->value)->count());
        $this->assertSame(RequestStatus::Confirmed, $this->request->fresh()->status);
        $this->assertSame(OfferStatus::Rejected, $this->offerOf($this->other)->status);
    }

    public function test_confirmation_uses_the_tariff_in_force(): void
    {
        $this->fund($this->chosen, 20);
        PricingRule::where('code', 'hiring_confirmed')->update(['valid_to' => now()]);
        PricingRule::create(['code' => 'hiring_confirmed', 'name' => 'Contratación confirmada', 'credits' => 7, 'valid_from' => now()]);

        $this->confirm($this->chosen);

        $this->assertSame(7, ServiceHiring::sole()->credits_charged);
        $this->assertSame(13, Wallet::where('user_id', $this->chosen->user_id)->value('balance'));
    }

    public function test_insufficient_credits_changes_nothing(): void
    {
        $this->fund($this->chosen, 4);

        $this->confirm($this->chosen)->assertSessionHas('error');

        $this->assertSame(0, ServiceHiring::count());
        $this->assertSame(4, Wallet::where('user_id', $this->chosen->user_id)->value('balance'));
        $this->assertSame(RequestStatus::AwaitingProfessionalConfirmation, $this->request->fresh()->status);
        $this->assertSame(OfferStatus::Selected, $this->offerOf($this->chosen)->status);
    }

    public function test_only_the_chosen_professional_can_confirm_or_decline(): void
    {
        $this->fund($this->other, 50);

        $this->confirm($this->other)->assertNotFound();
        $this->actingAs($this->other->user)->post("/profesional/solicitudes/{$this->request->id}/rechazar")->assertNotFound();
        $this->assertSame(0, ServiceHiring::count());
        $this->assertSame(50, Wallet::where('user_id', $this->other->user_id)->value('balance'));
    }

    public function test_declining_costs_nothing_and_reopens_the_request(): void
    {
        $this->fund($this->chosen, 10);

        $this->actingAs($this->chosen->user)->post("/profesional/solicitudes/{$this->request->id}/rechazar")->assertSessionHasNoErrors();

        $this->assertSame(10, Wallet::where('user_id', $this->chosen->user_id)->value('balance'));
        $r = $this->request->fresh();
        $this->assertSame(RequestStatus::ReceivingOffers, $r->status);
        $this->assertNull($r->selected_offer_id);
        $this->assertSame(OfferStatus::Withdrawn, $this->offerOf($this->chosen)->status);

        // El cliente puede elegir otra oferta.
        $this->actingAs($this->client)->post("/cliente/solicitudes/{$r->id}/ofertas/{$this->offerOf($this->other)->id}/elegir")->assertSessionHasNoErrors();
        $this->assertSame(RequestStatus::AwaitingProfessionalConfirmation, $r->fresh()->status);
    }

    public function test_unanswered_selection_is_released_without_charge(): void
    {
        $this->travel(25)->hours();
        $this->artisan('requests:expire')->assertSuccessful();

        $this->assertSame(RequestStatus::ReceivingOffers, $this->request->fresh()->status);
        $this->confirm($this->chosen)->assertNotFound();
        $this->assertSame(0, WalletTransaction::count());
    }

    public function test_contact_data_is_revealed_only_after_confirmation_and_only_to_the_parties(): void
    {
        $this->actingAs($this->chosen->user)->get("/profesional/solicitudes/{$this->request->id}")
            ->assertInertia(fn ($p) => $p->where('request.selected_for_me', true)->where('request.hiring', null)->where('confirmation.credits', 5))
            ->assertDontSee('Calle Comercio')->assertDontSee('70000001');
        $this->actingAs($this->client)->get("/cliente/solicitudes/{$this->request->id}")->assertDontSee('71111111');

        $this->fund($this->chosen, 5);
        $this->confirm($this->chosen);

        $this->actingAs($this->chosen->user)->get("/profesional/solicitudes/{$this->request->id}")
            ->assertInertia(fn ($p) => $p
                ->where('request.hiring.contact.name', 'Carla Mendoza')
                ->where('request.hiring.contact.phone', '+591 70000001')
                ->where('request.hiring.contact.address', 'Calle Comercio 123, depto 4B'));
        $this->actingAs($this->client)->get("/cliente/solicitudes/{$this->request->id}")
            ->assertInertia(fn ($p) => $p->where('request.hiring.contact.phone', '+591 71111111')->where('request.hiring.can_start', false));

        // El otro profesional (que también ofertó) no ve nada del contacto.
        $this->actingAs($this->other->user)->get("/profesional/solicitudes/{$this->request->id}")
            ->assertInertia(fn ($p) => $p->where('request.hiring', null))
            ->assertDontSee('Calle Comercio')->assertDontSee('70000001');
    }

    public function test_only_the_professional_can_start_the_work(): void
    {
        $this->fund($this->chosen, 5);
        $this->confirm($this->chosen);
        $hiring = ServiceHiring::sole();

        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/iniciar")->assertNotFound();
        $this->assertSame(HiringStatus::Confirmed, $hiring->fresh()->status);
    }

    public function test_professional_starts_and_either_party_completes(): void
    {
        $this->fund($this->chosen, 5);
        $this->confirm($this->chosen);
        $hiring = ServiceHiring::sole();

        $this->actingAs($this->makeUser(UserRole::Client))->post("/contrataciones/{$hiring->id}/completar")->assertNotFound();
        $this->actingAs($this->chosen->user)->post("/contrataciones/{$hiring->id}/iniciar")->assertSessionHasNoErrors();
        $this->assertSame(RequestStatus::InProgress, $this->request->fresh()->status);
        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/completar")->assertSessionHasNoErrors();

        $this->assertSame(HiringStatus::Completed, $hiring->fresh()->status);
        $this->assertSame(RequestStatus::Completed, $this->request->fresh()->status);
        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/cancelar", ['reason' => 'Ya no lo necesito'])->assertSessionHasErrors('hiring');

        // Al terminar, ambas partes reciben la invitación a calificarse.
        $titles = fn (\App\Models\User $u) => $u->fresh()->notifications->pluck('data.title');
        $this->assertContains('Califica al profesional', $titles($this->client));
        $this->assertContains('Califica al cliente', $titles($this->chosen->user));
        // Y ambas pueden calificar con estrellas, con comentario opcional.
        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/calificar", ['rating' => 5])->assertSessionHasNoErrors();
        $this->actingAs($this->chosen->user)->post("/contrataciones/{$hiring->id}/calificar", ['rating' => 4, 'comment' => 'Cliente puntual'])->assertSessionHasNoErrors();
        $this->assertSame(2, \App\Models\Review::where('service_hiring_id', $hiring->id)->count());
    }

    public function test_cancellation_refund_depends_on_configured_policy(): void
    {
        $this->fund($this->chosen, 5);
        $this->confirm($this->chosen);
        $hiring = ServiceHiring::sole();

        // Política por defecto (claim_review): cancelar no devuelve automáticamente.
        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/cancelar", ['reason' => 'Cambié de planes'])->assertSessionHasNoErrors();
        $this->assertSame(HiringStatus::Cancelled, $hiring->fresh()->status);
        $this->assertSame(0, Wallet::where('user_id', $this->chosen->user_id)->value('balance'));
        $this->assertSame(0, WalletTransaction::where('type', T::Refund->value)->count());
    }

    public function test_auto_refund_policy_returns_credits_when_client_cancels_in_time(): void
    {
        PlatformSetting::create(['key' => 'hiring_refund_policy', 'value' => 'auto_if_client_cancels', 'type' => 'string']);
        $this->fund($this->chosen, 5);
        $this->confirm($this->chosen);
        $hiring = ServiceHiring::sole();

        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/cancelar", ['reason' => 'Ya lo resolví'])->assertSessionHasNoErrors();

        $this->assertSame(5, Wallet::where('user_id', $this->chosen->user_id)->value('balance'));
        $this->assertSame(1, WalletTransaction::where('type', T::Refund->value)->count());
        $this->assertSame([], app(WalletService::class)->findInconsistencies());
    }

    public function test_hirings_page_lists_contact_for_the_professional(): void
    {
        $this->fund($this->chosen, 5);
        $this->confirm($this->chosen);

        $this->actingAs($this->chosen->user)->get('/profesional/contrataciones')
            ->assertInertia(fn ($p) => $p->component('professional/Hirings')->has('hirings.data', 1)->where('hirings.data.0.contact.phone', '+591 70000001'));
        $this->actingAs($this->other->user)->get('/profesional/contrataciones')
            ->assertInertia(fn ($p) => $p->has('hirings.data', 0));
    }
}
