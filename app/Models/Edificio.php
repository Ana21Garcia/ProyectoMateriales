<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $Id_Edificio
 * @property string $Nombre_Edificio
 * @property ?string $Planta
 */
#[Fillable(['Nombre_Edificio', 'Descripcion_Edificio', 'Planta', 'Estatus'])]
class Edificio extends Model
{
    protected $table = 'edificio';

    protected $primaryKey = 'Id_Edificio';

    public $timestamps = false;

    /**
     * @return HasMany<Area, $this>
     */
    public function areas(): HasMany
    {
        return $this->hasMany(Area::class, 'Id_Edificio', 'Id_Edificio');
    }
}
