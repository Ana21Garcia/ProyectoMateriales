<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstadoIngreso;
use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarEstadoIngresoRequest;
use App\Http\Requests\FiltrosListadoRequest;
use App\Http\Requests\IngresoRequest;
use App\Http\Resources\IngresoResource;
use App\Repositories\IngresoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class IngresoController extends Controller
{
    public function __construct(private IngresoRepository $ingresos) {}

    public function index(FiltrosListadoRequest $request): AnonymousResourceCollection
    {
        return IngresoResource::collection($this->ingresos->paginar(EstadoIngreso::tryFrom($request->estado()), $request->buscar()));
    }

    /**
     * Con archivos de la factura, se envía como multipart/form-data.
     */
    public function store(IngresoRequest $request): JsonResponse
    {
        $ingreso = $this->ingresos->registrar($request->validated(), $request->file('facturas', []));

        return (new IngresoResource($this->ingresos->findOrFail($ingreso->Id_Ingreso)))
            ->additional(['message' => "Ingreso de «{$request->validated('nombre_mueble')}» registrado. Queda pendiente de aprobación."])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $ingreso): IngresoResource
    {
        return new IngresoResource($this->ingresos->findOrFail($ingreso));
    }

    public function cambiarEstado(CambiarEstadoIngresoRequest $request, int $ingreso): IngresoResource
    {
        $registro = $this->ingresos->findOrFail($ingreso);

        abort_if($registro->Estatus?->esFinal(), 409, 'Este ingreso ya fue revisado y no se puede cambiar.');

        $estado = $request->estado();
        $this->ingresos->cambiarEstado($registro, $estado);

        return (new IngresoResource($this->ingresos->findOrFail($ingreso)))
            ->additional(['message' => "Ingreso marcado como «{$estado->label()}»."]);
    }
}
