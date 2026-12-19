<?php

namespace App\Http\Resources;

use App\Enums\EstadoMueble;
use Illuminate\Http\Request;

/**
 * Datos de un mueble dentro de otro registro (movimiento, resguardo, ingreso…).
 */
class MuebleResumenResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $mueble = $this->datos();
        $area = $this->relacion('area');
        $responsable = $this->relacion('usuario');

        return [
            'id' => $mueble->id_mueble,
            'codigo' => $mueble->codigo_mueble,
            'nombre' => $mueble->nombre_mueble,
            'categoria' => $mueble->categoria,
            'estado' => $this->enumeracion($mueble->estado_mueble, EstadoMueble::class),
            'area' => $area ? new AreaResource($area) : null,
            'responsable' => $responsable ? new PersonaResumenResource($responsable) : null,
        ];
    }
}
