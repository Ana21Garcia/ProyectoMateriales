<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Datos públicos de una persona dentro de otro registro (responsable, resguardante…).
 */
class PersonaResumenResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $persona = $this->datos();

        return [
            'id' => $persona->id_usuario,
            'nombre_completo' => $persona->nombre_completo
                ?? trim("{$persona->nombre_usuario} {$persona->apaterno_usuario} {$persona->amaterno_responsable}"),
            'correo' => $persona->correo_usuario,
            'area_adscripcion' => $persona->area_adscripcion,
        ];
    }
}
