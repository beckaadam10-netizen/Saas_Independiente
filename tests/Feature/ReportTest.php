<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WalletTransactionType as T;
use App\Models\Category;
use App\Models\Payment;
use App\Models\PremiumPlan;
use App\Models\PremiumSubscription;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Models\Specialty;
use App\Models\User;
use App\Services\WalletService;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pro;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 10:00:00');
        Storage::fake('local');
        $this->seed(PricingSeeder::class);
        $this->admin = $this->makeUser(UserRole::Admin);
        $this->pro = $this->makeUser(UserRole::Professional);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function approvedRecharge(string $ref, string $packagePrice): void
    {
        $package = \App\Models\CreditPackage::where('price_bs', $packagePrice)->sole();
        $this->actingAs($this->pro)->post('/profesional/recargas', ['package_id' => $package->id, 'method' => 'qr', 'reference' => $ref, 'proof' => UploadedFile::fake()->image('c.jpg', 400, 600)]);
        $this->actingAs($this->admin)->post('/admin/pagos/'.Payment::latest('id')->first()->id.'/aprobar');
    }

    public function test_financial_figures_come_from_approved_payments_and_the_ledger(): void
    {
        $this->approvedRecharge('REC-0001', '50.00');   // 25 créditos, Bs 50
        $this->approvedRecharge('REC-0002', '100.00');  // 50 créditos, Bs 100
        // Un pago pendiente y uno rechazado NO son ingresos.
        $package = \App\Models\CreditPackage::where('price_bs', '20.00')->sole();
        $this->actingAs($this->pro)->post('/profesional/recargas', ['package_id' => $package->id, 'method' => 'qr', 'reference' => 'REC-0003', 'proof' => UploadedFile::fake()->image('c.jpg', 400, 600)]);
        $this->actingAs($this->pro)->post('/profesional/premium', ['method' => 'bank_transfer', 'reference' => 'PREM-0001', 'proof' => UploadedFile::fake()->image('p.jpg', 400, 600)]);
        $this->actingAs($this->admin)->post('/admin/pagos/'.Payment::where('reference', 'PREM-0001')->value('id').'/aprobar');

        $wallets = app(WalletService::class);
        $wallets->debit($this->pro, 5, T::HiringCharge, 'Contratación', 'h1');
        $wallets->debit($this->pro, 10, T::PromotionCharge, 'Promo', 'p1');
        $wallets->credit($this->pro, 3, T::PromotionalCredit, 'Bienvenida', 'pc1');

        $this->actingAs($this->admin)->get('/admin/reportes')
            ->assertInertia(fn ($p) => $p
                ->component('admin/Reports')
                ->has('revenue', 12)
                ->where('revenue.11', ['month' => '2026-12', 'recharges' => '150.00', 'premium' => '2000.00', 'total' => '2150.00'])
                ->where('credits.11.issued', 78)       // 25 + 50 + 3
                ->where('credits.11.consumed', 15)     // 5 + 10
                ->where('outstanding.credits', 63)     // 78 − 15
                ->where('outstanding.value_bs', '126.00')
                ->where('users.active_premium', 1));
    }

    public function test_commercial_funnel_and_categories(): void
    {
        $client = $this->makeUser(UserRole::Client);
        $category = Category::create(['name' => 'Plomería', 'is_active' => true]);
        $specialty = Specialty::create(['category_id' => $category->id, 'name' => 'Fugas']);
        $profile = $this->pro->professionalProfile()->create(['is_available' => true]);
        $profile->serviceAreas()->create(['label' => 'Z', 'lat' => -16.5, 'lng' => -68.13, 'radius_km' => 10]);
        $profile->specialties()->attach($specialty);
        app(WalletService::class)->credit($this->pro, 10, T::Recharge, 'Recarga', 'r');

        foreach ([1, 2, 3] as $i) {
            $this->actingAs($client)->post('/cliente/solicitudes', ['category_id' => $category->id, 'title' => "Fuga $i", 'description' => 'Hay una fuga de agua en el baño.', 'budget' => '100', 'lat' => -16.5, 'lng' => -68.13, 'radius_km' => 5]);
        }
        [$r1, $r2] = ServiceRequest::orderBy('id')->take(2)->get()->all();
        foreach ([$r1, $r2] as $r) {
            $this->actingAs($this->pro)->post("/profesional/solicitudes/{$r->id}/oferta", ['amount' => '100']);
        }
        $this->actingAs($client)->post("/cliente/solicitudes/{$r1->id}/ofertas/".ServiceOffer::where('service_request_id', $r1->id)->value('id').'/elegir');
        $this->actingAs($this->pro)->post("/profesional/solicitudes/{$r1->id}/confirmar");

        $this->actingAs($this->admin)->get('/admin/reportes')
            ->assertInertia(fn ($p) => $p
                ->where('funnel.0.count', 3)
                ->where('funnel.1.count', 2)
                ->where('funnel.2.count', 1)
                ->where('funnel.3.count', 0)
                ->where('categories.0', ['name' => 'Plomería', 'requests' => 3, 'hirings' => 1])
                ->where('activity.11', ['month' => '2026-12', 'requests' => 3, 'hirings' => 1]));
    }

    public function test_csv_export_and_access_control(): void
    {
        $this->approvedRecharge('REC-0009', '20.00');

        $csv = $this->actingAs($this->admin)->get('/admin/reportes/financiero.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Ingresos recargas (Bs)', $csv);
        $this->assertStringContainsString('2026-12;20.00;0.00;20.00;10;0', $csv);

        $this->actingAs($this->pro)->get('/admin/reportes')->assertForbidden();
        $this->actingAs($this->pro)->get('/admin/reportes/financiero.csv')->assertForbidden();
    }

    public function test_full_stats_are_a_premium_benefit(): void
    {
        $this->pro->professionalProfile()->create([]);

        $this->actingAs($this->pro)->get('/profesional/estadisticas')
            ->assertInertia(fn ($p) => $p->component('professional/Stats')->has('basic')->where('advanced', null));

        PremiumSubscription::forceCreate(['user_id' => $this->pro->id, 'premium_plan_id' => PremiumPlan::sole()->id, 'price_bs' => '2000', 'duration_days' => 365, 'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addYear()]);

        $this->actingAs($this->pro)->get('/profesional/estadisticas')
            ->assertInertia(fn ($p) => $p->has('advanced.monthly', 12)->where('advanced.credits_spent', 0));
    }
}
