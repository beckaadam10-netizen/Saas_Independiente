<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WalletTransactionType as T;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PremiumBenefit;
use App\Models\PremiumPlan;
use App\Models\PremiumSubscription;
use App\Models\User;
use App\Models\Wallet;
use App\Services\PremiumService;
use App\Services\WalletService;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PremiumTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(PricingSeeder::class);
        $this->pro = $this->makeUser(UserRole::Professional);
        $this->pro->professionalProfile()->create([]);
        $this->admin = $this->makeUser(UserRole::Admin);
    }

    private function makeUser(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function buy(string $reference = 'PREM-0001')
    {
        return $this->actingAs($this->pro)->post('/profesional/premium', [
            'method' => 'bank_transfer', 'reference' => $reference, 'proof' => UploadedFile::fake()->create('deposito.pdf', 200, 'application/pdf'),
        ]);
    }

    private function approveLatest(): void
    {
        $this->actingAs($this->admin)->post('/admin/pagos/'.Payment::latest('id')->first()->id.'/aprobar')->assertSessionHasNoErrors();
    }

    private function premium(): PremiumService
    {
        return new PremiumService(app(\App\Services\PaymentService::class), app(\App\Services\AuditLogger::class));
    }

    public function test_plan_seeded_as_annual_premium_without_monthly_options(): void
    {
        $plan = PremiumPlan::sole();
        $this->assertSame('ANNUAL_PREMIUM', $plan->code);
        $this->assertSame('2000.00', (string) $plan->price_bs);
        $this->assertSame(365, $plan->duration_days);
    }

    public function test_purchase_activates_for_365_days_after_approval_and_grants_no_credits(): void
    {
        $this->buy()->assertSessionHasNoErrors();
        $sub = PremiumSubscription::sole();
        $this->assertSame('pending', $sub->status);
        $this->assertSame('2000.00', (string) Payment::sole()->amount_bs);
        $this->assertFalse($this->premium()->isPremium($this->pro));

        $this->approveLatest();

        $sub->refresh();
        $this->assertSame('active', $sub->status);
        $this->assertEqualsWithDelta(365, $sub->starts_at->diffInDays($sub->ends_at), 0.01);
        $this->assertTrue($this->premium()->isPremium($this->pro));
        // Premium NO otorga créditos.
        $this->assertSame(0, (int) Wallet::where('user_id', $this->pro->id)->value('balance'));
    }

    public function test_premium_raises_limits_and_expiry_keeps_data_and_credits(): void
    {
        app(WalletService::class)->credit($this->pro, 40, T::Recharge, 'Recarga', 'r1');
        $profile = $this->pro->professionalProfile;
        $this->assertSame(6, $profile->portfolioLimit());

        $this->buy();
        $this->approveLatest();
        $this->assertSame(30, $profile->fresh()->portfolioLimit());
        $this->assertSame(15, $profile->fresh()->specialtiesLimit());

        // Sube 8 fotos (más que el límite gratuito) mientras es Premium.
        foreach (range(1, 8) as $i) {
            $this->actingAs($this->pro)->post('/profesional/portafolio', ['title' => "Trabajo $i", 'image' => UploadedFile::fake()->image("t$i.jpg", 500, 500)])->assertSessionHasNoErrors();
        }

        $this->travel(366)->days();
        $this->artisan('premium:expire')->assertSuccessful();

        $this->assertSame('expired', PremiumSubscription::sole()->status);
        $this->assertFalse($this->premium()->isPremium($this->pro));
        $this->assertSame(6, $profile->fresh()->portfolioLimit());
        // Se conservan perfil, fotos y créditos; solo no puede agregar más allá del límite gratuito.
        $this->assertSame(8, $profile->portfolio()->count());
        $this->assertSame(40, (int) Wallet::where('user_id', $this->pro->id)->value('balance'));
        $this->actingAs($this->pro)->post('/profesional/portafolio', ['title' => 'Otra', 'image' => UploadedFile::fake()->image('x.jpg', 500, 500)])->assertSessionHas('error');
    }

    public function test_manual_renewal_stacks_after_the_current_year(): void
    {
        $this->buy('PREM-A');
        $this->approveLatest();
        $first = PremiumSubscription::sole();

        $this->travel(100)->days();
        $this->buy('PREM-B')->assertSessionHasNoErrors();
        $this->approveLatest();

        $second = PremiumSubscription::latest('id')->first();
        $this->assertTrue($second->starts_at->equalTo($first->ends_at));
        $this->assertEqualsWithDelta(365, $second->starts_at->diffInDays($second->ends_at), 0.01);

        // Al vencer el primero, el segundo ya está vigente: sigue siendo Premium.
        $this->travel(270)->days();
        $this->artisan('premium:expire');
        $this->assertTrue($this->premium()->isPremium($this->pro));
    }

    public function test_only_one_pending_purchase_and_rejection_cancels(): void
    {
        $this->buy('PREM-1')->assertSessionHasNoErrors();
        $this->buy('PREM-2')->assertSessionHasErrors('plan');

        $this->actingAs($this->admin)->post('/admin/pagos/'.Payment::sole()->id.'/rechazar', ['reason' => 'Monto incompleto'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', PremiumSubscription::sole()->status);
        $this->assertFalse($this->premium()->isPremium($this->pro));
        $this->buy('PREM-2')->assertSessionHasNoErrors();
    }

    public function test_plan_price_change_does_not_affect_existing_purchase_and_is_audited(): void
    {
        $this->buy();
        $this->actingAs($this->admin)->put('/admin/premium/plan', ['price_bs' => '2500', 'duration_days' => 365, 'is_active' => true])->assertSessionHasNoErrors();

        $this->assertSame('2000.00', (string) PremiumSubscription::sole()->price_bs);
        $this->assertSame('2500.00', (string) PremiumPlan::sole()->price_bs);
        $this->assertSame(1, AuditLog::where('action', 'premium_plan.updated')->count());
        $this->actingAs($this->pro)->put('/admin/premium/plan', ['price_bs' => '1', 'duration_days' => 9999, 'is_active' => true])->assertForbidden();
    }

    public function test_suspension_removes_privileges_and_benefits_are_configurable(): void
    {
        $this->buy();
        $this->approveLatest();
        $sub = PremiumSubscription::sole();

        $benefit = PremiumBenefit::where('code', 'portfolio_max_items')->sole();
        $this->actingAs($this->admin)->put("/admin/premium/beneficios/{$benefit->id}", ['value' => 'abc', 'is_active' => true])->assertSessionHasErrors('value');
        $this->actingAs($this->admin)->put("/admin/premium/beneficios/{$benefit->id}", ['value' => '50', 'is_active' => true])->assertSessionHasNoErrors();
        $this->assertSame(50, $this->pro->professionalProfile->fresh()->portfolioLimit());

        $this->actingAs($this->admin)->post("/admin/premium/suscripciones/{$sub->id}/suspender", ['reason' => 'Uso indebido'])->assertSessionHasNoErrors();
        $this->assertFalse($this->premium()->isPremium($this->pro));
        $this->assertSame(6, $this->pro->professionalProfile->fresh()->portfolioLimit());

        $this->actingAs($this->admin)->post("/admin/premium/suscripciones/{$sub->id}/reactivar")->assertSessionHasNoErrors();
        $this->assertTrue($this->premium()->isPremium($this->pro));
    }

    public function test_public_profile_shows_premium_badge_only_while_active(): void
    {
        $id = $this->pro->professionalProfile->id;
        $this->get("/profesionales/$id")->assertInertia(fn ($p) => $p->where('profile.premium', false));

        $this->buy();
        $this->approveLatest();
        $this->get("/profesionales/$id")->assertInertia(fn ($p) => $p->where('profile.premium', true));
    }

    public function test_pages_render(): void
    {
        $this->actingAs($this->pro)->get('/profesional/premium')->assertInertia(fn ($p) => $p->component('professional/Premium')->where('plan.price_bs', '2000.00'));
        $this->actingAs($this->admin)->get('/admin/premium')->assertInertia(fn ($p) => $p->component('admin/Premium'));
        $this->actingAs($this->makeUser(UserRole::Client))->get('/profesional/premium')->assertForbidden();
    }
}
