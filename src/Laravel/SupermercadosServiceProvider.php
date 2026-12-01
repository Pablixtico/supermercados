<?php

namespace Supermercados\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Supermercados\Supermercados;

/**
 * Integración con Laravel: se autodescubre al instalar el paquete.
 *
 * Deja `Supermercados` como singleton montado desde config/supermercados.php;
 * inyéctalo donde haga falta o resuélvelo con `app(Supermercados::class)`.
 */
class SupermercadosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/supermercados.php', 'supermercados');

        $this->app->singleton(
            Supermercados::class,
            fn (Application $app) => Supermercados::withDefaults($app['config']['supermercados'] ?? []),
        );
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/supermercados.php' => $this->app->configPath('supermercados.php'),
        ], 'supermercados-config');
    }
}
