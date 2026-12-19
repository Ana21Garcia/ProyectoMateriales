<?php

namespace App\Http\Resources;

use App\Models\Ingreso;
use Illuminate\Http\Request;

/**
 * @mixin Ingreso
 */
class IngresoResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $mueble = $this->relacion('mueble');
        $facturas = $mueble?->relationLoaded('facturas') ? $mueble->facturas : null;
        $responsable = $this->relacion('usuario');

        return [
            'id' => $this->Id_Ingreso,
            'fecha' => $this->Fecha_Ingreso?->toDateString(),
            'fecha_validacion' => $this->FechaVal_Ingreso?->toDateString(),
            'precio' => $this->Precio,
            'cantidad' => (int) $this->Cantidad_Ingreso,
            'procedencia' => $this->Procedencia_Ingreso,
            'factura' => $this->Factura_Ingreso,
            'estado' => $this->enumeracion($this->Estatus),
            'mueble' => $mueble ? new MuebleResumenResource($mueble) : null,
            'responsable' => $responsable ? new PersonaResumenResource($responsable) : null,
            'facturas' => $facturas ? FacturaResource::collection($facturas) : null,
        ];
    }
}
