<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Usuario extends Authenticatable
{
    use Notifiable;

    // Nombre exacto de la tabla
    protected $table = 'usuario';

    // Llave primaria
    protected $primaryKey = 'Id_Usuario';

    // Desactivar timestamps
    public $timestamps = false;

    // Campos llenables
    protected $fillable = [
        'Nombre_Usuario',
        'APaterno_Usuario',
        'AMaterno_Usuario',
        'Correo_Usuario',
        'Contra_Usuario',
        'Area_Asignacion',
        'Estado',
        'Id_Rol', // <-- Agregamos el Id_Rol para que se guarde al crear el usuario
    ];

    // Ocultar contraseña
    protected $hidden = [
        'Contra_Usuario',
    ];

    // RELACIÓN CON ROLES
    public function roles()
    {
        // Un usuario pertenece a un Rol (según la estructura de tu BD)
        return $this->belongsTo(Rol::class, 'Id_Rol', 'Id_Rol');
    }
}