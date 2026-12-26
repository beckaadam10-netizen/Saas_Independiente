<?php

namespace Tests\Feature\Professional;

use App\Enums\UserRole;
use App\Models\PlatformSetting;
use App\Models\ProfessionalProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(\Database\Seeders\CatalogSeeder::class); // el título profesional se elige del catálogo
        $this->pro = $this->makeUser(UserRole::Professional);
    }

    private function makeUser(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function profile(?User $user = null): ProfessionalProfile
    {
        return ($user ?? $this->pro)->professionalProfile()->firstOrCreate([]);
    }

    public function test_registering_as_professional_creates_an_empty_profile(): void
    {
        $this->post('/register', ['name' => 'Luis', 'email' => 'luis@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'role' => 'professional']);
        $this->post('/logout');
        $this->post('/register', ['name' => 'Eva', 'email' => 'eva@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'role' => 'client']);

        $this->assertNotNull(User::where('email', 'luis@example.com')->sole()->professionalProfile);
        $this->assertNull(User::where('email', 'eva@example.com')->sole()->professionalProfile);
    }

    public function test_professional_updates_profile_but_cannot_self_verify(): void
    {
        $electric = \App\Models\Category::where('name', 'Electricidad')->sole();
        $this->actingAs($this->pro)->put('/profesional/perfil', [
            'category_ids' => [$electric->id], 'headline' => 'Texto libre ignorado', 'bio' => 'Instalaciones y reparaciones.', 'years_experience' => 8,
            'city' => 'La Paz', 'is_available' => true, 'phone' => '+591 70000000', 'verified_at' => now()->toDateTimeString(),
        ])->assertSessionHasNoErrors();

        $profile = $this->profile();
        $this->assertSame('Electricidad', $profile->headline);
        $this->assertTrue($profile->is_available);
        $this->assertNull($profile->verified_at);
        $this->assertSame('+591 70000000', $this->pro->fresh()->phone);
    }

    public function test_professional_title_is_chosen_from_categories_and_drives_matching(): void
    {
        $cats = \App\Models\Category::whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();
        $base = ['bio' => null, 'years_experience' => 3, 'city' => 'La Paz', 'is_available' => true];

        // Sin categorías, con una inexistente o una subcategoría: no se guarda.
        $this->actingAs($this->pro)->put('/profesional/perfil', $base + ['category_ids' => []])->assertSessionHasErrors('category_ids');
        $this->actingAs($this->pro)->put('/profesional/perfil', $base + ['category_ids' => [999999]])->assertSessionHasErrors('category_ids.0');
        $child = \App\Models\Category::whereNotNull('parent_id')->first();
        if ($child) {
            $this->actingAs($this->pro)->put('/profesional/perfil', $base + ['category_ids' => [$child->id]])->assertSessionHasErrors('category_ids.0');
        }
        // Más categorías que el límite gratuito.
        $limit = PlatformSetting::get('specialties_max_free');
        $this->actingAs($this->pro)->put('/profesional/perfil', $base + ['category_ids' => $cats->take($limit + 1)->pluck('id')->all()])->assertSessionHasErrors('category_ids');

        // Dos categorías: el título las nombra y se asignan todas sus especialidades.
        [$a, $b] = [$cats[0], $cats[1]];
        $this->actingAs($this->pro)->put('/profesional/perfil', $base + ['category_ids' => [$b->id, $a->id]])->assertSessionHasNoErrors();
        $profile = $this->profile()->fresh('specialties.category');
        $this->assertSame("{$a->name} · {$b->name}", $profile->headline);
        $expected = \App\Models\Specialty::selectable()->whereHas('category', fn ($q) => $q->whereIn('id', [$a->id, $b->id])->orWhereIn('parent_id', [$a->id, $b->id]))->count();
        $this->assertSame($expected, $profile->specialties->count());
        $this->assertGreaterThan(0, $expected);

        // La página de edición devuelve las categorías elegidas.
        $this->actingAs($this->pro)->get('/profesional/perfil')->assertInertia(fn ($p) => $p->component('professional/Profile')->where('selectedCategories', fn ($ids) => collect($ids)->sort()->values()->all() === collect([$a->id, $b->id])->sort()->values()->all()));

        // Cambiar a una sola categoría quita las especialidades de la otra.
        $this->actingAs($this->pro)->put('/profesional/perfil', $base + ['category_ids' => [$a->id]])->assertSessionHasNoErrors();
        $this->assertTrue($this->profile()->fresh('specialties.category')->specialties->every(fn ($s) => ($s->category->parent_id ?? $s->category_id) === $a->id));
    }

    public function test_photo_must_be_a_valid_image(): void
    {
        $this->actingAs($this->pro)->post('/profesional/perfil/foto', ['photo' => UploadedFile::fake()->create('virus.php', 10, 'text/x-php')])
            ->assertSessionHasErrors('photo');
        $this->actingAs($this->pro)->post('/profesional/perfil/foto', ['photo' => UploadedFile::fake()->image('chica.jpg', 50, 50)])
            ->assertSessionHasErrors('photo');
        $this->actingAs($this->pro)->post('/profesional/perfil/foto', ['photo' => UploadedFile::fake()->image('yo.jpg', 400, 400)])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists($this->profile()->photo_path);
    }

    public function test_experience_items_are_scoped_to_their_owner(): void
    {
        $data = ['type' => 'work', 'title' => 'Técnico', 'organization' => 'Empresa X', 'started_on' => '2020-01-01'];
        $this->actingAs($this->pro)->post('/profesional/experiencias', $data)->assertSessionHasNoErrors();
        $item = $this->profile()->experiences()->sole();

        $this->actingAs($this->pro)->post('/profesional/experiencias', ['type' => 'work', 'title' => 'X', 'started_on' => '2022-01-01', 'ended_on' => '2021-01-01'])
            ->assertSessionHasErrors('ended_on');

        $intruder = $this->makeUser(UserRole::Professional);
        $this->actingAs($intruder)->put("/profesional/experiencias/{$item->id}", $data + ['title' => 'Hackeado'])->assertNotFound();
        $this->actingAs($intruder)->delete("/profesional/experiencias/{$item->id}")->assertNotFound();
        $this->assertSame('Técnico', $item->fresh()->title);
    }

    public function test_portfolio_respects_the_configurable_limit(): void
    {
        PlatformSetting::create(['key' => 'portfolio_max_items_free', 'value' => '2', 'type' => 'int']);

        foreach ([1, 2, 3] as $i) {
            $this->actingAs($this->pro)->post('/profesional/portafolio', ['title' => "Trabajo $i", 'image' => UploadedFile::fake()->image("t$i.jpg", 600, 400)]);
        }

        $this->assertSame(2, $this->profile()->portfolio()->count());
        $this->assertSame(2, count(Storage::disk('public')->allFiles()));
    }

    public function test_certification_file_is_private(): void
    {
        $this->actingAs($this->pro)->post('/profesional/certificaciones', [
            'title' => 'Instalador certificado', 'issuer' => 'INFOCAL', 'file' => UploadedFile::fake()->create('cert.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $cert = $this->profile()->certifications()->sole();

        Storage::disk('local')->assertExists($cert->file_path);
        $this->actingAs($this->pro)->get("/certificaciones/{$cert->id}/archivo")->assertOk();
        $this->actingAs($this->makeUser(UserRole::Admin))->get("/certificaciones/{$cert->id}/archivo")->assertOk();
        $this->actingAs($this->makeUser(UserRole::Client))->get("/certificaciones/{$cert->id}/archivo")->assertNotFound();
        $this->actingAs($this->makeUser(UserRole::Professional))->get("/certificaciones/{$cert->id}/archivo")->assertNotFound();
        $this->assertNull($cert->verified_at);
    }

    public function test_public_profile_hides_contact_data_and_suspended_profiles(): void
    {
        $this->pro->update(['phone' => '+591 71111111']);
        $profile = $this->profile();
        $profile->update(['headline' => 'Plomero', 'city' => 'Cochabamba']);

        $this->get("/profesionales/{$profile->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('professionals/Show')
                ->where('profile.headline', 'Plomero')
                ->missing('profile.phone')
                ->missing('profile.email'))
            ->assertDontSee('71111111')
            ->assertDontSee($this->pro->email);

        $this->pro->suspended_at = now();
        $this->pro->save();
        $this->get("/profesionales/{$profile->id}")->assertNotFound();
    }

    public function test_clients_cannot_reach_the_professional_area(): void
    {
        $this->actingAs($this->makeUser(UserRole::Client))->get('/profesional/perfil')->assertForbidden();
    }
}
