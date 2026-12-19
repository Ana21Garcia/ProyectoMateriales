<?php

namespace App\Http\Resources;

use App\Models\Mueble;
use App\Models\Resguardo;
use Illuminate\Http\Request;

/**
 * @mixin Mueble
 */
class MuebleResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $inventario = $this->relacion('inventario');
        $facturas = $this->relacion('facturas');
        $resguardos = $this->relacion('resguardos');

        return [
            ...(new MuebleResumenResource($this->resource))->toArray($request),
            'marca' => $this->Marca_Mueble,
            'modelo' => $this->Modelo_Mueble,
            'descripcion' => $this->Descripcion_Mueble,
            'descripcion_ubicacion' => $this->Descri_ubicacion,
            'fecha_registro' => $this->fecha($this->FechReg_Mueble),
            'qr_url' => route('muebles.qr', $this->Id_Mueble),
            'etiqueta_url' => route('muebles.etiquetas', ['ids' => [$this->Id_Mueble]]),
            'piezas' => $inventario ? (int) $inventario->Cantidad_Inven : null,
            'total_facturas' => $this->when($this->facturas_count !== null, fn () => (int) $this->facturas_count),
            'facturas' => $facturas ? FacturaResource::collection($facturas) : null,
            'resguardos' => $resguardos?->map(fn (Resguardo $resguardo) => [
                'id' => $resguardo->Folio_Resguardo,
                'folio' => Resguardo::formatearFolio($resguardo->Folio_Resguardo, $this->fecha($resguardo->Fech_Resguardo)),
                'fecha' => $this->fecha($resguardo->Fech_Resguardo),
                'estado' => $this->enumeracion($resguardo->Estado_Resguardo),
                'responsable' => $resguardo->relationLoaded('usuario') && $resguardo->usuario
                    ? new PersonaResumenResource($resguardo->usuario)
                    : null,
            ])->values(),
        ];
    }
}
