<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\CreditPackage;
use App\Models\Payment;
use App\Models\Recharge;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RechargeTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private User $admin;

    private CreditPackage $package;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(PricingSeeder::class);
        $this->pro = $this->makeUser(UserRole::Professional);
        $this->admin = $this->makeUser(UserRole::Admin);
        $this->package = CreditPackage::where('price_bs', '50.00')->sole();
    }

    private function makeUser(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function submit(string $reference = 'TRX-123456', ?User $as = null, ?CreditPackage $package = null)
    {
        return $this->actingAs($as ?? $this->pro)->post('/profesional/recargas', [
            'package_id' => ($package ?? $this->package)->id, 'method' => 'qr', 'reference' => $reference,
            'proof' => UploadedFile::fake()->image('comprobante.jpg', 600, 900),
        ]);
    }

    private function balance(): int
    {
        return (int) Wallet::where('user_id', $this->pro->id)->value('balance');
    }

    public function test_seeded_packages_match_the_commercial_model(): void
    {
        $this->assertSame(
            [['20.00', 10], ['50.00', 25], ['100.00', 50], ['200.00', 100], ['500.00', 250]],
            CreditPackage::orderBy('price_bs')->get()->map(fn ($p) => [(string) $p->price_bs, $p->credits])->all(),
        );
    }

    public function test_recharge_is_credited_only_after_admin_approval_and_only_once(): void
    {
        $this->submit()->assertSessionHasNoErrors();
        $recharge = Recharge::sole();
        $payment = Payment::sole();

        $this->assertSame('pending', $recharge->status);
        $this->assertSame(0, $this->balance());
        Storage::disk('local')->assertExists($payment->proof_path);

        $this->actingAs($this->admin)->post("/admin/pagos/{$payment->id}/aprobar")->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/admin/pagos/{$payment->id}/aprobar")->assertSessionHasNoErrors(); // doble aprobación

        $this->assertSame(25, $this->balance());
        $this->assertSame(1, WalletTransaction::where('type', 'recharge')->count());
        $this->assertSame('approved', $recharge->fresh()->status);
        $this->assertSame($this->admin->id, $payment->fresh()->reviewed_by);
        $this->assertSame(1, AuditLog::where('action', 'payment.approved')->count());
        $this->assertSame([], app(WalletService::class)->findInconsistencies());
    }

    public function test_the_same_transaction_number_cannot_be_used_twice(): void
    {
        $this->submit('TRX-123456')->assertSessionHasNoErrors();
        $this->submit('trx 123456')->assertSessionHasErrors('reference'); // misma referencia normalizada
        $this->submit('TRX-123456', $this->makeUser(UserRole::Professional))->assertSessionHasErrors('reference');

        $this->assertSame(1, Payment::count());
    }

    public function test_rejection_credits_nothing_and_frees_the_reference(): void
    {
        $this->submit('ABC999');
        $payment = Payment::sole();

        $this->actingAs($this->admin)->post("/admin/pagos/{$payment->id}/rechazar", ['reason' => 'Comprobante ilegible'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/admin/pagos/{$payment->id}/aprobar")->assertSessionHasErrors('payment');

        $this->assertSame(0, $this->balance());
        $this->assertSame('rejected', Recharge::sole()->status);
        $this->submit('ABC999')->assertSessionHasNoErrors(); // puede reenviarlo bien
    }

    public function test_package_changes_do_not_alter_requested_recharges(): void
    {
        $this->submit();
        $this->actingAs($this->admin)->put("/admin/paquetes/{$this->package->id}", ['name' => 'Promo', 'price_bs' => '60', 'credits' => 20, 'is_active' => true])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post('/admin/pagos/'.Payment::sole()->id.'/aprobar');

        $this->assertSame(25, $this->balance());
        $this->assertSame('50.00', (string) Recharge::sole()->price_bs);
        $this->assertSame(1, AuditLog::where('action', 'package.updated')->count());
    }

    public function test_limits_on_pending_recharges_and_inactive_packages(): void
    {
        foreach (['R1111', 'R2222', 'R3333'] as $ref) {
            $this->submit($ref)->assertSessionHasNoErrors();
        }
        $this->submit('R4444')->assertSessionHasErrors('package_id');

        $inactive = CreditPackage::where('price_bs', '20.00')->sole();
        $inactive->update(['is_active' => false]);
        $this->submit('R5555', $this->makeUser(UserRole::Professional), $inactive)->assertSessionHasErrors('package_id');
    }

    public function test_owner_cancels_pending_recharge(): void
    {
        $this->submit();
        $recharge = Recharge::sole();

        $this->actingAs($this->makeUser(UserRole::Professional))->post("/profesional/recargas/{$recharge->id}/cancelar")->assertNotFound();
        $this->actingAs($this->pro)->post("/profesional/recargas/{$recharge->id}/cancelar")->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $recharge->fresh()->status);
        $this->assertSame('cancelled', Payment::sole()->status);
    }

    public function test_proof_is_private_and_only_admins_review(): void
    {
        $this->submit();
        $payment = Payment::sole();

        $this->actingAs($this->pro)->get("/pagos/{$payment->id}/comprobante")->assertOk();
        $this->actingAs($this->admin)->get("/pagos/{$payment->id}/comprobante")->assertOk();
        $this->actingAs($this->makeUser(UserRole::Professional))->get("/pagos/{$payment->id}/comprobante")->assertNotFound();

        $this->actingAs($this->pro)->post("/admin/pagos/{$payment->id}/aprobar")->assertForbidden();
        $this->assertSame(0, $this->balance());
    }

    public function test_clients_cannot_recharge_and_pages_render(): void
    {
        $this->actingAs($this->makeUser(UserRole::Client))->get('/profesional/recargas')->assertForbidden();
        $this->actingAs($this->pro)->get('/profesional/recargas')->assertInertia(fn ($p) => $p->component('professional/Recharges')->has('packages', 5));
        $this->actingAs($this->admin)->get('/admin/pagos')->assertInertia(fn ($p) => $p->component('admin/Payments'));
    }

    public function test_admin_updates_payment_instructions_and_qr(): void
    {
        $this->actingAs($this->admin)->post('/admin/instrucciones-pago', [
            'instructions' => 'Banco Unión · Cuenta 1-234567 · Metaline SRL', 'qr' => UploadedFile::fake()->image('qr.png', 400, 400),
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->pro)->get('/profesional/recargas')
            ->assertInertia(fn ($p) => $p->where('instructions', 'Banco Unión · Cuenta 1-234567 · Metaline SRL')->whereNot('qrUrl', null));
    }
}
