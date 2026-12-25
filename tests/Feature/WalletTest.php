<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WalletTransactionType as T;
use App\Exceptions\InsufficientCreditsException;
use App\Models\AuditLog;
use App\Models\PricingRule;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    private WalletService $wallets;

    private User $pro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wallets = app(WalletService::class);
        $this->pro = $this->makeUser(UserRole::Professional);
    }

    private function makeUser(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_credits_and_debits_keep_a_consistent_ledger(): void
    {
        $this->wallets->credit($this->pro, 25, T::Recharge, 'Recarga Bs 50', 'k1');
        $this->wallets->debit($this->pro, 5, T::HiringCharge, 'Contratación #1', 'k2');
        $this->wallets->debit($this->pro, 3, T::PromotionCharge, 'Destacado 24 h', 'k3');

        $wallet = Wallet::where('user_id', $this->pro->id)->sole();
        $this->assertSame(17, $wallet->balance);

        $rows = WalletTransaction::orderBy('id')->get(['amount', 'balance_before', 'balance_after'])->toArray();
        $this->assertSame([
            ['amount' => 25, 'balance_before' => 0, 'balance_after' => 25],
            ['amount' => -5, 'balance_before' => 25, 'balance_after' => 20],
            ['amount' => -3, 'balance_before' => 20, 'balance_after' => 17],
        ], $rows);
        $this->assertSame([], $this->wallets->findInconsistencies());
    }

    public function test_balance_never_goes_negative(): void
    {
        $this->wallets->credit($this->pro, 4, T::Recharge, 'Recarga', 'k1');

        try {
            $this->wallets->debit($this->pro, 5, T::HiringCharge, 'Contratación', 'k2');
            $this->fail('Debió rechazar el cobro.');
        } catch (InsufficientCreditsException $e) {
            $this->assertSame(4, $e->balance);
            $this->assertSame(5, $e->required);
        }

        $this->assertSame(4, Wallet::sole()->balance);
        $this->assertSame(1, WalletTransaction::count());
    }

    public function test_same_idempotency_key_never_charges_twice(): void
    {
        $this->wallets->credit($this->pro, 10, T::Recharge, 'Recarga', 'r1');
        $a = $this->wallets->debit($this->pro, 5, T::HiringCharge, 'Contratación #7', 'hiring:7');
        $b = $this->wallets->debit($this->pro, 5, T::HiringCharge, 'Contratación #7', 'hiring:7');

        $this->assertSame($a->id, $b->id);
        $this->assertSame(5, Wallet::sole()->balance);

        // Reusar la clave para otra operación es un error, no un cobro silencioso.
        $this->expectException(LogicException::class);
        $this->wallets->debit($this->pro, 3, T::PromotionCharge, 'Otra cosa', 'hiring:7');
    }

    public function test_ledger_rows_are_immutable(): void
    {
        $tx = $this->wallets->credit($this->pro, 10, T::Recharge, 'Recarga', 'k1');

        try {
            $tx->forceFill(['amount' => 999])->save();
            $this->fail('No debe poder editarse.');
        } catch (LogicException) {
        }

        $this->expectException(LogicException::class);
        $tx->delete();
    }

    public function test_database_rejects_inconsistent_rows_and_negative_balance(): void
    {
        $wallet = $this->wallets->walletFor($this->pro);

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('wallet_transactions')->insert([
            'wallet_id' => $wallet->id, 'type' => 'recharge', 'amount' => 10, 'balance_before' => 0, 'balance_after' => 50,
            'reason' => 'x', 'status' => 'completed', 'idempotency_key' => 'bad',
        ]);
    }

    public function test_refund_is_compensating_and_happens_once(): void
    {
        $this->wallets->credit($this->pro, 10, T::Recharge, 'Recarga', 'k1');
        $charge = $this->wallets->debit($this->pro, 5, T::HiringCharge, 'Contratación #1', 'hiring:1');

        $refund = $this->wallets->refund($charge, 'Cliente no se presentó');
        $this->assertSame(5, $refund->amount);
        $this->assertSame(T::Refund, $refund->type);
        $this->assertSame(10, Wallet::sole()->balance);
        $this->assertNotNull(WalletTransaction::find($charge->id)); // el cobro original se conserva

        $this->expectException(LogicException::class);
        $this->wallets->refund($charge->fresh(), 'Otra vez');
    }

    public function test_only_professionals_have_wallets(): void
    {
        $this->expectException(LogicException::class);
        $this->wallets->walletFor($this->makeUser(UserRole::Client));
    }

    public function test_admin_adjustments_are_audited_and_cannot_overdraw(): void
    {
        $admin = $this->makeUser(UserRole::Admin);
        $url = "/admin/billeteras/{$this->pro->id}/movimientos";

        $this->actingAs($admin)->post($url, ['type' => 'promotional_credit', 'credits' => 10, 'reason' => 'Bienvenida', 'idempotency_key' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post($url, ['type' => 'administrative_adjustment', 'credits' => -50, 'reason' => 'Corrección', 'idempotency_key' => (string) Str::uuid()])->assertSessionHasErrors('credits');
        $this->actingAs($admin)->post($url, ['type' => 'promotional_credit', 'credits' => -1, 'reason' => 'Mal uso', 'idempotency_key' => (string) Str::uuid()])->assertSessionHasErrors('credits');
        $this->actingAs($admin)->post($url, ['type' => 'administrative_adjustment', 'credits' => 5, 'reason' => '', 'idempotency_key' => (string) Str::uuid()])->assertSessionHasErrors('reason');

        $this->assertSame(10, Wallet::sole()->balance);
        $this->assertSame($admin->id, WalletTransaction::sole()->created_by);
        $this->assertSame(1, AuditLog::where('action', 'credits.adjusted')->count());
    }

    public function test_non_admins_cannot_touch_credits_and_professionals_see_only_their_wallet(): void
    {
        $other = $this->makeUser(UserRole::Professional);
        $this->wallets->credit($other, 99, T::Recharge, 'Recarga', 'o1');

        $this->actingAs($this->pro)->post("/admin/billeteras/{$this->pro->id}/movimientos", ['type' => 'promotional_credit', 'credits' => 1000, 'reason' => 'Hackeo', 'idempotency_key' => (string) Str::uuid()])->assertForbidden();
        $this->actingAs($this->pro)->get('/profesional/billetera')->assertInertia(fn ($p) => $p->component('professional/Wallet')->where('balance', 0)->has('transactions.data', 0));
        $this->actingAs($this->makeUser(UserRole::Client))->get('/profesional/billetera')->assertForbidden();
    }

    public function test_tariffs_are_versioned_and_never_hardcoded(): void
    {
        $this->seed(PricingSeeder::class);
        $admin = $this->makeUser(UserRole::Admin);
        $this->assertSame(5, PricingRule::creditsFor(PricingRule::HIRING_CONFIRMED));

        $this->travel(1)->minutes();
        $this->actingAs($admin)->put('/admin/tarifas/hiring_confirmed', ['credits' => 6])->assertSessionHasNoErrors();

        $this->assertSame(6, PricingRule::creditsFor(PricingRule::HIRING_CONFIRMED));
        $this->assertSame(2, PricingRule::where('code', 'hiring_confirmed')->count());
        $this->assertNotNull(PricingRule::where('code', 'hiring_confirmed')->where('credits', 5)->value('valid_to'));
        $this->assertSame(1, AuditLog::where('action', 'tariff.updated')->count());

        PricingRule::query()->delete();
        $this->expectException(\RuntimeException::class);
        PricingRule::creditsFor(PricingRule::HIRING_CONFIRMED);
    }

    public function test_admin_wallet_pages_render(): void
    {
        $this->seed(PricingSeeder::class);
        $admin = $this->makeUser(UserRole::Admin);
        $this->actingAs($admin)->get('/admin/billeteras')->assertInertia(fn ($p) => $p->component('admin/Wallets'));
        $this->actingAs($admin)->get("/admin/billeteras/{$this->pro->id}")->assertInertia(fn ($p) => $p->component('admin/WalletShow'));
        $this->actingAs($admin)->get('/admin/tarifas')->assertInertia(fn ($p) => $p->component('admin/Tariffs')->has('tariffs', 7));
    }

    public function test_verify_command_detects_tampered_balance(): void
    {
        $this->wallets->credit($this->pro, 10, T::Recharge, 'Recarga', 'k1');
        $this->artisan('wallets:verify')->assertSuccessful();

        DB::table('wallets')->update(['balance' => 500]); // manipulación directa
        $this->artisan('wallets:verify')->assertFailed();
    }
}
