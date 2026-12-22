<?php

namespace App\Models;

use App\Enums\EstatusCuenta;
use App\Enums\RolUsuario;
use App\Enums\TamanoLetra;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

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
 * @property ?TamanoLetra $Tamano_Letra Tamaño de letra elegido en «Ajustes de cuenta».
 * @property ?Carbon $Terminos_Aceptados Cuándo aceptó los Términos y el Aviso de privacidad.
 */
#[Fillable(['Nombre_Usuario', 'Correo_Usuario', 'APaterno_Usuario', 'AMaterno_Responsable', 'Contra_Usuario', 'Area_adscripcion', 'Estatus', 'Foto_Usuario', 'Tamano_Letra', 'Terminos_Aceptados'])]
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
            'Tamano_Letra' => TamanoLetra::class,
            'Terminos_Aceptados' => 'datetime',
        ];
    }

    /**
     * Situación de la cuenta: por verificar el correo, por aprobar, activa o dada de baja.
     */
    public function estatusCuenta(): ?EstatusCuenta
    {
        return EstatusCuenta::tryFrom((string) $this->Estatus);
    }

    public function tamanoLetra(): TamanoLetra
    {
        return $this->Tamano_Letra ?? TamanoLetra::Mediana;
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
     * Rol con el que trabaja: administrador si tiene ese rol activo; si no, resguardante.
     */
    public function rol(): RolUsuario
    {
        $esAdministrador = $this->roles->contains(
            fn (Rol $rol) => $rol->Nombre_Rol === RolUsuario::Administrador->value && $rol->Estado_Rol === Rol::ACTIVO
        );

        return $esAdministrador ? RolUsuario::Administrador : RolUsuario::Resguardante;
    }

    public function esAdministrador(): bool
    {
        return $this->rol() === RolUsuario::Administrador;
    }

    /**
     * @return HasMany<Ingreso, $this>
     */
    public function ingresos(): HasMany
    {
        return $this->hasMany(Ingreso::class, 'Id_Usuario', 'Id_Usuario');
    }
}
