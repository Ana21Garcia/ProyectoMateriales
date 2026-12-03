<?php

use App\Http\Controllers\AjustesController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\ResguardoController;
use App\Http\Controllers\IngresoProductoController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\InventarioMuebleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/movimientos');

// 1. Movimientos
Route::patch('movimientos/{movimiento}/estado', [MovimientoController::class, 'cambiarEstado'])->name('movimientos.estado');
Route::resource('movimientos', MovimientoController::class);

// 2. Resguardos
Route::resource('resguardos', ResguardoController::class);

// 3. Ingresos de Productos
Route::patch('ingresos/{ingreso}/estado', [IngresoProductoController::class, 'cambiarEstado'])->name('ingresos.estado');
Route::resource('ingresos', IngresoProductoController::class);

// 4. Personas (Usuarios)
// ELIMINADA LA LÍNEA DEL PATCH DE PERSONAS PORQUE CAUSABA CONFLICTO
Route::resource('personas', PersonaController::class);

// 5. Inventario (Rutas explícitas para evitar errores)
Route::get('inventario/muebles', [InventarioMuebleController::class, 'index'])->name('inventario.muebles');
Route::get('inventario/personas', [InventarioMuebleController::class, 'personas'])->name('inventario.personas');

// 6. Ajustes
Route::controller(AjustesController::class)->group(function () {
    Route::get('ajustes', 'index')->name('ajustes.index');
    Route::post('ajustes/foto', 'actualizarFoto')->name('ajustes.foto');
    Route::delete('ajustes/foto', 'eliminarFoto')->name('ajustes.foto.eliminar');
    Route::put('ajustes/contrasena', 'actualizarContrasena')->name('ajustes.contrasena');
    Route::post('cerrar-sesion', 'cerrarSesion')->name('cerrar-sesion');
    Route::get('sesion-cerrada', 'sesionCerrada')->name('sesion.cerrada');
});