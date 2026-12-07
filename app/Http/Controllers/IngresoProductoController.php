<?php

namespace App\Http\Controllers;

use App\Enums\EstadoIngreso;
use App\Http\Requests\IngresoRequest;
use App\Models\Ingreso;
use App\Models\Mueble;
use App\Repositories\CatalogoRepository;
use App\Repositories\MuebleRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IngresoProductoController extends Controller
{
    public function __construct(private CatalogoRepository $catalogo) {}

    public function index(Request $request): View
    {
        $estado = EstadoIngreso::tryFrom((string) $request->query('estado'));
        $buscar = trim((string) $request->query('buscar'));

        $ingresos = Ingreso::query()
            ->with(['usuario', 'mueble'])
            ->when($estado, fn ($consulta) => $consulta->where('Estatus', $estado))
            ->when($buscar !== '', fn ($consulta) => $consulta->where(function ($filtro) use ($buscar) {
                $filtro->where('Procedencia_Ingreso', 'like', "%{$buscar}%")
                    ->orWhere('Factura_Ingreso', 'like', "%{$buscar}%")
                    ->orWhereHas('mueble', fn ($mueble) => $mueble
                        ->where('Nombre_Mueble', 'like', "%{$buscar}%")
                        ->orWhere('Codigo_Mueble', 'like', "%{$buscar}%"));
            }))
            ->latest('Fecha_Ingreso')
            ->latest('Id_Ingreso')
            ->paginate(config('app.por_pagina'))
            ->withQueryString();

        return view('ingresos.index', [
            'ingresos' => $ingresos,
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
    public function store(IngresoRequest $request, MuebleRepository $muebles): RedirectResponse
    {
        $datos = $request->validated();

        $ingreso = DB::transaction(function () use ($datos) {
            $mueble = Mueble::query()->create([
                'Nombre_Mueble' => $datos['nombre_mueble'],
                'Codigo_Mueble' => $datos['codigo_mueble'],
                'Categoria' => $datos['categoria'],
                'Marca_Mueble' => $datos['marca_mueble'] ?? null,
                'Descripcion_Mueble' => $datos['descripcion_mueble'] ?? null,
                'FechReg_Mueble' => $datos['fecha_ingreso'],
                'Estado_Mueble' => Mueble::ESTADO_EN_REVISION,
                'Id_Area' => $datos['id_area'],
                'Id_Usuario' => $datos['id_usuario'],
            ]);

            return Ingreso::query()->create([
                'Fecha_Ingreso' => $datos['fecha_ingreso'],
                'Precio' => $datos['precio'] ?? 0,
                'Cantidad_Ingreso' => 1,
                'Procedencia_Ingreso' => $datos['procedencia_ingreso'] ?? null,
                'Factura_Ingreso' => $datos['factura_ingreso'] ?? null,
                'Estatus' => EstadoIngreso::Pendiente,
                'Id_Usuario' => $datos['id_usuario'],
                'Id_Mueble' => $mueble->Id_Mueble,
            ]);
        });

        $muebles->agregarFacturas($ingreso->mueble, $request->file('facturas', []));

        return redirect()
            ->route('ingresos.show', $ingreso->Id_Ingreso)
            ->with('status', "Ingreso de «{$datos['nombre_mueble']}» registrado. Queda pendiente de aprobación.");
    }

    public function show(int $ingreso): View
    {
        return view('ingresos.show', [
            'ingreso' => Ingreso::query()
                ->with(['usuario', 'mueble.area', 'mueble.facturas' => fn ($facturas) => $facturas->orderBy('Id_Factura')])
                ->findOrFail($ingreso),
        ]);
    }

    /**
     * Aprueba o rechaza un ingreso pendiente. Al aprobarlo, el mueble queda en buen estado
     * y entra solo al inventario (MuebleObserver).
     */
    public function cambiarEstado(Request $request, int $ingreso): RedirectResponse
    {
        $registro = Ingreso::query()->with('mueble')->findOrFail($ingreso);

        $datos = $request->validate([
            'estado' => ['required', Rule::in([EstadoIngreso::Aprobado->value, EstadoIngreso::Rechazado->value])],
        ], [
            'estado.required' => 'Indica si el ingreso se aprueba o se rechaza.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ]);

        if ($registro->Estatus?->esFinal()) {
            return back()->with('error', 'Este ingreso ya fue revisado y no se puede cambiar.');
        }

        $estado = EstadoIngreso::from($datos['estado']);

        DB::transaction(function () use ($registro, $estado) {
            $registro->update(['Estatus' => $estado, 'FechaVal_Ingreso' => now()]);

            $registro->mueble?->update([
                'Estado_Mueble' => $estado === EstadoIngreso::Aprobado ? Mueble::ESTADO_BUENO : Mueble::ESTADO_BAJA,
            ]);
        });

        return back()->with('status', "Ingreso marcado como «{$estado->label()}».");
    }
}
