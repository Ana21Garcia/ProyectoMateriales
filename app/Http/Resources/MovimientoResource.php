<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class MovimientoResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $movimiento = $this->datos();
        $mueble = $this->relacion('mueble');
        $origen = $this->relacion('areaOrigen', 'area_origen');
        $destino = $this->relacion('areaDestino', 'area_destino');

        return [
            'id' => $movimiento->id_mov,
            'fecha' => $this->fecha($movimiento->fech_mov),
            'fecha_validacion' => $this->fecha($movimiento->fechval_mov),
            'tipo' => $this->enumeracion($movimiento->tipo_mov),
            'estado' => $this->enumeracion($movimiento->estado_mov),
            'observaciones' => $movimiento->observaciones_mov,
            'mueble' => $mueble ? new MuebleResumenResource($mueble) : null,
            'area_origen' => $origen ? new AreaResource($origen) : null,
            'area_destino' => $destino ? new AreaResource($destino) : null,
        ];
    }
}
