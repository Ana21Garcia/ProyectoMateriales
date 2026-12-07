<?php

use App\Http\Controllers\AjustesController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\GeneradorReporteController;
use App\Http\Controllers\IngresoProductoController;
use App\Http\Controllers\InventarioMuebleController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\RecuperarContrasenaController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ResguardoController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('iniciar-sesion', [SesionController::class, 'create'])->name('login');
    Route::post('iniciar-sesion', [SesionController::class, 'store'])->name('login.store');

    Route::controller(RecuperarContrasenaController::class)->group(function () {
        Route::get('olvide-contrasena', 'solicitar')->name('password.request');
        Route::post('olvide-contrasena', 'enviarCodigo')->middleware('throttle:6,1')->name('password.email');
        Route::get('restablecer-contrasena', 'mostrarRestablecer')->name('password.reset');
        Route::post('restablecer-contrasena', 'restablecer')->middleware('throttle:10,1')->name('password.update');
    });
});

Route::get('sesion-cerrada', [AjustesController::class, 'sesionCerrada'])->name('sesion.cerrada');

Route::middleware(['auth', 'throttle:consultas'])->group(function () {
    Route::redirect('/', '/movimientos');

    Route::controller(GeneradorReporteController::class)->prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('vista-previa', 'vistaPrevia')->name('vista-previa');
        Route::post('descargar', 'descargar')->name('descargar');
        Route::post('guardados', 'guardar')->name('guardar');
        Route::get('guardados/{reporte}/{formato}', 'descargarGuardado')
            ->whereNumber('reporte')->whereIn('formato', ['pdf', 'xlsx'])->name('guardado.descargar');
        Route::delete('guardados/{reporte}', 'eliminar')->whereNumber('reporte')->name('guardado.eliminar');
    });

    Route::controller(ReporteController::class)->group(function () {
        Route::get('movimientos/reporte', 'movimientos')->name('movimientos.reporte.general');
        Route::get('movimientos/{movimiento}/reporte', 'movimiento')->whereNumber('movimiento')->name('movimientos.reporte');
        Route::get('resguardos/reporte', 'resguardos')->name('resguardos.reporte.general');
        Route::get('resguardos/{resguardo}/reporte', 'resguardo')->whereNumber('resguardo')->name('resguardos.reporte');
    });

    Route::patch('movimientos/{movimiento}/estado', [MovimientoController::class, 'cambiarEstado'])
        ->whereNumber('movimiento')
        ->name('movimientos.estado');

    Route::resource('movimientos', MovimientoController::class)
        ->whereNumber('movimiento');

    Route::resource('resguardos', ResguardoController::class)
        ->whereNumber('resguardo');

    Route::get('resguardos/{resguardo}/foto', [ResguardoController::class, 'foto'])
        ->whereNumber('resguardo')
        ->name('resguardos.foto');

    Route::resource('areas', AreaController::class)
        ->except('show')
        ->whereNumber('area');

    Route::patch('ingresos/{ingreso}/estado', [IngresoProductoController::class, 'cambiarEstado'])
        ->whereNumber('ingreso')
        ->name('ingresos.estado');

    Route::resource('ingresos', IngresoProductoController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->whereNumber('ingreso');

    Route::resource('personas', PersonaController::class)
        ->only(['index', 'create', 'store']);

    Route::controller(InventarioMuebleController::class)->prefix('inventario')->name('inventario.')->group(function () {
        Route::get('muebles', 'index')->name('muebles');
        Route::get('personas', 'personas')->name('personas');
    });

    Route::controller(AjustesController::class)->group(function () {
        Route::get('ajustes', 'index')->name('ajustes.index');
        Route::get('ajustes/foto', 'verFoto')->name('ajustes.foto.ver');
        Route::post('ajustes/foto', 'actualizarFoto')->name('ajustes.foto');
        Route::delete('ajustes/foto', 'eliminarFoto')->name('ajustes.foto.eliminar');
        Route::put('ajustes/contrasena', 'actualizarContrasena')->name('ajustes.contrasena');
        Route::post('cerrar-sesion', 'cerrarSesion')->name('cerrar-sesion');
    });
});
