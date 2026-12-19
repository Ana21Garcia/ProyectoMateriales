<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstadoMovimiento;
use App\Enums\TipoMovimiento;
use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarEstadoMovimientoRequest;
use App\Http\Requests\FiltrosListadoRequest;
use App\Http\Requests\MovimientoRequest;
use App\Http\Resources\MovimientoResource;
use App\Repositories\MovimientoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MovimientoController extends Controller
{
    public function __construct(private MovimientoRepository $movimientos) {}

    public function index(FiltrosListadoRequest $request): AnonymousResourceCollection
    {
        return MovimientoResource::collection($this->movimientos->all(
            EstadoMovimiento::tryFrom($request->estado()),
            $request->buscar(),
            TipoMovimiento::tryFrom($request->tipo()),
        ));
    }

    public function store(MovimientoRequest $request): JsonResponse
    {
        return (new MovimientoResource($this->movimientos->create($request->validated())))
            ->additional(['message' => 'Movimiento registrado. Queda en curso hasta que se valide.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $movimiento): MovimientoResource
    {
        return new MovimientoResource($this->movimientos->findOrFail($movimiento));
    }

    public function update(MovimientoRequest $request, int $movimiento): MovimientoResource
    {
        $this->asegurarQueEsteEnCurso($movimiento, 'Solo se pueden editar movimientos en curso.');

        return (new MovimientoResource($this->movimientos->update($movimiento, $request->validated())))
            ->additional(['message' => 'Movimiento actualizado.']);
    }

    /**
     * Valida un movimiento en curso: lo completa, lo rechaza o da de baja el mueble.
     */
    public function cambiarEstado(CambiarEstadoMovimientoRequest $request, int $movimiento): MovimientoResource
    {
        $this->asegurarQueEsteEnCurso($movimiento, 'Este movimiento ya fue cerrado.');

        $estado = $request->estado();

        return (new MovimientoResource($this->movimientos->cambiarEstado($movimiento, $estado, $request->validated('observaciones'))))
            ->additional(['message' => "Movimiento marcado como «{$estado->label()}»."]);
    }

    public function destroy(int $movimiento): JsonResponse
    {
        $this->asegurarQueEsteEnCurso($movimiento, 'Los movimientos cerrados se conservan como historial y no se pueden eliminar.');

        $this->movimientos->delete($movimiento);

        return response()->json(['message' => 'Movimiento eliminado.']);
    }

    /**
     * Los movimientos cerrados (completados, rechazados o de baja) son historial.
     */
    private function asegurarQueEsteEnCurso(int $movimiento, string $mensaje): void
    {
        abort_if($this->movimientos->findOrFail($movimiento)->estado_mov->esFinal(), 409, $mensaje);
    }
}
