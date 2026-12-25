<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $overrides = [])
    {
        return $this->post('/register', $overrides + [
            'name' => 'Ana', 'email' => 'ana@example.com',
            'password' => 'password', 'password_confirmation' => 'password', 'role' => 'professional',
        ]);
    }

    private function userWith(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_professional_registers_and_lands_on_professional_home(): void
    {
        $this->register()->assertRedirect(route('dashboard'));

        $user = User::where('email', 'ana@example.com')->sole();
        $this->assertSame(UserRole::Professional, $user->role);
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('professional.home'));
    }

    public function test_nobody_can_register_as_admin_or_without_role(): void
    {
        $this->register(['role' => 'admin'])->assertSessionHasErrors('role');
        $this->register(['role' => ''])->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->create();
        $user->fill(['role' => 'admin'])->save();

        $this->assertSame(UserRole::Client, $user->fresh()->role);
    }

    public function test_each_area_is_restricted_to_its_role(): void
    {
        $client = $this->userWith(UserRole::Client);
        $pro = $this->userWith(UserRole::Professional);
        $admin = $this->userWith(UserRole::Admin);

        $this->actingAs($client)->get('/cliente')->assertOk();
        $this->actingAs($client)->get('/profesional')->assertForbidden();
        $this->actingAs($client)->get('/admin')->assertForbidden();

        $this->actingAs($pro)->get('/profesional')->assertOk();
        $this->actingAs($pro)->get('/admin')->assertForbidden();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/cliente')->assertForbidden();
    }

    public function test_suspended_user_is_logged_out(): void
    {
        $user = $this->userWith(UserRole::Client);
        $user->suspended_at = now();
        $user->save();

        $this->actingAs($user)->get('/cliente')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_is_created_only_from_the_console_and_audited(): void
    {
        $this->artisan('app:create-admin', ['email' => 'admin@metaline.dev', '--password' => 'una-clave-segura'])->assertSuccessful();
        $this->artisan('app:create-admin', ['email' => 'otro@metaline.dev', '--password' => 'corta'])->assertFailed();

        $admin = User::where('email', 'admin@metaline.dev')->sole();
        $this->assertTrue($admin->isAdmin());
        $this->assertSame(1, AuditLog::where('action', 'admin.created')->count());

        $this->expectException(LogicException::class);
        AuditLog::first()->delete();
    }
}
