<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class ResguardoResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $resguardo = $this->datos();
        $mueble = $this->relacion('mueble');
        $responsable = $this->relacion('usuario');
        $ubicacion = $this->relacion('ubicacion');

        return [
            'id' => $resguardo->id_resguardo,
            'folio' => $resguardo->folio_resguardo,
            'fecha' => $this->fecha($resguardo->fech_resguardo),
            'estado' => $this->enumeracion($resguardo->estado_resguardo),
            'foto_url' => $resguardo->foto_url,
            'mueble' => $mueble ? new MuebleResumenResource($mueble) : null,
            'responsable' => $responsable ? new PersonaResumenResource($responsable) : null,
            'ubicacion' => $ubicacion ? new AreaResource($ubicacion) : null,
        ];
    }
}
