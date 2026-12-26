<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

// Los administradores no se registran por la web: se crean desde el servidor.
Artisan::command('app:create-admin {email} {--name=Administrador} {--password=}', function (AuditLogger $audit) {
    $data = [
        'email' => strtolower($this->argument('email')),
        'name' => $this->option('name'),
        'password' => $this->option('password') ?: $this->secret('Contraseña (mín. 12 caracteres)'),
    ];

    $validator = Validator::make($data, [
        'email' => 'required|email|unique:users,email',
        'name' => 'required|string|max:255',
        'password' => 'required|string|min:12',
    ]);
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    DB::transaction(function () use ($data, $audit) {
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password'])]);
        $user->role = UserRole::Admin;
        $user->email_verified_at = now();
        $user->save();
        $audit->record('admin.created', $user, null, ['email' => $user->email]);
    });

    $this->info("Administrador {$data['email']} creado.");

    return 0;
})->purpose('Crea una cuenta de administrador');

// Vence solicitudes abiertas cuyo plazo pasó (y sus ofertas pendientes).
Artisan::command('requests:expire', function (\App\Services\ServiceRequestService $service) {
    $this->info('Selecciones liberadas por falta de confirmación: '.app(\App\Services\HiringService::class)->releaseOverdueSelections());
    $this->info('Solicitudes vencidas: '.$service->expireDue());
})->purpose('Vence solicitudes sin oferta elegida');

Schedule::command('requests:expire')->everyFifteenMinutes()->withoutOverlapping();

// Verifica que cada billetera cuadre con su libro de movimientos.
Artisan::command('wallets:verify', function (\App\Services\WalletService $wallets) {
    $issues = $wallets->findInconsistencies();
    if (! $issues) {
        $this->info('Todas las billeteras cuadran con su libro.');

        return 0;
    }
    $this->table(['Billetera', 'Saldo', 'Suma del libro', 'Último saldo posterior'], $issues);
    \Illuminate\Support\Facades\Log::critical('Billeteras descuadradas', $issues);

    return 1;
})->purpose('Verifica la integridad de las billeteras');

Schedule::command('wallets:verify')->dailyAt('03:00');

// Vence planes Premium cumplidos: vuelven a la modalidad gratuita sin borrar datos ni créditos.
Artisan::command('premium:expire', function (\App\Services\PremiumService $premium) {
    $this->info('Planes Premium vencidos: '.$premium->expireDue());
})->purpose('Vence planes Premium cumplidos');

Schedule::command('premium:expire')->hourly()->withoutOverlapping();

// Marca como vencidas las promociones cumplidas (la vigencia real la define ends_at).
Artisan::command('promotions:expire', function (\App\Services\PromotionService $promotions) {
    $this->info('Promociones vencidas: '.$promotions->expireDue());
})->purpose('Vence promociones cumplidas');

Schedule::command('promotions:expire')->hourly()->withoutOverlapping();

// Solo en pruebas: sondas para verificar concurrencia real desde procesos paralelos.
if (app()->environment('testing')) {
    Artisan::command('test:debit-probe {user} {key} {credits=5}', function () {
        $user = User::findOrFail($this->argument('user'));
        try {
            app(\App\Services\WalletService::class)->debit($user, (int) $this->argument('credits'), \App\Enums\WalletTransactionType::HiringCharge, 'Sonda', $this->argument('key'));
            $this->line('OK');
        } catch (\App\Exceptions\InsufficientCreditsException) {
            $this->line('INSUFFICIENT');
        }
    });

    Artisan::command('test:confirm-probe {profile} {request}', function () {
        try {
            app(\App\Services\HiringService::class)->confirm(\App\Models\ProfessionalProfile::findOrFail($this->argument('profile')), \App\Models\ServiceRequest::findOrFail($this->argument('request')));
            $this->line('OK');
        } catch (\Throwable $e) {
            $this->line('ERR '.class_basename($e));
        }
    });
}