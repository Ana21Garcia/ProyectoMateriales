<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerarReporteRequest;
use App\Http\Resources\ReporteGuardadoResource;
use App\Repositories\ReporteRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Generador de reportes. Las descargas en PDF o Excel siguen en las rutas web
 * (la respuesta es un archivo); aquí se arma la vista previa y se administran los guardados.
 */
class ReporteController extends Controller
{
    public function __construct(private ReporteRepository $reportes) {}

    public function vistaPrevia(GenerarReporteRequest $request): JsonResponse
    {
        $reporte = $this->reportes->armar($request->parametros());

        return response()->json(['data' => [
            ...$reporte,
            'modulo' => $reporte['modulo']->value,
        ]]);
    }

    /**
     * Solo los reportes que guardó la persona con la sesión iniciada.
     */
    public function guardados(): AnonymousResourceCollection
    {
        return ReporteGuardadoResource::collection($this->reportes->guardados());
    }

    public function guardar(GenerarReporteRequest $request): JsonResponse
    {
        $guardado = $this->reportes->guardar($request->parametros());

        return (new ReporteGuardadoResource($guardado))
            ->additional(['message' => "Reporte «{$guardado->Nombre_Reporte}» guardado con el folio {$guardado->Folio_Reporte}."])
            ->response()
            ->setStatusCode(201);
    }

    public function eliminar(int $reporte): JsonResponse
    {
        $nombre = $this->reportes->guardadoOrFail($reporte)->Nombre_Reporte;
        $this->reportes->eliminarGuardado($reporte);

        return response()->json(['message' => "Reporte «{$nombre}» eliminado."]);
    }
}
