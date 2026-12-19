<?php

namespace App\Http\Resources;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\Request;

class PersonaResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $persona = $this->datos();
        $roles = $this->relacion('roles');

        return [
            ...(new PersonaResumenResource($this->resource))->toArray($request),
            'nombre' => $persona->nombre_usuario,
            'apellido_paterno' => $persona->apaterno_usuario,
            'apellido_materno' => $persona->amaterno_responsable,
            'estatus' => $persona->estatus,
            'roles' => $roles?->map(fn (Rol $rol) => $rol->Nombre_Rol)->values(),
            // Rol con el que trabaja: Administrador o Resguardante.
            'rol' => $roles !== null && $this->resource instanceof Usuario ? $this->resource->rol()->value : null,
        ];
    }
}
