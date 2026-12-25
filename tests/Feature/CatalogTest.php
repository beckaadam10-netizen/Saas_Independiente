<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Specialty;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_seeder_loads_catalog_once(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->seed(CatalogSeeder::class);

        $this->assertSame(24, Category::count());
        $this->assertTrue(Specialty::where('name', 'Tableros eléctricos')->exists());
        $this->assertSame('electricidad', Category::where('name', 'Electricidad')->value('slug'));
    }

    public function test_admin_manages_catalog_with_audit_and_two_level_limit(): void
    {
        $admin = $this->makeUser(UserRole::Admin);

        $this->actingAs($admin)->post('/admin/categorias', ['name' => 'Hogar', 'is_active' => true])->assertSessionHasNoErrors();
        $home = Category::where('name', 'Hogar')->sole();
        $this->actingAs($admin)->post('/admin/categorias', ['name' => 'Gasfitería', 'parent_id' => $home->id, 'is_active' => true])->assertSessionHasNoErrors();
        $child = Category::where('name', 'Gasfitería')->sole();

        // Tercer nivel: no.
        $this->actingAs($admin)->post('/admin/categorias', ['name' => 'Nivel 3', 'parent_id' => $child->id, 'is_active' => true])->assertSessionHasErrors('parent_id');
        // Una categoría con hijos no puede volverse subcategoría.
        $other = Category::create(['name' => 'Otra', 'is_active' => true]);
        $this->actingAs($admin)->put("/admin/categorias/{$home->id}", ['name' => 'Hogar', 'parent_id' => $other->id, 'is_active' => true])->assertSessionHasErrors('parent_id');

        $this->actingAs($admin)->post('/admin/especialidades', ['category_id' => $child->id, 'name' => 'Termotanques', 'is_active' => true])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/especialidades', ['category_id' => $child->id, 'name' => 'Termotanques', 'is_active' => true])->assertSessionHasErrors('name');

        $this->assertSame(3, AuditLog::whereIn('action', ['category.created', 'specialty.created'])->count());
    }

    public function test_only_admins_reach_catalog_management(): void
    {
        foreach ([UserRole::Client, UserRole::Professional] as $role) {
            $user = $this->makeUser($role);
            $this->actingAs($user)->get('/admin/catalogo')->assertForbidden();
            $this->actingAs($user)->post('/admin/categorias', ['name' => 'X', 'is_active' => true])->assertForbidden();
        }
        $this->assertSame(0, Category::count());
    }

    public function test_professional_selects_specialties_within_limit_and_only_active_ones(): void
    {
        $this->seed(CatalogSeeder::class);
        PlatformSetting::create(['key' => 'specialties_max_free', 'value' => '2', 'type' => 'int']);
        $pro = $this->makeUser(UserRole::Professional);
        [$a, $b, $c] = Specialty::orderBy('id')->take(3)->pluck('id')->all();

        $this->actingAs($pro)->put('/profesional/especialidades', ['specialty_ids' => [$a, $b, $c]])->assertSessionHasErrors('specialty_ids');
        $this->actingAs($pro)->put('/profesional/especialidades', ['specialty_ids' => [$a, $b]])->assertSessionHasNoErrors();
        $this->assertSame([$a, $b], $pro->professionalProfile->specialties()->orderBy('specialties.id')->pluck('specialties.id')->all());

        // Desactivada por administración: no se puede agregar nueva, pero la que ya tenía se conserva.
        Specialty::whereKey($b)->update(['is_active' => false]);
        Specialty::whereKey($c)->update(['is_active' => false]);
        $this->actingAs($pro)->put('/profesional/especialidades', ['specialty_ids' => [$b, $c]])->assertSessionHasErrors('specialty_ids');
        $this->actingAs($pro)->put('/profesional/especialidades', ['specialty_ids' => [$b]])->assertSessionHasNoErrors();

        // Una categoría inactiva vuelve no seleccionables sus especialidades.
        $s = Specialty::where('id', '!=', $a)->where('is_active', true)->first();
        $s->category->update(['is_active' => false]);
        $this->actingAs($pro)->put('/profesional/especialidades', ['specialty_ids' => [$b, $s->id]])->assertSessionHasErrors('specialty_ids');
    }

    public function test_used_specialty_cannot_be_deleted(): void
    {
        $this->seed(CatalogSeeder::class);
        $admin = $this->makeUser(UserRole::Admin);
        $pro = $this->makeUser(UserRole::Professional);
        $specialty = Specialty::first();
        $pro->professionalProfile()->create([])->specialties()->attach($specialty);

        $this->actingAs($admin)->delete("/admin/especialidades/{$specialty->id}")->assertSessionHas('error');
        $this->actingAs($admin)->delete("/admin/categorias/{$specialty->category_id}")->assertSessionHas('error');
        $this->assertModelExists($specialty);
    }

    public function test_client_home_lists_only_active_categories(): void
    {
        $this->seed(CatalogSeeder::class);
        Category::where('name', 'Belleza')->update(['is_active' => false]);

        $this->actingAs($this->makeUser(UserRole::Client))->get('/cliente')
            ->assertInertia(fn ($page) => $page->component('client/Home')->has('categories', 23));
    }
}
