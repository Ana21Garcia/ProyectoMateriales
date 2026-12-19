<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstadoIngreso;
use App\Enums\EstadoInventario;
use App\Enums\EstadoMovimiento;
use App\Enums\EstadoMueble;
use App\Enums\EstadoResguardo;
use App\Enums\Estatus;
use App\Enums\ModuloReporte;
use App\Enums\RolUsuario;
use App\Enums\TipoMovimiento;
use App\Http\Controllers\Controller;
use App\Http\Resources\AreaResource;
use App\Http\Resources\EdificioResource;
use App\Http\Resources\MuebleResumenResource;
use App\Http\Resources\PersonaResumenResource;
use App\Repositories\CatalogoRepository;
use BackedEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Listas para llenar los formularios: áreas activas, edificios, personas activas,
 * muebles y las opciones de cada estado o tipo.
 */
class CatalogoController extends Controller
{
    public function __construct(private CatalogoRepository $catalogo) {}

    public function areas(): AnonymousResourceCollection
    {
        return AreaResource::collection($this->catalogo->areas()->values());
    }

    public function edificios(): AnonymousResourceCollection
    {
        return EdificioResource::collection($this->catalogo->edificios()->values());
    }

    public function personas(): AnonymousResourceCollection
    {
        return PersonaResumenResource::collection($this->catalogo->usuarios()->values());
    }

    public function muebles(): AnonymousResourceCollection
    {
        return MuebleResumenResource::collection($this->catalogo->muebles()->values());
    }

    public function opciones(): JsonResponse
    {
        return response()->json(['data' => [
            'tipos_movimiento' => $this->opcionesDe(TipoMovimiento::cases()),
            'estados_movimiento' => $this->opcionesDe(EstadoMovimiento::cases()),
            'estados_resguardo' => $this->opcionesDe(EstadoResguardo::cases()),
            'estados_mueble' => $this->opcionesDe(EstadoMueble::seleccionables()),
            'estados_ingreso' => $this->opcionesDe(EstadoIngreso::cases()),
            'estados_inventario' => $this->opcionesDe(EstadoInventario::cases()),
            'estatus_area' => $this->opcionesDe(Estatus::cases()),
            'roles' => $this->opcionesDe(RolUsuario::cases()),
            'modulos_reporte' => array_map(fn (ModuloReporte $modulo) => [
                'valor' => $modulo->value,
                'etiqueta' => $modulo->label(),
                'columnas' => $modulo->columnas(),
                'columnas_predeterminadas' => $modulo->columnasPredeterminadas(),
            ], ModuloReporte::cases()),
        ]]);
    }

    /**
     * @param  array<int, BackedEnum>  $casos
     * @return list<array{valor: string, etiqueta: string}>
     */
    private function opcionesDe(array $casos): array
    {
        return array_values(array_map(fn (BackedEnum $caso) => [
            'valor' => (string) $caso->value,
            'etiqueta' => $caso->label(),
        ], $casos));
    }
}
