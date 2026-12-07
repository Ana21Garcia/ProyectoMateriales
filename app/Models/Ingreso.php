<?php

namespace App\Models;

use App\Enums\EstadoIngreso;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Entrada de un mueble al inventario (tabla ingreso).
 *
 * @property int $Id_Ingreso
 * @property Carbon $Fecha_Ingreso
 * @property string $Precio
 * @property int $Cantidad_Ingreso
 * @property ?string $Procedencia_Ingreso
 * @property ?Carbon $FechaVal_Ingreso
 * @property ?EstadoIngreso $Estatus
 * @property ?string $Factura_Ingreso
 * @property ?int $Id_Usuario
 * @property ?int $Id_Mueble
 */
#[Fillable(['Fecha_Ingreso', 'Precio', 'Cantidad_Ingreso', 'Procedencia_Ingreso', 'FechaVal_Ingreso', 'Estatus', 'Factura_Ingreso', 'Id_Usuario', 'Id_Mueble'])]
class Ingreso extends Model
{
    protected $table = 'ingreso';

    protected $primaryKey = 'Id_Ingreso';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Fecha_Ingreso' => 'date',
            'FechaVal_Ingreso' => 'date',
            'Precio' => 'decimal:2',
            'Estatus' => EstadoIngreso::class,
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Id_Usuario', 'Id_Usuario');
    }

    /**
     * @return BelongsTo<Mueble, $this>
     */
    public function mueble(): BelongsTo
    {
        return $this->belongsTo(Mueble::class, 'Id_Mueble', 'Id_Mueble');
    }
}
