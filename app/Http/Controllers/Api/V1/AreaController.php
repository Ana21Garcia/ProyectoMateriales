<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Estatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AreaRequest;
use App\Http\Requests\FiltrosListadoRequest;
use App\Http\Resources\AreaResource;
use App\Repositories\AreaRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AreaController extends Controller
{
    public function __construct(private AreaRepository $areas) {}

    public function index(FiltrosListadoRequest $request): AnonymousResourceCollection
    {
        return AreaResource::collection($this->areas->all(Estatus::tryFrom($request->estado()), $request->buscar()));
    }

    public function store(AreaRequest $request): JsonResponse
    {
        $area = $this->areas->create($request->validated());

        return (new AreaResource($area))
            ->additional(['message' => "Área «{$area->nombre_area}» agregada. Ya puedes usarla en los movimientos."])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $area): AreaResource
    {
        return new AreaResource($this->areas->findOrFail($area));
    }

    public function update(AreaRequest $request, int $area): AreaResource
    {
        $this->areas->findOrFail($area);
        $actualizada = $this->areas->update($area, $request->validated());

        return (new AreaResource($actualizada))
            ->additional(['message' => "Área «{$actualizada->nombre_area}» actualizada."]);
    }

    public function destroy(int $area): JsonResponse
    {
        $registro = $this->areas->findOrFail($area);

        abort_if(
            $this->areas->estaEnUso($area),
            409,
            "El área «{$registro->nombre_area}» tiene muebles, resguardos o movimientos registrados. Márcala como Inactiva en lugar de eliminarla.",
        );

        $this->areas->delete($area);

        return response()->json(['message' => "Área «{$registro->nombre_area}» eliminada."]);
    }
}
