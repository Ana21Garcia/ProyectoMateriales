<?php

namespace App\Http\Controllers;

use App\Enums\RolUsuario;
use App\Repositories\InicioRepository;
use App\Repositories\PersonaRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantalla de Inicio: resumen de actividades, accesos rápidos y, para administradores,
 * las cuentas por aprobar.
 */
class InicioController extends Controller
{
    public function __construct(
        private InicioRepository $inicio,
        private PersonaRepository $personas,
    ) {}

    public function index(Request $request): View
    {
        $usuario = $request->user();
        $esAdministrador = Gate::allows('administrar-roles');

        return view('inicio.index', [
            'usuario' => $usuario,
            'esAdministrador' => $esAdministrador,
            'totales' => $this->inicio->totales($usuario),
            'actividad' => $this->inicio->actividadReciente($usuario),
            'porAprobar' => $esAdministrador ? $this->personas->pendientesDeAprobacion() : collect(),
            'roles' => RolUsuario::cases(),
        ]);
    }
}
