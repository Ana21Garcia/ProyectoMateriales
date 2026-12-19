<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstadoResguardo;
use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrosListadoRequest;
use App\Http\Requests\ResguardoRequest;
use App\Http\Resources\ResguardoResource;
use App\Repositories\ResguardoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Cada persona solo ve y modifica los resguardos que ella registró.
 */
class ResguardoController extends Controller
{
    public function __construct(private ResguardoRepository $resguardos) {}

    public function index(FiltrosListadoRequest $request): AnonymousResourceCollection
    {
        return ResguardoResource::collection($this->resguardos->all(
            EstadoResguardo::tryFrom($request->estado()),
            $request->buscar(),
            $request->validated('persona') ? (int) $request->validated('persona') : null,
        ));
    }

    /**
     * Con foto, se envía como multipart/form-data.
     */
    public function store(ResguardoRequest $request): JsonResponse
    {
        $resguardo = $this->resguardos->create($request->validated(), $request->file('foto_resguardo'));

        return (new ResguardoResource($resguardo))
            ->additional(['message' => "Resguardo {$resguardo->folio_resguardo} creado."])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $resguardo): ResguardoResource
    {
        return new ResguardoResource($this->resguardos->findOrFail($resguardo));
    }

    /**
     * Para cambiar la foto se envía como multipart/form-data por POST con _method=PUT.
     */
    public function update(ResguardoRequest $request, int $resguardo): ResguardoResource
    {
        $this->resguardos->findOrFail($resguardo);
        $this->resguardos->update($resguardo, $request->validated());

        if ($request->hasFile('foto_resguardo') || $request->boolean('quitar_foto')) {
            $this->resguardos->cambiarFoto($resguardo, $request->file('foto_resguardo'));
        }

        return (new ResguardoResource($this->resguardos->findOrFail($resguardo)))
            ->additional(['message' => 'Resguardo actualizado.']);
    }

    public function destroy(int $resguardo): JsonResponse
    {
        $folio = $this->resguardos->findOrFail($resguardo)->folio_resguardo;
        $this->resguardos->delete($resguardo);

        return response()->json(['message' => "Resguardo {$folio} eliminado."]);
    }
}
