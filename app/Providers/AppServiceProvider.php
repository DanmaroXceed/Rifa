<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        // Detrás del proxy/Cloudflare la petición llega como http, pero el sitio se
        // sirve por https: sin esto route() genera URLs http y el navegador bloquea
        // los fetch (contenido mixto). Se fuerza en producción o si APP_URL es https.
        if ($this->app->environment('production') || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
