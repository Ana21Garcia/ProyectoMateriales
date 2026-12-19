<?php

namespace App\Http\Controllers;

use App\Enums\EstadoIngreso;
use App\Http\Requests\CambiarEstadoIngresoRequest;
use App\Http\Requests\IngresoRequest;
use App\Repositories\CatalogoRepository;
use App\Repositories\IngresoRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IngresoProductoController extends Controller
{
    public function __construct(
        private IngresoRepository $ingresos,
        private CatalogoRepository $catalogo,
    ) {}

    public function index(Request $request): View
    {
        $estado = EstadoIngreso::tryFrom((string) $request->query('estado'));

        return view('ingresos.index', [
            'ingresos' => $this->ingresos->paginar($estado, (string) $request->query('buscar')),
            'estadoActual' => $estado,
        ]);
    }

    public function create(): View
    {
        return view('ingresos.create', [
            'areas' => $this->catalogo->areas(),
            'usuarios' => $this->catalogo->usuarios(),
        ]);
    }

    /**
     * Registra el mueble (en revisión), su ingreso pendiente de aprobación y los
     * archivos de la factura, que se guardan como facturas de compra del mueble.
     */
    public function store(IngresoRequest $request): RedirectResponse
    {
        $ingreso = $this->ingresos->registrar($request->validated(), $request->file('facturas', []));

        return redirect()
            ->route('ingresos.show', $ingreso->Id_Ingreso)
            ->with('status', "Ingreso de «{$request->validated('nombre_mueble')}» registrado. Queda pendiente de aprobación.");
    }

    public function show(int $ingreso): View
    {
        return view('ingresos.show', [
            'ingreso' => $this->ingresos->findOrFail($ingreso),
        ]);
    }

    /**
     * Aprueba o rechaza un ingreso pendiente. Al aprobarlo, el mueble queda en buen estado
     * y entra solo al inventario (MuebleObserver).
     */
    public function cambiarEstado(CambiarEstadoIngresoRequest $request, int $ingreso): RedirectResponse
    {
        $registro = $this->ingresos->findOrFail($ingreso);

        if ($registro->Estatus?->esFinal()) {
            return back()->with('error', 'Este ingreso ya fue revisado y no se puede cambiar.');
        }

        $estado = $request->estado();
        $this->ingresos->cambiarEstado($registro, $estado);

        return back()->with('status', "Ingreso marcado como «{$estado->label()}».");
    }
}
