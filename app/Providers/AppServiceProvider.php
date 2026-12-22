<?php

namespace App\Providers;

use App\Models\Usuario;
use App\Repositories\MuebleRepository;
use App\Repositories\PerfilRepository;
use App\Repositories\PersonaRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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

        // Menú de categorías de los formularios de muebles e ingresos.
        View::composer(['muebles._form', 'ingresos._form'], function ($view) {
            $view->with('categorias', app(MuebleRepository::class)->categorias());
        });

        // Aviso en el menú para los administradores: cuentas nuevas que esperan su aprobación.
        View::composer('layouts.app', function ($view) {
            $view->with('cuentasPorAprobar', Gate::allows('administrar-roles') ? app(PersonaRepository::class)->totalPorAprobar() : 0);
        });

        // Solo el administrador valida (movimientos, bajas e ingresos) y cambia los roles de las personas;
        // el resguardante registra y su trabajo queda pendiente hasta que un administrador lo revisa.
        Gate::define('validar', fn (Usuario $usuario) => $usuario->rol()->puedeValidar());
        Gate::define('administrar-roles', fn (Usuario $usuario) => $usuario->esAdministrador());

        // Paginación en español con la paleta institucional para todos los listados.
        Paginator::defaultView('partials.paginacion');

        // Límite de páginas por minuto para cada usuario: frena programas que
        // intenten descargar toda la información de golpe.
        RateLimiter::for('consultas', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        // API local: las lecturas tienen el mismo límite que las páginas (120 por minuto) y las
        // escrituras uno menor (30), para frenar programas que intenten llenar la base de datos.
        RateLimiter::for('api', function (Request $request) {
            $clave = $request->user()?->getAuthIdentifier() ?: $request->ip();

            return $request->isMethodSafe()
                ? Limit::perMinute(120)->by("api-lectura:{$clave}")
                : Limit::perMinute(30)->by("api-escritura:{$clave}");
        });
    }
}
