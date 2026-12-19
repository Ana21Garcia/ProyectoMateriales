<?php

namespace App\Http\Resources;

use App\Enums\Estatus;
use Illuminate\Http\Request;

class AreaResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $area = $this->datos();
        $edificio = $this->relacion('edificio');

        return [
            'id' => $area->id_area,
            'nombre' => $area->nombre_area,
            'descripcion' => $area->descripcion_area,
            'estatus' => $this->enumeracion($area->estatus, Estatus::class),
            'edificio' => $edificio ? new EdificioResource($edificio) : null,
            'total_muebles' => $this->when($area->muebles_count !== null, fn () => (int) $area->muebles_count),
        ];
    }
}
