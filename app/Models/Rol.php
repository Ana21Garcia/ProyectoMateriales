<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rol asignado a un usuario (cada registro de la tabla rol pertenece a un usuario).
 *
 * @property int $Id_Rol
 * @property string $Nombre_Rol
 * @property ?string $Estado_Rol
 * @property ?int $Id_Usuario
 */
#[Fillable(['Nombre_Rol', 'Estado_Rol', 'Id_Usuario'])]
class Rol extends Model
{
    public const ACTIVO = 'Activo';

    protected $table = 'rol';

    protected $primaryKey = 'Id_Rol';

    public $timestamps = false;

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Id_Usuario', 'Id_Usuario');
    }
}
