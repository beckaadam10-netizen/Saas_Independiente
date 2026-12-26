<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WalletTransactionType as T;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\PremiumBenefit;
use App\Models\PremiumPlan;
use App\Models\PremiumSubscription;
use App\Models\ProfessionalProfile;
use App\Models\Promotion;
use App\Models\PromotionCampaign;
use App\Models\Specialty;
use App\Models\User;
use App\Models\Wallet;
use App\Services\GeoService;
use App\Services\RankingService;
use App\Services\WalletService;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionRankingTest extends TestCase
{
    use RefreshDatabase;

    private const POINT = [-16.4955, -68.1336];

    private Specialty $specialty;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
        $category = Category::create(['name' => 'Electricidad', 'is_active' => true]);
        $this->specialty = Specialty::create(['category_id' => $category->id, 'name' => 'Instalaciones']);
    }

    private function makeUser(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    /** Profesional con zona centrada a ~$kmNorth km al norte del punto de búsqueda. */
    private function pro(float $kmNorth = 1.0, array $attrs = []): ProfessionalProfile
    {
        $profile = $this->makeUser(UserRole::Professional)->professionalProfile()->create(['is_available' => true] + $attrs);
        $profile->serviceAreas()->create(['label' => 'Zona', 'lat' => self::POINT[0] + $kmNorth / 111, 'lng' => self::POINT[1], 'radius_km' => 30]);
        $profile->specialties()->attach($this->specialty);

        return $profile;
    }

    private function makePremium(ProfessionalProfile $p): void
    {
        PremiumSubscription::forceCreate([
            'user_id' => $p->user_id, 'premium_plan_id' => PremiumPlan::sole()->id, 'price_bs' => '2000', 'duration_days' => 365,
            'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(364),
        ]);
    }

    private function fund(ProfessionalProfile $p, int $credits): void
    {
        app(WalletService::class)->credit($p->user, $credits, T::Recharge, 'Recarga', "r:{$p->id}:$credits");
    }

    private function promo(string $code): Promotion
    {
        return Promotion::where('code', $code)->sole();
    }

    private function balance(ProfessionalProfile $p): int
    {
        return (int) Wallet::where('user_id', $p->user_id)->value('balance');
    }

    public function test_free_professional_pays_the_current_tariff(): void
    {
        $p = $this->pro();
        $this->fund($p, 20);

        $this->actingAs($p->user)->post('/profesional/promociones/'.$this->promo('promo_featured_7d')->id)->assertSessionHasNoErrors();

        $campaign = PromotionCampaign::sole();
        $this->assertSame(10, $campaign->credits_charged);
        $this->assertFalse($campaign->included_by_premium);
        $this->assertEqualsWithDelta(168, $campaign->starts_at->diffInHours($campaign->ends_at), 0.01);
        $this->assertSame(10, $this->balance($p));
        $this->assertSame(1, AuditLog::where('action', 'promotion.activated')->count());
    }

    public function test_insufficient_credits_creates_nothing(): void
    {
        $p = $this->pro();
        $this->fund($p, 2);

        $this->actingAs($p->user)->post('/profesional/promociones/'.$this->promo('promo_featured_24h')->id)->assertSessionHas('error');

        $this->assertSame(0, PromotionCampaign::count());
        $this->assertSame(2, $this->balance($p));
    }

    public function test_premium_activates_included_promotions_without_charge_once_at_a_time(): void
    {
        $p = $this->pro();
        $this->makePremium($p);
        $promo = $this->promo('promo_featured_30d');

        $this->actingAs($p->user)->post("/profesional/promociones/{$promo->id}")->assertSessionHasNoErrors();
        $this->actingAs($p->user)->post("/profesional/promociones/{$promo->id}")->assertSessionHasErrors('promotion');

        $this->assertTrue(PromotionCampaign::sole()->included_by_premium);
        $this->assertSame(0, PromotionCampaign::sole()->credits_charged);
        $this->assertSame(0, $this->balance($p));
    }

    public function test_premium_pays_for_promotions_not_included_in_the_plan(): void
    {
        $benefit = PremiumBenefit::where('code', 'included_promotions')->sole();
        $benefit->update(['value' => '["promo_featured_24h"]']);
        $p = $this->pro();
        $this->makePremium($p);
        $this->fund($p, 20);
        $this->promo('promo_cv')->update(['is_active' => true]); // nace desactivada; administración puede reactivarla

        $this->actingAs($p->user)->post('/profesional/promociones/'.$this->promo('promo_cv')->id)->assertSessionHasNoErrors();

        $this->assertSame(10, PromotionCampaign::sole()->credits_charged);
        $this->assertSame(10, $this->balance($p));
    }

    public function test_cv_highlight_starts_inactive_hidden_and_not_purchasable(): void
    {
        $cv = $this->promo('promo_cv');
        $this->assertFalse($cv->is_active);
        $p = $this->pro();
        $this->fund($p, 20);

        $this->actingAs($p->user)->post("/profesional/promociones/{$cv->id}");
        $this->assertSame(0, PromotionCampaign::count());
        $this->assertSame(20, $this->balance($p));

        $this->actingAs($p->user)->get('/profesional/promociones')->assertInertia(fn ($pg) => $pg->has('promotions', 5));
        $this->actingAs($p->user)->get('/profesional/billetera')->assertInertia(
            fn ($pg) => $pg->where('tariffs', fn ($t) => collect($t)->pluck('code')->doesntContain('promo_cv') && collect($t)->pluck('code')->contains('promo_specialty'))
        );
    }

    public function test_buying_again_extends_from_the_current_end(): void
    {
        $p = $this->pro();
        $this->fund($p, 10);
        $promo = $this->promo('promo_featured_24h');

        $this->actingAs($p->user)->post("/profesional/promociones/{$promo->id}");
        $this->actingAs($p->user)->post("/profesional/promociones/{$promo->id}");

        [$a, $b] = PromotionCampaign::orderBy('id')->get()->all();
        $this->assertTrue($b->starts_at->equalTo($a->ends_at));
        $this->assertSame(4, $this->balance($p));
    }

    public function test_specialty_promotion_requires_own_specialty(): void
    {
        $p = $this->pro();
        $this->fund($p, 20);
        $other = Specialty::create(['category_id' => $this->specialty->category_id, 'name' => 'Tableros']);
        $promo = $this->promo('promo_specialty');

        $this->actingAs($p->user)->post("/profesional/promociones/{$promo->id}", ['specialty_id' => $other->id])->assertSessionHasErrors('specialty_id');
        $this->actingAs($p->user)->post("/profesional/promociones/{$promo->id}", ['specialty_id' => $this->specialty->id])->assertSessionHasNoErrors();
        $this->assertSame($this->specialty->id, PromotionCampaign::sole()->specialty_id);
    }

    public function test_ranking_limits_sponsored_slots_and_keeps_organic_order_for_the_rest(): void
    {
        PlatformSetting::create(['key' => 'ranking_sponsored_slots', 'value' => '2', 'type' => 'int']);
        $near = $this->pro(0.5);
        $mid = $this->pro(2);
        $mid->forceFill(['verified_at' => now()])->save(); // verified_at no es asignable en masa (solo administración)
        $far = $this->pro(5);
        $premiumFar = $this->pro(8);
        $promoFar = $this->pro(9);
        $promoFarther = $this->pro(10);
        $this->makePremium($premiumFar);
        foreach ([$promoFar, $promoFarther] as $p) {
            $this->fund($p, 10);
            $this->actingAs($p->user)->post('/profesional/promociones/'.$this->promo('promo_featured_7d')->id);
        }

        $ranked = app(RankingService::class)->rank(app(GeoService::class)->professionalsCovering(...self::POINT, specialtyIds: [$this->specialty->id]), [$this->specialty->id]);

        $sponsored = $ranked->filter->sponsored;
        $this->assertCount(2, $sponsored); // nunca más que los lugares configurados
        $this->assertSame($sponsored->pluck('id')->all(), $ranked->take(2)->pluck('id')->all());
        // Los demás, ordenados por mérito orgánico (verificado y cercano primero), incluido el pagado que no entró.
        $organic = $ranked->skip(2)->pluck('id')->values()->all();
        $this->assertSame([$mid->id, $near->id], array_slice($organic, 0, 2));
        $this->assertCount(6, $ranked); // no agrega ni quita resultados
    }

    public function test_promotions_never_surface_irrelevant_professionals(): void
    {
        $outside = $this->makeUser(UserRole::Professional)->professionalProfile()->create(['is_available' => true]);
        $outside->serviceAreas()->create(['label' => 'Cochabamba', 'lat' => -17.39, 'lng' => -66.15, 'radius_km' => 10]);
        $outside->specialties()->attach($this->specialty);
        $this->makePremium($outside);
        $this->fund($outside, 30);
        $this->actingAs($outside->user)->post('/profesional/promociones/'.$this->promo('promo_featured_7d')->id);
        $inside = $this->pro(1);

        $client = $this->makeUser(UserRole::Client);
        $client->forceFill(['location_lat' => self::POINT[0], 'location_lng' => self::POINT[1]])->save();

        $this->actingAs($client)->get('/cliente/cerca')
            ->assertInertia(fn ($p) => $p->has('professionals', 1)->where('professionals.0.id', $inside->id)->where('professionals.0.sponsored', false));
    }

    public function test_sponsored_flag_is_shown_to_clients(): void
    {
        $promoted = $this->pro(3);
        $this->pro(1);
        $this->fund($promoted, 10);
        $this->actingAs($promoted->user)->post('/profesional/promociones/'.$this->promo('promo_featured_24h')->id);

        $client = $this->makeUser(UserRole::Client);
        $client->forceFill(['location_lat' => self::POINT[0], 'location_lng' => self::POINT[1]])->save();

        $this->actingAs($client)->get('/cliente/cerca')
            ->assertInertia(fn ($p) => $p->where('professionals.0.id', $promoted->id)->where('professionals.0.sponsored', true)->where('professionals.1.sponsored', false));

        $this->travel(25)->hours(); // la promoción venció
        $this->actingAs($client)->get('/cliente/cerca')->assertInertia(fn ($p) => $p->where('professionals.0.sponsored', false)->where('professionals.1.sponsored', false));
    }

    public function test_admin_edits_parameters_and_promotions_with_validation_and_audit(): void
    {
        $admin = $this->makeUser(UserRole::Admin);

        $this->actingAs($admin)->put('/admin/parametros/ranking_sponsored_slots', ['value' => 'muchos'])->assertSessionHasErrors('value');
        $this->actingAs($admin)->put('/admin/parametros/hiring_refund_policy', ['value' => 'siempre'])->assertSessionHasErrors('value');
        $this->actingAs($admin)->put('/admin/parametros/ranking_sponsored_slots', ['value' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put('/admin/parametros/inventado', ['value' => '1'])->assertNotFound();
        $this->assertSame(1, PlatformSetting::get('ranking_sponsored_slots'));

        $promo = $this->promo('promo_cv');
        $this->actingAs($admin)->put("/admin/promociones/{$promo->id}", ['name' => 'CV destacado', 'duration_hours' => 240, 'is_active' => true])->assertSessionHasNoErrors();
        $this->assertSame(240, $promo->fresh()->duration_hours);
        $this->assertSame(2, AuditLog::whereIn('action', ['setting.updated', 'promotion.updated'])->count());

        $this->actingAs($admin)->get('/admin/parametros')->assertInertia(fn ($p) => $p->component('admin/Settings'));
        $p = $this->pro();
        $this->actingAs($p->user)->put('/admin/parametros/ranking_sponsored_slots', ['value' => '99'])->assertForbidden();
        $this->actingAs($p->user)->get('/profesional/promociones')->assertInertia(fn ($pg) => $pg->component('professional/Promotions')->has('promotions', 6));
    }
}
