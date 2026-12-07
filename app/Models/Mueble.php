<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $Id_Mueble
 * @property string $Nombre_Mueble
 * @property ?string $Codigo_Mueble
 * @property ?string $Estado_Mueble
 * @property ?int $Id_Area
 * @property ?int $Id_Usuario
 */
#[Fillable(['Nombre_Mueble', 'Descripcion_Mueble', 'Modelo_Mueble', 'Codigo_Mueble', 'Categoria', 'FechReg_Mueble', 'Marca_Mueble', 'Estado_Mueble', 'Descri_ubicacion', 'Id_Usuario', 'Id_Area'])]
class Mueble extends Model
{
    public const ESTADO_BAJA = 'Baja';

    public const ESTADO_BUENO = 'Bueno';

    /**
     * Estado de un mueble recién ingresado mientras se aprueba su ingreso.
     */
    public const ESTADO_EN_REVISION = 'En revisión';

    protected $table = 'mueble';

    protected $primaryKey = 'Id_Mueble';

    public $timestamps = false;

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'Id_Area', 'Id_Area');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Id_Usuario', 'Id_Usuario');
    }
}
