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

    /** "Ya pagué" del paquete elegido: sin comprobante ni número de transacción. */
    private function submit(?User $as = null, ?CreditPackage $package = null)
    {
        return $this->actingAs($as ?? $this->pro)->post('/profesional/recargas', ['package_id' => ($package ?? $this->package)->id]);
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
        $this->assertNull($payment->proof_path);
        $this->assertSame('qr', $payment->method);
        $this->assertStringStartsWith(Payment::payerCode($this->pro).'-', $payment->reference);

        $this->actingAs($this->admin)->post("/admin/pagos/{$payment->id}/aprobar")->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/admin/pagos/{$payment->id}/aprobar")->assertSessionHasNoErrors(); // doble aprobación

        $this->assertSame(25, $this->balance());
        $this->assertSame(1, WalletTransaction::where('type', 'recharge')->count());
        $this->assertSame('approved', $recharge->fresh()->status);
        $this->assertSame($this->admin->id, $payment->fresh()->reviewed_by);
        $this->assertSame(1, AuditLog::where('action', 'payment.approved')->count());
        $this->assertSame([], app(WalletService::class)->findInconsistencies());
    }

    public function test_each_payment_gets_a_unique_server_generated_reference(): void
    {
        $this->submit()->assertSessionHasNoErrors();
        $this->submit()->assertSessionHasNoErrors();
        $other = $this->makeUser(UserRole::Professional);
        $this->submit($other)->assertSessionHasNoErrors();

        $refs = Payment::pluck('reference');
        $this->assertCount(3, $refs->unique());
        $this->assertSame(2, Payment::where('reference', 'like', Payment::payerCode($this->pro).'-%')->count());
        // El navegador no puede imponer la referencia ni el método.
        $this->actingAs($this->pro)->post('/profesional/recargas', ['package_id' => $this->package->id, 'reference' => 'X', 'method' => 'bank_transfer']);
        $this->assertSame(0, Payment::where('reference', 'X')->orWhere('method', 'bank_transfer')->count());
    }

    public function test_rejection_credits_nothing_and_frees_the_reference(): void
    {
        $this->submit();
        $payment = Payment::sole();

        $this->actingAs($this->admin)->post("/admin/pagos/{$payment->id}/rechazar", ['reason' => 'No encontramos el pago'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/admin/pagos/{$payment->id}/aprobar")->assertSessionHasErrors('payment');

        $this->assertSame(0, $this->balance());
        $this->assertSame('rejected', Recharge::sole()->status);
        $this->submit()->assertSessionHasNoErrors(); // puede volver a intentarlo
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
        foreach (range(1, 3) as $_) {
            $this->submit()->assertSessionHasNoErrors();
        }
        $this->submit()->assertSessionHasErrors('package_id'); // máximo de recargas en revisión

        $inactive = CreditPackage::where('price_bs', '20.00')->sole();
        $inactive->update(['is_active' => false]);
        $this->submit($this->makeUser(UserRole::Professional), $inactive)->assertSessionHasErrors('package_id');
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

    public function test_qr_payments_have_no_proof_file_and_only_admins_review(): void
    {
        $this->submit();
        $payment = Payment::sole();

        $this->actingAs($this->pro)->get("/pagos/{$payment->id}/comprobante")->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/pagos')->assertInertia(fn ($p) => $p->where('payments.data.0.payer_code', Payment::payerCode($this->pro))->where('payments.data.0.has_proof', false));
        $this->actingAs($this->pro)->get('/profesional/recargas')->assertInertia(fn ($p) => $p->where('payerCode', Payment::payerCode($this->pro)));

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
