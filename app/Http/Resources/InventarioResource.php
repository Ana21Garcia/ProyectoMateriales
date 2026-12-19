<?php

namespace App\Http\Resources;

use App\Models\Inventario;
use Illuminate\Http\Request;

/**
 * @mixin Inventario
 */
class InventarioResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $mueble = $this->relacion('mueble');
        $resguardoActivo = $mueble?->relationLoaded('resguardos') ? $mueble->resguardos->first() : null;

        return [
            'id' => $this->Id_Inven,
            'folio' => $this->Folio_Inven,
            'cantidad' => (int) $this->Cantidad_Inven,
            'estado' => $this->enumeracion($this->Estado_Inven),
            'mueble' => $mueble ? new MuebleResumenResource($mueble) : null,
            'resguardante' => $resguardoActivo?->usuario ? new PersonaResumenResource($resguardoActivo->usuario) : null,
        ];
    }
}
