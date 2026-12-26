<?php

namespace Tests\Feature;

use App\Enums\HiringStatus;
use App\Enums\UserRole;
use App\Enums\WalletTransactionType as T;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\ProfessionalProfile;
use App\Models\Review;
use App\Models\ServiceHiring;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Models\Specialty;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\RankingService;
use App\Services\GeoService;
use App\Services\WalletService;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $client;

    private ProfessionalProfile $pro;

    private Specialty $specialty;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(PricingSeeder::class);
        $this->admin = $this->makeUser(UserRole::Admin);
        $this->client = $this->makeUser(UserRole::Client, 'Carla Mendoza');
        $category = Category::create(['name' => 'Electricidad', 'is_active' => true]);
        $this->specialty = Specialty::create(['category_id' => $category->id, 'name' => 'Instalaciones']);
        $this->pro = $this->makeUser(UserRole::Professional, 'Pedro Pérez')->professionalProfile()->create(['is_available' => true]);
        $this->pro->serviceAreas()->create(['label' => 'Centro', 'lat' => -16.50, 'lng' => -68.13, 'radius_km' => 10]);
        $this->pro->specialties()->attach($this->specialty);
    }

    private function makeUser(UserRole $role, string $name = 'Usuario'): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    /** Publica, oferta, elige y confirma: devuelve la contratación. */
    private function hiring(): ServiceHiring
    {
        app(WalletService::class)->credit($this->pro->user, 5, T::Recharge, 'Recarga', 'seed-credit-'.uniqid());
        $this->actingAs($this->client)->post('/cliente/solicitudes', [
            'category_id' => $this->specialty->category_id, 'title' => 'Cambiar enchufes', 'description' => 'Tres enchufes de la cocina dañados.',
            'budget' => '80', 'lat' => -16.501, 'lng' => -68.131, 'radius_km' => 10,
        ]);
        $request = ServiceRequest::latest('id')->first();
        $this->actingAs($this->pro->user)->post("/profesional/solicitudes/{$request->id}/oferta", ['amount' => '80']);
        $offer = ServiceOffer::latest('id')->first();
        $this->actingAs($this->client)->post("/cliente/solicitudes/{$request->id}/ofertas/{$offer->id}/elegir");
        $this->actingAs($this->pro->user)->post("/profesional/solicitudes/{$request->id}/confirmar");

        return ServiceHiring::latest('id')->firstOrFail();
    }

    public function test_notifications_follow_the_hiring_flow(): void
    {
        $hiring = $this->hiring();

        $titles = fn (User $u) => $u->notifications()->get()->pluck('data.title')->all();
        $this->assertContains('Nueva solicitud cerca de ti', $titles($this->pro->user));
        $this->assertContains('¡Te eligieron!', $titles($this->pro->user));
        $this->assertContains('Nueva oferta', $titles($this->client));
        $this->assertContains('Contratación confirmada', $titles($this->client));
        // Las notificaciones no contienen datos de contacto.
        $this->assertFalse($this->pro->user->notifications()->where('data', 'like', '%'.$this->client->email.'%')->exists());

        $this->actingAs($this->client)->get('/notificaciones')->assertInertia(fn ($p) => $p->component('Notifications'));
        $this->actingAs($this->client)->post('/notificaciones/leidas');
        $this->assertSame(0, $this->client->unreadNotifications()->count());
        $this->assertNotNull($hiring);
    }

    public function test_reviews_only_after_completion_once_and_they_feed_the_ranking(): void
    {
        $hiring = $this->hiring();

        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/calificar", ['rating' => 5])->assertSessionHasErrors('rating');
        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/completar");

        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/calificar", ['rating' => 6])->assertSessionHasErrors('rating');
        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/calificar", ['rating' => 4, 'comment' => 'Buen trabajo'])->assertSessionHasNoErrors();
        $this->actingAs($this->client)->post("/contrataciones/{$hiring->id}/calificar", ['rating' => 1])->assertSessionHasErrors('rating');
        $this->actingAs($this->pro->user)->post("/contrataciones/{$hiring->id}/calificar", ['rating' => 5])->assertSessionHasNoErrors();
        $this->actingAs($this->makeUser(UserRole::Client))->post("/contrataciones/{$hiring->id}/calificar", ['rating' => 1])->assertNotFound();

        $this->assertSame(2, Review::count());
        $this->get("/profesionales/{$this->pro->id}")->assertInertia(fn ($p) => $p->where('profile.rating.avg', 4)->where('profile.rating.count', 1));

        $ranked = app(RankingService::class)->rank(app(GeoService::class)->professionalsCovering(-16.501, -68.131, [$this->specialty->id]));
        $before = $ranked->first()->organic_score;
        $review = Review::where('direction', Review::TO_PROFESSIONAL)->sole();
        $this->actingAs($this->admin)->post("/admin/resenas/{$review->id}/visibilidad", ['reason' => 'Contenido inapropiado'])->assertSessionHasNoErrors();
        $after = app(RankingService::class)->rank(app(GeoService::class)->professionalsCovering(-16.501, -68.131, [$this->specialty->id]))->first()->organic_score;
        $this->assertEqualsWithDelta(4 * 8, $before - $after, 0.01); // ocultar la reseña quita sus puntos
        $this->assertSame(1, AuditLog::where('action', 'review.hidden')->count());
    }

    public function test_complaint_resolution_can_refund_credits_once(): void
    {
        $hiring = $this->hiring();
        $this->assertSame(0, (int) Wallet::where('user_id', $this->pro->user_id)->value('balance'));

        $this->actingAs($this->pro->user)->post("/contrataciones/{$hiring->id}/reclamo", ['type' => 'no_show', 'description' => 'El cliente no estaba en la dirección acordada.'])->assertSessionHasNoErrors();
        $this->actingAs($this->pro->user)->post("/contrataciones/{$hiring->id}/reclamo", ['type' => 'no_show', 'description' => 'Otra vez el mismo reclamo duplicado.'])->assertSessionHasErrors('description');
        $this->actingAs($this->makeUser(UserRole::Client))->post("/contrataciones/{$hiring->id}/reclamo", ['type' => 'other', 'description' => 'No soy parte de esta contratación.'])->assertNotFound();

        $complaint = Complaint::sole();
        $this->actingAs($this->admin)->post("/admin/reclamos/{$complaint->id}/resolver", ['status' => 'resolved', 'resolution' => 'Se verificó la ausencia del cliente.', 'refund' => true])->assertSessionHasNoErrors();

        $this->assertSame(5, (int) Wallet::where('user_id', $this->pro->user_id)->value('balance'));
        $this->assertTrue($complaint->fresh()->credits_refunded);
        $this->assertSame(1, WalletTransaction::where('type', 'refund')->count());
        $this->actingAs($this->admin)->post("/admin/reclamos/{$complaint->id}/resolver", ['status' => 'resolved', 'resolution' => 'Otra vez', 'refund' => true])->assertSessionHasErrors('resolution');
        $this->assertSame([], app(WalletService::class)->findInconsistencies());
    }

    public function test_verification_is_requested_free_and_decided_only_by_admin(): void
    {
        $user = $this->pro->user;
        $this->actingAs($user)->post('/profesional/perfil/verificacion')->assertSessionHas('error'); // perfil incompleto

        $user->update(['phone' => '+591 70000000']);
        $this->pro->forceFill(['headline' => 'Electricista', 'photo_path' => 'profiles/x.jpg'])->save();
        $this->actingAs($user)->post('/profesional/perfil/verificacion')->assertSessionHas('success');
        $this->assertSame(0, WalletTransaction::count()); // la verificación no cuesta créditos

        // La lista del administrador muestra la solicitud pendiente.
        $this->actingAs($this->admin)->get('/admin/verificaciones')->assertOk()
            ->assertInertia(fn ($p) => $p->component('admin/Verifications')->has('profiles', 1)->where('profiles.0.id', $this->pro->id));

        $this->actingAs($user)->post("/admin/verificaciones/{$this->pro->id}", ['approve' => true])->assertForbidden();
        $this->actingAs($this->admin)->post("/admin/verificaciones/{$this->pro->id}", ['approve' => false])->assertSessionHasErrors('note');
        $this->actingAs($this->admin)->post("/admin/verificaciones/{$this->pro->id}", ['approve' => true])->assertSessionHasNoErrors();

        $this->assertNotNull($this->pro->fresh()->verified_at);
        $this->assertSame(1, AuditLog::where('action', 'verification.approved')->count());
        $this->get("/profesionales/{$this->pro->id}")->assertInertia(fn ($p) => $p->where('profile.verified', true));
    }

    public function test_admin_suspends_users_but_never_admins(): void
    {
        $this->actingAs($this->admin)->post("/admin/usuarios/{$this->client->id}/suspension", [])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->post("/admin/usuarios/{$this->client->id}/suspension", ['reason' => 'Fraude reportado'])->assertSessionHasNoErrors();
        $this->assertTrue($this->client->fresh()->isSuspended());
        $this->actingAs($this->admin)->post("/admin/usuarios/{$this->client->id}/suspension")->assertSessionHasNoErrors();
        $this->assertFalse($this->client->fresh()->isSuspended());

        $other = $this->makeUser(UserRole::Admin);
        $this->actingAs($this->admin)->post("/admin/usuarios/{$other->id}/suspension", ['reason' => 'Prueba'])->assertSessionHas('error');
        $this->assertSame(2, AuditLog::whereIn('action', ['user.suspended', 'user.reactivated'])->count());
    }

    public function test_cv_highlight_promotion_shows_a_badge(): void
    {
        app(WalletService::class)->credit($this->pro->user, 10, T::Recharge, 'Recarga', 'cv-credit');
        \App\Models\Promotion::where('code', 'promo_cv')->update(['is_active' => true]); // nace desactivada
        $this->actingAs($this->pro->user)->post('/profesional/promociones/'.\App\Models\Promotion::where('code', 'promo_cv')->value('id'))->assertSessionHasNoErrors();

        $this->get("/profesionales/{$this->pro->id}")->assertInertia(fn ($p) => $p->where('profile.cv_highlighted', true));
    }

    public function test_admin_pages_render_and_are_restricted(): void
    {
        foreach (['/admin', '/admin/usuarios', '/admin/verificaciones', '/admin/reclamos', '/admin/resenas', '/admin/auditoria'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
            $this->actingAs($this->pro->user)->get($url)->assertForbidden();
        }
        $this->actingAs($this->admin)->get('/admin')->assertInertia(fn ($p) => $p->component('admin/Home')->has('stats'));
    }
}
