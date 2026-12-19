<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BuscarFacturasRequest;
use App\Http\Resources\FacturaResource;
use App\Repositories\MuebleRepository;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Búsqueda de facturas escaneadas por nombre del archivo, mueble o número de factura.
 */
class FacturaController extends Controller
{
    public function index(BuscarFacturasRequest $request, MuebleRepository $muebles): AnonymousResourceCollection
    {
        return FacturaResource::collection($muebles->buscarFacturas($request->buscar(), $request->tipo()));
    }
}
