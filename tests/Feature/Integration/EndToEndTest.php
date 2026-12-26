<?php

namespace Tests\Feature\Integration;

use App\Models\CreditPackage;
use App\Models\Payment;
use App\Models\ProfessionalProfile;
use App\Models\ServiceHiring;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Recorrido completo del marketplace solo por HTTP, como lo haría una persona,
 * más un barrido de privacidad y aislamiento sobre lo creado.
 */
class EndToEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_marketplace_journey_and_privacy_sweep(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed([CatalogSeeder::class, PricingSeeder::class]);
        $this->artisan('app:create-admin', ['email' => 'admin@metaline.dev', '--password' => 'clave-segura-123'])->assertSuccessful();
        $admin = User::where('email', 'admin@metaline.dev')->sole();

        // 1. Registro de cliente y profesional.
        $this->post('/register', ['name' => 'Carla Mendoza', 'email' => 'carla@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'role' => 'client']);
        $this->post('/logout');
        $this->post('/register', ['name' => 'Pedro Pérez', 'email' => 'pedro@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'role' => 'professional']);
        $this->post('/logout');
        $client = User::where('email', 'carla@example.com')->sole();
        $pro = User::where('email', 'pedro@example.com')->sole();
        $client->update(['phone' => '+591 70000001']);

        // 2. El profesional arma su perfil, especialidad y zona.
        $specialty = \App\Models\Specialty::where('name', 'Instalaciones domiciliarias')->sole();
        $this->actingAs($pro)->put('/profesional/perfil', ['headline' => 'Electricista', 'bio' => 'Instalaciones.', 'years_experience' => 5, 'city' => 'La Paz', 'is_available' => true, 'phone' => '+591 71111111'])->assertSessionHasNoErrors();
        $this->actingAs($pro)->put('/profesional/especialidades', ['specialty_ids' => [$specialty->id]])->assertSessionHasNoErrors();
        $this->actingAs($pro)->post('/profesional/zonas', ['label' => 'Centro', 'lat' => -16.5, 'lng' => -68.13, 'radius_km' => 10])->assertSessionHasNoErrors();

        // 3. Recarga con comprobante y aprobación.
        $package = CreditPackage::where('price_bs', '20.00')->sole();
        $this->actingAs($pro)->post('/profesional/recargas', ['package_id' => $package->id, 'method' => 'qr', 'reference' => 'TX-9001', 'proof' => UploadedFile::fake()->image('c.jpg', 500, 800)])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/pagos/'.Payment::sole()->id.'/aprobar')->assertSessionHasNoErrors();
        $this->assertSame(10, Wallet::where('user_id', $pro->id)->value('balance'));

        // 4. Solicitud, oferta (contraoferta), elección y confirmación.
        $this->actingAs($client)->post('/cliente/solicitudes', [
            'category_id' => $specialty->category_id, 'title' => 'Instalar tomacorrientes', 'description' => 'Necesito instalar cuatro tomacorrientes nuevos.',
            'budget' => '120', 'lat' => -16.501, 'lng' => -68.131, 'address_label' => 'Av. Arce 2500, piso 3', 'radius_km' => 8,
        ])->assertRedirect();
        $request = ServiceRequest::sole();
        $this->actingAs($pro)->post("/profesional/solicitudes/{$request->id}/oferta", ['amount' => '150', 'message' => 'Incluye materiales.'])->assertSessionHasNoErrors();
        $offer = ServiceOffer::sole();
        $this->actingAs($client)->post("/cliente/solicitudes/{$request->id}/ofertas/{$offer->id}/elegir")->assertSessionHasNoErrors();
        $this->actingAs($pro)->post("/profesional/solicitudes/{$request->id}/confirmar")->assertRedirect(route('professional.hirings'));
        $hiring = ServiceHiring::sole();
        $this->assertSame(5, Wallet::where('user_id', $pro->id)->value('balance'));

        // 5. Trabajo, calificaciones y reporte.
        $this->actingAs($pro)->post("/contrataciones/{$hiring->id}/iniciar")->assertSessionHasNoErrors();
        $this->actingAs($client)->post("/contrataciones/{$hiring->id}/completar")->assertSessionHasNoErrors();
        $this->actingAs($client)->post("/contrataciones/{$hiring->id}/calificar", ['rating' => 5, 'comment' => 'Excelente'])->assertSessionHasNoErrors();
        $this->actingAs($pro)->post("/contrataciones/{$hiring->id}/calificar", ['rating' => 5])->assertSessionHasNoErrors();

        $this->actingAs($admin)->get('/admin/reportes')->assertInertia(fn ($p) => $p
            ->where('revenue.11.recharges', '20.00')
            ->where('funnel.3.count', 1)
            ->where('outstanding.credits', 5));
        $this->assertSame([], app(WalletService::class)->findInconsistencies());

        // 6. Barrido de privacidad: un extraño de cada rol no accede a nada privado.
        $strangerPro = User::factory()->create(); $strangerPro->role = \App\Enums\UserRole::Professional; $strangerPro->save();
        $strangerClient = User::factory()->create();
        $profile = ProfessionalProfile::where('user_id', $pro->id)->sole();
        $proof = Payment::sole();

        foreach ([$strangerPro, $strangerClient] as $stranger) {
            foreach ([
                "/cliente/solicitudes/{$request->id}",
                "/profesional/solicitudes/{$request->id}",
                "/pagos/{$proof->id}/comprobante",
                "/admin/billeteras/{$pro->id}",
            ] as $url) {
                $status = $this->actingAs($stranger)->get($url)->status();
                $this->assertContains($status, [403, 404], "$url respondió $status a un extraño");
            }
            foreach ([
                ['post', "/contrataciones/{$hiring->id}/cancelar", ['reason' => 'Intento ajeno de cancelar']],
                ['post', "/contrataciones/{$hiring->id}/reclamo", ['type' => 'other', 'description' => 'Reclamo de alguien ajeno al trabajo.']],
                ['post', "/contrataciones/{$hiring->id}/calificar", ['rating' => 1]],
                ['post', "/cliente/solicitudes/{$request->id}/cancelar", []],
                ['delete', "/profesional/solicitudes/{$request->id}/oferta", []],
            ] as [$method, $url, $data]) {
                $status = $this->actingAs($stranger)->{$method}($url, $data)->status();
                $this->assertContains($status, [403, 404], "$method $url respondió $status a un extraño");
            }
        }

        // El perfil público nunca muestra contacto, aun después de la contratación.
        $this->get("/profesionales/{$profile->id}")->assertOk()->assertDontSee('71111111')->assertDontSee('pedro@example.com');
        // El extraño profesional no ve la dirección ni el teléfono del cliente en ninguna parte.
        $this->actingAs($strangerPro)->get('/profesional/solicitudes')->assertDontSee('Av. Arce')->assertDontSee('70000001');
        // Las notificaciones de los profesionales no contienen datos de contacto del cliente.
        $this->assertFalse($pro->notifications()->get()->contains(fn ($n) => str_contains(json_encode($n->data), '70000001') || str_contains(json_encode($n->data), 'Av. Arce')));
    }
}
