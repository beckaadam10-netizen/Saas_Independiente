<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\WalletTransactionType;
use App\Models\Specialty;
use App\Models\User;
use App\Services\ServiceRequestService;
use App\Services\WalletService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Datos de demostración para explorar la app en local. NUNCA en producción.
 * Contraseña de todas las cuentas: password
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoSeeder no se ejecuta en producción.');
        }
        $this->call([CatalogSeeder::class, PricingSeeder::class]);

        $make = function (string $email, string $name, UserRole $role, ?string $phone = null): User {
            $user = User::firstOrNew(['email' => $email]);
            $user->fill(['name' => $name, 'password' => Hash::make('password'), 'phone' => $phone]);
            $user->role = $role;
            $user->email_verified_at = now();
            $user->save();

            return $user;
        };

        $make('admin@demo.bo', 'Admin Demo', UserRole::Admin);
        $client = $make('cliente@demo.bo', 'Carla Mendoza', UserRole::Client, '+591 70000001');
        $client->forceFill(['location_lat' => -16.5000, 'location_lng' => -68.1300, 'location_label' => 'Sopocachi'])->save();

        $electric = Specialty::where('name', 'Instalaciones domiciliarias')->firstOrFail();
        $plumbing = Specialty::where('name', 'Reparación de fugas')->firstOrFail();
        $pros = [
            ['pro1@demo.bo', 'Pedro Pérez', 'Electricista domiciliario', 8, [-16.505, -68.125], $electric, true],
            ['pro2@demo.bo', 'Lucía Quispe', 'Electricista y técnica en tableros', 12, [-16.520, -68.110], $electric, false],
            ['pro3@demo.bo', 'Jorge Mamani', 'Plomero con 15 años de experiencia', 15, [-16.495, -68.140], $plumbing, false],
        ];
        foreach ($pros as [$email, $name, $headline, $years, [$lat, $lng], $specialty, $verified]) {
            $user = $make($email, $name, UserRole::Professional, '+591 7'.random_int(1000000, 9999999));
            $profile = $user->professionalProfile()->firstOrCreate([]);
            $profile->fill(['headline' => $headline, 'bio' => "Atiendo en La Paz. $headline.", 'years_experience' => $years, 'city' => 'La Paz', 'is_available' => true])->save();
            $profile->forceFill(['verified_at' => $verified ? now() : null])->save();
            $profile->specialties()->syncWithoutDetaching([$specialty->id]);
            if (! $profile->serviceAreas()->exists()) {
                $profile->serviceAreas()->create(['label' => 'La Paz centro', 'lat' => $lat, 'lng' => $lng, 'radius_km' => 12]);
            }
            app(WalletService::class)->credit($user, 25, WalletTransactionType::PromotionalCredit, 'Créditos de demostración', "demo:{$user->id}");
        }

        if (! \App\Models\ServiceRequest::where('client_id', $client->id)->exists()) {
            app(ServiceRequestService::class)->create($client, [
                'category_id' => $electric->category_id, 'specialty_id' => $electric->id, 'title' => 'Cambiar tres enchufes de la cocina',
                'description' => 'Tres enchufes dañados en la cocina; uno hace chispas. Necesito que los cambien esta semana.',
                'budget' => '80', 'lat' => -16.5012, 'lng' => -68.1312, 'address_label' => 'Calle Belisario Salinas 123, depto 4B', 'radius_km' => 10,
            ]);
        }
    }
}
