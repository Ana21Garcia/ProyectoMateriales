<?php

namespace App\Providers;

use App\Repositories\PerfilRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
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
        // Usuario actual disponible en la plantilla y en la página de ajustes.
        View::composer(['layouts.app', 'ajustes.index', 'ajustes.editar'], function ($view) {
            $view->with('perfilActual', app(PerfilRepository::class)->actual());
        });

        // Paginación en español con la paleta institucional para todos los listados.
        Paginator::defaultView('partials.paginacion');

        // Límite de páginas por minuto para cada usuario: frena programas que
        // intenten descargar toda la información de golpe.
        RateLimiter::for('consultas', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
    }
}
