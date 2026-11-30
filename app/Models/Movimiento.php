<?php

namespace App\Models;

use App\Enums\EstadoMovimiento;
use App\Enums\TipoMovimiento;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $Id_mov
 * @property string $Fech_mov
 * @property TipoMovimiento $Tipo_mov
 * @property ?string $FechVal_mov
 * @property EstadoMovimiento $Estado_mov
 * @property ?string $Observaciones_mov
 * @property ?int $Id_Mueble
 * @property ?int $Id_Area_Origen
 * @property ?int $Id_Area_Destino
 */
#[Fillable(['Fech_mov', 'Tipo_mov', 'FechVal_mov', 'Estado_mov', 'Observaciones_mov', 'Id_Mueble', 'Id_Area_Origen', 'Id_Area_Destino'])]
class Movimiento extends Model
{
    protected $table = 'movimientos';

    protected $primaryKey = 'Id_mov';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Tipo_mov' => TipoMovimiento::class,
            'Estado_mov' => EstadoMovimiento::class,
        ];
    }

    /**
     * @return BelongsTo<Mueble, $this>
     */
    public function mueble(): BelongsTo
    {
        return $this->belongsTo(Mueble::class, 'Id_Mueble', 'Id_Mueble');
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function areaOrigen(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'Id_Area_Origen', 'Id_Area');
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function areaDestino(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'Id_Area_Destino', 'Id_Area');
    }
}
