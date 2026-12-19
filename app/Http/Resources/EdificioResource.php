<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class EdificioResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $edificio = $this->datos();

        return [
            'id' => $edificio->id_edificio,
            'nombre' => $edificio->nombre_edificio,
            'planta' => $edificio->planta,
            'descripcion' => $edificio->descripcion_edificio,
        ];
    }
}
