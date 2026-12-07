<?php

namespace App\Http\Controllers;

use App\Enums\EstadoInventario;
use App\Repositories\InventarioRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Inventario de solo consulta: se actualiza solo cuando cambia un mueble o un resguardo.
 */
class InventarioController extends Controller
{
    public function __construct(private InventarioRepository $inventario) {}

    public function index(Request $request): View
    {
        $estado = EstadoInventario::tryFrom((string) $request->query('estado'));

        return view('inventario.index', [
            'registros' => $this->inventario->paginar($estado, $request->query('buscar')),
            'estadoActual' => $estado,
        ]);
    }
}
