<?php

use App\Http\Controllers\AjustesController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\AyudaController;
use App\Http\Controllers\EtiquetaQrController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\GeneradorReporteController;
use App\Http\Controllers\IngresoProductoController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\MuebleController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\RecuperarContrasenaController;
use App\Http\Controllers\RegistroCuentaController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ResguardoController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

// Documentos públicos: se pueden leer con o sin sesión iniciada.
Route::controller(LegalController::class)->group(function () {
    Route::get('aviso-de-privacidad', 'privacidad')->name('legal.privacidad');
    Route::get('terminos-y-condiciones', 'terminos')->name('legal.terminos');
});

Route::middleware('guest')->group(function () {
    Route::get('iniciar-sesion', [SesionController::class, 'create'])->name('login');
    Route::post('iniciar-sesion', [SesionController::class, 'store'])->name('login.store');

    Route::controller(RecuperarContrasenaController::class)->group(function () {
        Route::get('olvide-contrasena', 'solicitar')->name('password.request');
        Route::post('olvide-contrasena', 'enviarCodigo')->middleware('throttle:6,1')->name('password.email');
        Route::get('restablecer-contrasena', 'mostrarRestablecer')->name('password.reset');
        Route::post('restablecer-contrasena', 'restablecer')->middleware('throttle:10,1')->name('password.update');
    });

    // «Crear cuenta»: correo institucional → código por correo → aprobación del administrador.
    Route::controller(RegistroCuentaController::class)->prefix('crear-cuenta')->name('registro.')->group(function () {
        Route::get('/', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:6,1')->name('store');
        Route::get('verificar', 'mostrarVerificacion')->name('verificar');
        Route::post('verificar', 'verificar')->middleware('throttle:10,1')->name('verificar.store');
        Route::post('reenviar', 'reenviar')->middleware('throttle:6,1')->name('reenviar');
    });
});

Route::middleware(['auth', 'throttle:consultas'])->group(function () {
    Route::redirect('/', '/inicio');
    Route::get('inicio', [InicioController::class, 'index'])->name('inicio');

    Route::controller(GeneradorReporteController::class)->prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('vista-previa', 'vistaPrevia')->name('vista-previa');
        Route::post('descargar', 'descargar')->name('descargar');
        Route::post('guardados', 'guardar')->name('guardar');
        Route::get('guardados/{reporte}/{formato}', 'descargarGuardado')
            ->whereNumber('reporte')->whereIn('formato', GeneradorReporteController::FORMATOS)->name('guardado.descargar');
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

    // Solo administradores: rol, aprobación de cuentas nuevas, baja y reactivación.
    Route::controller(PersonaController::class)->prefix('personas/{persona}')->name('personas.')
        ->whereNumber('persona')
        ->group(function () {
            Route::patch('rol', 'actualizarRol')->name('rol');
            Route::patch('aprobar', 'aprobar')->name('aprobar');
            Route::delete('rechazar', 'rechazar')->name('rechazar');
            Route::patch('baja', 'darDeBaja')->name('baja');
            Route::patch('reactivar', 'reactivar')->name('reactivar');
        });

    // Etiquetas QR para pegar en los muebles y buscador de facturas escaneadas.
    Route::get('muebles/etiquetas', [EtiquetaQrController::class, 'index'])->name('muebles.etiquetas');
    Route::get('muebles/etiquetas/pdf', [EtiquetaQrController::class, 'pdf'])->name('muebles.etiquetas.pdf');
    Route::get('muebles/{mueble}/qr', [EtiquetaQrController::class, 'show'])->whereNumber('mueble')->name('muebles.qr');
    Route::get('muebles/facturas', [FacturaController::class, 'index'])->name('muebles.facturas.index');

    Route::resource('muebles', MuebleController::class)
        ->whereNumber('mueble');

    Route::controller(MuebleController::class)->prefix('muebles/{mueble}/facturas/{factura}')->name('muebles.facturas.')
        ->whereNumber(['mueble', 'factura'])
        ->group(function () {
            Route::get('/', 'verFactura')->name('ver');
            Route::delete('/', 'eliminarFactura')->name('eliminar');
        });

    // El inventario es de solo consulta: cambia cuando se modifica un mueble o un resguardo.
    Route::get('inventario', [InventarioController::class, 'index'])->name('inventario.index');

    Route::post('ayuda/preguntar', [AyudaController::class, 'preguntar'])
        ->middleware('throttle:30,1')
        ->name('ayuda.preguntar');

    Route::controller(AjustesController::class)->group(function () {
        Route::get('ajustes', 'index')->name('ajustes.index');
        Route::get('ajustes/perfil/editar', 'editar')->name('ajustes.editar');
        Route::put('ajustes/perfil', 'actualizarPerfil')->name('ajustes.perfil');
        Route::get('ajustes/foto', 'verFoto')->name('ajustes.foto.ver');
        Route::post('ajustes/foto', 'actualizarFoto')->name('ajustes.foto');
        Route::delete('ajustes/foto', 'eliminarFoto')->name('ajustes.foto.eliminar');
        Route::put('ajustes/contrasena', 'actualizarContrasena')->name('ajustes.contrasena');
        Route::put('ajustes/tamano-letra', 'actualizarTamanoLetra')->name('ajustes.tamano-letra');
        Route::post('cerrar-sesion', 'cerrarSesion')->name('cerrar-sesion');
    });
});
