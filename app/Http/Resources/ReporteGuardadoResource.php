<?php

namespace App\Http\Resources;

use App\Models\ReporteGuardado;
use Illuminate\Http\Request;

/**
 * @mixin ReporteGuardado
 */
class ReporteGuardadoResource extends RecursoApi
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->Id_Reporte,
            'folio' => $this->Folio_Reporte,
            'nombre' => $this->Nombre_Reporte,
            'modulo' => $this->enumeracion($this->Modulo),
            'fecha_inicio' => $this->Fecha_Inicio?->toDateString(),
            'fecha_fin' => $this->Fecha_Fin?->toDateString(),
            'filtros' => $this->Filtros ?? [],
            'columnas' => $this->Columnas ?? [],
            'actualizado' => $this->updated_at?->toIso8601String(),
            'descargas' => [
                'pdf' => route('reportes.guardado.descargar', ['reporte' => $this->Id_Reporte, 'formato' => 'pdf']),
                'xlsx' => route('reportes.guardado.descargar', ['reporte' => $this->Id_Reporte, 'formato' => 'xlsx']),
            ],
        ];
    }
}
