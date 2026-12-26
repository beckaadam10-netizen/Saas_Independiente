<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // En producción todas las URLs generadas usan HTTPS (Caddy termina TLS).
        if ($this->app->isProduction()) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
        // Nombres estables para relaciones polimórficas (pagos).
        \Illuminate\Database\Eloquent\Relations\Relation::morphMap(['recharge' => \App\Models\Recharge::class, 'premium_subscription' => \App\Models\PremiumSubscription::class]);
        //
    }
}
