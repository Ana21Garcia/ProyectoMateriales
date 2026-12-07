<?php

namespace App\Models;

use App\Observers\MuebleObserver;
use Database\Factories\MuebleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $Id_Mueble
 * @property string $Nombre_Mueble
 * @property ?string $Codigo_Mueble
 * @property ?string $Estado_Mueble
 * @property ?int $Id_Area
 * @property ?int $Id_Usuario
 *
 * Al guardarlo o eliminarlo se actualiza su registro de inventario (MuebleObserver).
 */
#[ObservedBy(MuebleObserver::class)]
#[Fillable(['Nombre_Mueble', 'Descripcion_Mueble', 'Modelo_Mueble', 'Codigo_Mueble', 'Categoria', 'FechReg_Mueble', 'Marca_Mueble', 'Estado_Mueble', 'Descri_ubicacion', 'Id_Usuario', 'Id_Area'])]
class Mueble extends Model
{
    /** @use HasFactory<MuebleFactory> */
    use HasFactory;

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

    /**
     * @return HasOne<Inventario, $this>
     */
    public function inventario(): HasOne
    {
        return $this->hasOne(Inventario::class, 'Id_Mueble', 'Id_Mueble');
    }

    /**
     * @return HasMany<Resguardo, $this>
     */
    public function resguardos(): HasMany
    {
        return $this->hasMany(Resguardo::class, 'Id_Mueble', 'Id_Mueble');
    }

    /**
     * @return HasMany<Movimiento, $this>
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'Id_Mueble', 'Id_Mueble');
    }

    /**
     * @return HasMany<Ingreso, $this>
     */
    public function ingresos(): HasMany
    {
        return $this->hasMany(Ingreso::class, 'Id_Mueble', 'Id_Mueble');
    }

    /**
     * @return HasMany<FacturaMueble, $this>
     */
    public function facturas(): HasMany
    {
        return $this->hasMany(FacturaMueble::class, 'Id_Mueble', 'Id_Mueble');
    }
}
