<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Validator;
use View;
use Illuminate\Support\Facades\Blade;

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

        // Forzar HTTPS en producción y manejar URLs locales de forma relativa
        if (config('app.env') === 'production' && !request()->is('10.1.50.2*') && !request()->is('216.244.171.14*')) {
            \URL::forceScheme('https');
            $this->app['url']->forceScheme('https'); // Esto fuerza también asset()
        }

        // Forzar que asset() genere URLs relativas en entorno local
        if (
            request()->getHost() === '10.1.50.2' ||
            request()->getHost() === '216.244.171.14' ||
            request()->getHost() === 'localhost' ||
            strpos(request()->getHost(), '10.1.50.2') !== false ||
            strpos(request()->getHost(), '216.244.171.14') !== false
        ) {

            // En local: reemplazar la raíz de las URLs por vacío para que sean relativas
            \URL::forceRootUrl('');

            // También forzar el esquema HTTP
            if (!request()->secure()) {
                \URL::forceScheme('http');
            }
        } else {
            // En producción: forzar HTTPS
            \URL::forceScheme('https');
        }


        Schema::defaultStringLength(191);
        View::share('carpeta', '/quipu');
        View::share('version', '22.10.197');
        View::share('vapp', '2025.09.03.21');
        Blade::componentNamespace('App\\View\\Components\\Form', 'form');
    }
}
