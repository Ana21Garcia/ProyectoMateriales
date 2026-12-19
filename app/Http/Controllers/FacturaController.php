<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuscarFacturasRequest;
use App\Repositories\MuebleRepository;
use Illuminate\View\View;

/**
 * Buscador de las facturas escaneadas de todos los muebles.
 */
class FacturaController extends Controller
{
    public function index(BuscarFacturasRequest $request, MuebleRepository $muebles): View
    {
        return view('muebles.facturas', [
            'facturas' => $muebles->buscarFacturas($request->buscar(), $request->tipo()),
            'buscar' => $request->buscar(),
            'tipoActual' => $request->tipo(),
            'tipos' => BuscarFacturasRequest::TIPOS,
        ]);
    }
}
