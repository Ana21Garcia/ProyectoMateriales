<?php

namespace App\Http\Resources;

use App\Models\FacturaMueble;
use Illuminate\Http\Request;

/**
 * Factura de compra de un mueble. Se publica el enlace protegido para verla, no la ruta del archivo.
 *
 * @mixin FacturaMueble
 */
class FacturaResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->Id_Factura,
            'nombre' => $this->Nombre_Original,
            'tipo' => $this->Tipo_Mime,
            'tamano_bytes' => (int) $this->Tamano_Bytes,
            'fecha_subida' => $this->Fecha_Subida?->toIso8601String(),
            'url' => route('muebles.facturas.ver', ['mueble' => $this->Id_Mueble, 'factura' => $this->Id_Factura]),
            'mueble' => $this->when($this->relationLoaded('mueble') && $this->mueble !== null, fn () => new MuebleResumenResource($this->mueble)),
        ];
    }
}
