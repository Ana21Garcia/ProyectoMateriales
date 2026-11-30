<?php

use App\Http\Controllers\AjustesController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\RecuperarContrasenaController;
use App\Http\Controllers\ResguardoController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('iniciar-sesion', [SesionController::class, 'create'])->name('login');
    Route::post('iniciar-sesion', [SesionController::class, 'store'])->name('login.store');

    Route::controller(RecuperarContrasenaController::class)->group(function () {
        Route::get('olvide-contrasena', 'solicitar')->name('password.request');
        Route::post('olvide-contrasena', 'enviarEnlace')->middleware('throttle:6,1')->name('password.email');
        Route::get('restablecer-contrasena/{token}', 'mostrarRestablecer')->name('password.reset');
        Route::post('restablecer-contrasena', 'restablecer')->name('password.update');
    });
});

Route::get('sesion-cerrada', [AjustesController::class, 'sesionCerrada'])->name('sesion.cerrada');

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/movimientos');

    Route::patch('movimientos/{movimiento}/estado', [MovimientoController::class, 'cambiarEstado'])
        ->whereNumber('movimiento')
        ->name('movimientos.estado');

    Route::resource('movimientos', MovimientoController::class)
        ->whereNumber('movimiento');

    Route::resource('resguardos', ResguardoController::class)
        ->whereNumber('resguardo');

    Route::controller(AjustesController::class)->group(function () {
        Route::get('ajustes', 'index')->name('ajustes.index');
        Route::post('ajustes/foto', 'actualizarFoto')->name('ajustes.foto');
        Route::delete('ajustes/foto', 'eliminarFoto')->name('ajustes.foto.eliminar');
        Route::put('ajustes/contrasena', 'actualizarContrasena')->name('ajustes.contrasena');
        Route::post('cerrar-sesion', 'cerrarSesion')->name('cerrar-sesion');
    });
});
