<?php

use App\Http\Controllers\Api\V1\AreaController;
use App\Http\Controllers\Api\V1\CatalogoController;
use App\Http\Controllers\Api\V1\FacturaController;
use App\Http\Controllers\Api\V1\IngresoController;
use App\Http\Controllers\Api\V1\InventarioController;
use App\Http\Controllers\Api\V1\MovimientoController;
use App\Http\Controllers\Api\V1\MuebleController;
use App\Http\Controllers\Api\V1\PerfilController;
use App\Http\Controllers\Api\V1\PersonaController;
use App\Http\Controllers\Api\V1\ReporteController;
use App\Http\Controllers\Api\V1\ResguardoController;
use App\Http\Controllers\Api\V1\SesionController;
use App\Http\Controllers\AyudaController;
use App\Http\Controllers\GeneradorReporteController;
use Illuminate\Support\Facades\Route;

/*
| API local (prefijo /api/v1, nombres api.v1.*), registrada en bootstrap/app.php.
| Usa la misma sesión que las vistas: cada petición que modifica datos debe enviar
| la cabecera X-CSRF-TOKEN con el valor de <meta name="csrf-token">.
*/

Route::post('sesion', [SesionController::class, 'store'])->middleware('throttle:10,1')->name('sesion.store');

Route::middleware('auth')->group(function () {
    Route::delete('sesion', [SesionController::class, 'destroy'])->name('sesion.destroy');

    Route::controller(PerfilController::class)->prefix('perfil')->name('perfil.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::put('contrasena', 'actualizarContrasena')->name('contrasena');
        Route::put('tamano-letra', 'actualizarTamanoLetra')->name('tamano-letra');
        Route::post('foto', 'actualizarFoto')->name('foto');
        Route::delete('foto', 'eliminarFoto')->name('foto.eliminar');
    });

    Route::controller(CatalogoController::class)->prefix('catalogos')->name('catalogos.')->group(function () {
        Route::get('areas', 'areas')->name('areas');
        Route::get('edificios', 'edificios')->name('edificios');
        Route::get('personas', 'personas')->name('personas');
        Route::get('muebles', 'muebles')->name('muebles');
        Route::get('opciones', 'opciones')->name('opciones');
    });

    Route::patch('movimientos/{movimiento}/estado', [MovimientoController::class, 'cambiarEstado'])
        ->whereNumber('movimiento')
        ->name('movimientos.estado');

    Route::apiResource('movimientos', MovimientoController::class)->whereNumber('movimiento');

    Route::apiResource('resguardos', ResguardoController::class)->whereNumber('resguardo');

    Route::apiResource('areas', AreaController::class)->whereNumber('area');

    Route::apiResource('muebles', MuebleController::class)->whereNumber('mueble');

    Route::delete('muebles/{mueble}/facturas/{factura}', [MuebleController::class, 'eliminarFactura'])
        ->whereNumber(['mueble', 'factura'])
        ->name('muebles.facturas.eliminar');

    Route::patch('ingresos/{ingreso}/estado', [IngresoController::class, 'cambiarEstado'])
        ->whereNumber('ingreso')
        ->name('ingresos.estado');

    Route::apiResource('ingresos', IngresoController::class)
        ->only(['index', 'store', 'show'])
        ->whereNumber('ingreso');

    Route::apiResource('personas', PersonaController::class)->only(['index', 'store']);
    Route::get('personas/por-aprobar', [PersonaController::class, 'porAprobar'])->name('personas.por-aprobar');
    Route::controller(PersonaController::class)->prefix('personas/{persona}')->name('personas.')
        ->whereNumber('persona')
        ->group(function () {
            Route::patch('rol', 'actualizarRol')->name('rol');
            Route::patch('aprobar', 'aprobar')->name('aprobar');
            Route::delete('rechazar', 'rechazar')->name('rechazar');
            Route::patch('baja', 'darDeBaja')->name('baja');
            Route::patch('reactivar', 'reactivar')->name('reactivar');
        });

    Route::get('inventario', [InventarioController::class, 'index'])->name('inventario.index');

    Route::get('facturas', [FacturaController::class, 'index'])->name('facturas.index');

    Route::controller(ReporteController::class)->prefix('reportes')->name('reportes.')->group(function () {
        Route::post('vista-previa', 'vistaPrevia')->name('vista-previa');
        Route::get('guardados', 'guardados')->name('guardados');
        Route::post('guardados', 'guardar')->name('guardar');
        Route::delete('guardados/{reporte}', 'eliminar')->whereNumber('reporte')->name('eliminar');
    });

    // Descargas en PDF o Excel: las mismas que ofrecen las vistas.
    Route::controller(GeneradorReporteController::class)->prefix('reportes')->name('reportes.')->group(function () {
        Route::post('descargar', 'descargar')->name('descargar');
        Route::get('guardados/{reporte}/{formato}', 'descargarGuardado')
            ->whereNumber('reporte')->whereIn('formato', GeneradorReporteController::FORMATOS)->name('guardado.descargar');
    });

    Route::post('ayuda/preguntar', [AyudaController::class, 'preguntar'])
        ->middleware('throttle:30,1')
        ->name('ayuda.preguntar');
});
