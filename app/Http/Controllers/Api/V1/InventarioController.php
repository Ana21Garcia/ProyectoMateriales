<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstadoInventario;
use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrosListadoRequest;
use App\Http\Resources\InventarioResource;
use App\Repositories\InventarioRepository;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Inventario de solo consulta: se actualiza solo cuando cambia un mueble o un resguardo.
 */
class InventarioController extends Controller
{
    public function __construct(private InventarioRepository $inventario) {}

    public function index(FiltrosListadoRequest $request): AnonymousResourceCollection
    {
        return InventarioResource::collection($this->inventario->paginar(EstadoInventario::tryFrom($request->estado()), $request->buscar()));
    }
}
