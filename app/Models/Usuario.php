<?php

namespace App\Models;

use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Cuenta de acceso y responsable de bienes (tabla usuario).
 *
 * @property int $Id_Usuario
 * @property string $Nombre_Usuario
 * @property string $APaterno_Usuario
 * @property ?string $AMaterno_Responsable
 * @property string $Correo_Usuario
 * @property string $Contra_Usuario
 * @property ?string $Area_adscripcion
 * @property ?string $Estatus
 * @property ?string $Foto_Usuario Ruta de la foto de perfil en el disco privado.
 */
#[Fillable(['Nombre_Usuario', 'Correo_Usuario', 'APaterno_Usuario', 'AMaterno_Responsable', 'Contra_Usuario', 'Area_adscripcion', 'Estatus', 'Foto_Usuario'])]
#[Hidden(['Contra_Usuario'])]
class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory, Notifiable;

    public const ACTIVO = 'Activo';

    protected $table = 'usuario';

    protected $primaryKey = 'Id_Usuario';

    public $timestamps = false;

    /**
     * Columna donde se guarda la contraseña cifrada.
     */
    protected $authPasswordName = 'Contra_Usuario';

    /**
     * La tabla no tiene columna para "recordarme".
     */
    protected $rememberTokenName = '';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Contra_Usuario' => 'hashed',
        ];
    }

    public function nombreCompleto(): string
    {
        return trim("{$this->Nombre_Usuario} {$this->APaterno_Usuario} {$this->AMaterno_Responsable}");
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->Correo_Usuario;
    }

    public function routeNotificationForMail(): string
    {
        return $this->Correo_Usuario;
    }

    /**
     * @return HasMany<Mueble, $this>
     */
    public function muebles(): HasMany
    {
        return $this->hasMany(Mueble::class, 'Id_Usuario', 'Id_Usuario');
    }

    /**
     * @return HasMany<Resguardo, $this>
     */
    public function resguardos(): HasMany
    {
        return $this->hasMany(Resguardo::class, 'Id_Usuario', 'Id_Usuario');
    }

    /**
     * Roles asignados (la tabla rol guarda el Id_Usuario de cada asignación).
     *
     * @return HasMany<Rol, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(Rol::class, 'Id_Usuario', 'Id_Usuario');
    }

    /**
     * @return HasMany<Ingreso, $this>
     */
    public function ingresos(): HasMany
    {
        return $this->hasMany(Ingreso::class, 'Id_Usuario', 'Id_Usuario');
    }
}
