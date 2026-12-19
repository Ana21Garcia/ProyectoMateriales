<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstadoMueble;
use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrosListadoRequest;
use App\Http\Requests\MuebleRequest;
use App\Http\Resources\MuebleResource;
use App\Repositories\MuebleRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MuebleController extends Controller
{
    public function __construct(private MuebleRepository $muebles) {}

    public function index(FiltrosListadoRequest $request): AnonymousResourceCollection
    {
        return MuebleResource::collection($this->muebles->paginar(EstadoMueble::tryFrom($request->estado()), $request->buscar()));
    }

    /**
     * Con facturas, se envía como multipart/form-data.
     */
    public function store(MuebleRequest $request): JsonResponse
    {
        $mueble = $this->muebles->create($request->validated(), $request->file('facturas', []));

        return (new MuebleResource($this->muebles->findOrFail($mueble->Id_Mueble)))
            ->additional(['message' => "Mueble «{$mueble->Nombre_Mueble}» registrado. Ya aparece en el inventario."])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $mueble): MuebleResource
    {
        $registro = $this->muebles->findOrFail($mueble);

        return (new MuebleResource($registro))
            ->additional(['puede_eliminarse' => ! $this->muebles->tieneHistorial($registro)]);
    }

    /**
     * Para subir facturas se envía como multipart/form-data por POST con _method=PUT.
     */
    public function update(MuebleRequest $request, int $mueble): MuebleResource
    {
        $registro = $this->muebles->update($mueble, $request->validated(), $request->file('facturas', []));

        return (new MuebleResource($this->muebles->findOrFail($registro->Id_Mueble)))
            ->additional(['message' => "Mueble «{$registro->Nombre_Mueble}» actualizado. El inventario ya refleja los cambios."]);
    }

    public function destroy(int $mueble): JsonResponse
    {
        $registro = $this->muebles->findOrFail($mueble);

        abort_if(
            $this->muebles->tieneHistorial($registro),
            409,
            "«{$registro->Nombre_Mueble}» tiene resguardos, movimientos o ingresos registrados. Para retirarlo, registra un movimiento de baja.",
        );

        $this->muebles->delete($registro);

        return response()->json(['message' => "Mueble «{$registro->Nombre_Mueble}» eliminado junto con sus facturas."]);
    }

    public function eliminarFactura(int $mueble, int $factura): JsonResponse
    {
        $registro = $this->muebles->facturaOrFail($mueble, $factura);
        $this->muebles->eliminarFactura($registro);

        return response()->json(['message' => "Factura «{$registro->Nombre_Original}» eliminada."]);
    }
}
