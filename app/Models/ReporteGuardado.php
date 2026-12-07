<?php

namespace App\Models;

use App\Enums\ModuloReporte;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Configuración de un reporte que el usuario armó y guardó.
 *
 * @property int $Id_Reporte
 * @property string $Folio_Reporte Folio único con formato REP-AAAA-0001.
 * @property string $Nombre_Reporte
 * @property ModuloReporte $Modulo
 * @property ?Carbon $Fecha_Inicio
 * @property ?Carbon $Fecha_Fin
 * @property array{estado?: ?string, tipo?: ?string, persona?: ?int}|null $Filtros
 * @property list<string> $Columnas
 * @property int $Id_Usuario
 */
#[Fillable(['Folio_Reporte', 'Nombre_Reporte', 'Modulo', 'Fecha_Inicio', 'Fecha_Fin', 'Filtros', 'Columnas', 'Id_Usuario'])]
class ReporteGuardado extends Model
{
    protected $table = 'reporte_guardado';

    protected $primaryKey = 'Id_Reporte';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Modulo' => ModuloReporte::class,
            'Fecha_Inicio' => 'date',
            'Fecha_Fin' => 'date',
            'Filtros' => 'array',
            'Columnas' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Id_Usuario', 'Id_Usuario');
    }
}
