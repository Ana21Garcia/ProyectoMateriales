<?php

namespace App\Models;

use App\Enums\EstadoInventario;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Existencias de un mueble (tabla inventario). Folio con formato INV-AAAA-0001.
 *
 * No se edita desde la interfaz: lo mantiene InventarioRepository::sincronizar().
 *
 * @property int $Id_Inven
 * @property string $Folio_Inven
 * @property int $Cantidad_Inven
 * @property ?EstadoInventario $Estado_Inven
 * @property ?int $Id_Mueble
 */
#[Fillable(['Folio_Inven', 'Cantidad_Inven', 'Estado_Inven', 'Id_Mueble'])]
class Inventario extends Model
{
    protected $table = 'inventario';

    protected $primaryKey = 'Id_Inven';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Cantidad_Inven' => 'integer',
            'Estado_Inven' => EstadoInventario::class,
        ];
    }

    public static function formatearFolio(int $numero, ?string $fecha = null): string
    {
        $anio = $fecha ? substr($fecha, 0, 4) : now()->format('Y');

        return sprintf('INV-%s-%04d', $anio, $numero);
    }

    /**
     * @return BelongsTo<Mueble, $this>
     */
    public function mueble(): BelongsTo
    {
        return $this->belongsTo(Mueble::class, 'Id_Mueble', 'Id_Mueble');
    }
}
