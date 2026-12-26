<?php

namespace Tests\Feature\Integration;

use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Enums\WalletTransactionType as T;
use App\Models\Category;
use App\Models\ServiceHiring;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Concurrencia REAL: procesos PHP independientes atacan la misma billetera.
 * Usa truncado (no transacciones) para que los otros procesos vean los datos.
 */
class ConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    /**
     * El truncado limpia ANTES de cada prueba; aquí también se limpia DESPUÉS,
     * para no dejar datos confirmados que afecten a las pruebas siguientes
     * (que usan transacciones sobre la misma base).
     */
    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections();
        parent::tearDown();
    }

    private function env(): array
    {
        return ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => config('database.connections.mysql.database'), 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync'];
    }

    private function makeUser(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    /** @param list<string> $commands @return list<string> salidas */
    private function runParallel(array $commands): array
    {
        $results = Process::concurrently(function ($pool) use ($commands) {
            foreach ($commands as $cmd) {
                $pool->path(base_path())->env($this->env())->timeout(60)->command($cmd);
            }
        });

        return $results->collect()->map(fn ($r) => trim($r->output()).trim($r->errorOutput()))->values()->all();
    }

    public function test_parallel_debits_never_overdraw_and_keep_the_ledger_consistent(): void
    {
        $pro = $this->makeUser(UserRole::Professional);
        app(WalletService::class)->credit($pro, 10, T::Recharge, 'Recarga', 'seed');

        $outputs = $this->runParallel(array_map(fn ($i) => [PHP_BINARY, 'artisan', 'test:debit-probe', (string) $pro->id, "race-$i"], range(1, 6)));

        $this->assertSame(2, collect($outputs)->filter(fn ($o) => str_contains($o, 'OK'))->count(), implode(' | ', $outputs));
        $this->assertSame(4, collect($outputs)->filter(fn ($o) => str_contains($o, 'INSUFFICIENT'))->count());
        $this->assertSame(0, Wallet::where('user_id', $pro->id)->value('balance'));
        $this->assertSame(2, WalletTransaction::where('type', 'hiring_charge')->count());
        $this->assertSame([], app(WalletService::class)->findInconsistencies());
    }

    public function test_parallel_debits_with_the_same_key_charge_once(): void
    {
        $pro = $this->makeUser(UserRole::Professional);
        app(WalletService::class)->credit($pro, 50, T::Recharge, 'Recarga', 'seed');

        $this->runParallel(array_map(fn () => [PHP_BINARY, 'artisan', 'test:debit-probe', (string) $pro->id, 'same-key'], range(1, 5)));

        $this->assertSame(45, Wallet::where('user_id', $pro->id)->value('balance'));
        $this->assertSame(1, WalletTransaction::where('idempotency_key', 'same-key')->count());
    }

    public function test_parallel_confirmations_create_one_hiring_and_one_charge(): void
    {
        $this->seed(PricingSeeder::class);
        $client = $this->makeUser(UserRole::Client);
        $category = Category::create(['name' => 'Electricidad', 'is_active' => true]);
        $specialty = $category->specialties()->create(['name' => 'Instalaciones']);
        $profile = $this->makeUser(UserRole::Professional)->professionalProfile()->create(['is_available' => true]);
        $profile->serviceAreas()->create(['label' => 'Z', 'lat' => -16.5, 'lng' => -68.13, 'radius_km' => 10]);
        $profile->specialties()->attach($specialty);
        app(WalletService::class)->credit($profile->user, 20, T::Recharge, 'Recarga', 'seed');

        $request = new ServiceRequest(['category_id' => $category->id, 'title' => 'Enchufes', 'description' => 'Cambiar tres enchufes.', 'budget' => '80', 'lat' => -16.5, 'lng' => -68.13, 'radius_km' => 5]);
        $request->client()->associate($client);
        $request->status = RequestStatus::AwaitingProfessionalConfirmation;
        $request->confirmation_due_at = now()->addDay();
        $request->save();
        $offer = new ServiceOffer(['amount' => '80']);
        $offer->service_request_id = $request->id;
        $offer->professional_profile_id = $profile->id;
        $offer->status = OfferStatus::Selected;
        $offer->save();
        $request->forceFill(['selected_offer_id' => $offer->id])->save();

        $outputs = $this->runParallel(array_map(fn () => [PHP_BINARY, 'artisan', 'test:confirm-probe', (string) $profile->id, (string) $request->id], range(1, 4)));

        $this->assertSame(4, collect($outputs)->filter(fn ($o) => str_contains($o, 'OK'))->count(), implode(' | ', $outputs)); // idempotente: todas "OK"
        $this->assertSame(1, ServiceHiring::count());
        $this->assertSame(1, WalletTransaction::where('type', 'hiring_charge')->count());
        $this->assertSame(15, Wallet::where('user_id', $profile->user_id)->value('balance'));
    }
}
