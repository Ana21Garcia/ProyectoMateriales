<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $Id_Area
 * @property string $Nombre_Area
 * @property ?int $Id_Edificio
 */
#[Fillable(['Nombre_Area', 'Descripcion_Area', 'Estatus', 'Id_Edificio'])]
class Area extends Model
{
    protected $table = 'area';

    protected $primaryKey = 'Id_Area';

    public $timestamps = false;

    /**
     * @return BelongsTo<Edificio, $this>
     */
    public function edificio(): BelongsTo
    {
        return $this->belongsTo(Edificio::class, 'Id_Edificio', 'Id_Edificio');
    }

    /**
     * @return HasMany<Mueble, $this>
     */
    public function muebles(): HasMany
    {
        return $this->hasMany(Mueble::class, 'Id_Area', 'Id_Area');
    }
}
