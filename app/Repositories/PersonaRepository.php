<?php

namespace App\Repositories;

use App\Enums\EstatusCuenta;
use App\Enums\RolUsuario;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Personas registradas en el sistema, sus roles y la situación de su cuenta (tablas usuario y rol).
 *
 * Cada persona trabaja con un solo rol: Administrador o Resguardante.
 * Quien crea su cuenta pasa por: Por verificar → Por aprobar → Activo (ver EstatusCuenta).
 */
class PersonaRepository
{
    /**
     * Personas con cuenta aprobada (activas o dadas de baja). Las solicitudes nuevas
     * se muestran aparte con pendientesDeAprobacion().
     *
     * @return LengthAwarePaginator<int, Usuario>
     */
    public function paginar(): LengthAwarePaginator
    {
        return Usuario::query()
            ->with('roles')
            ->where(fn (Builder $consulta) => $consulta
                ->whereNull('Estatus')
                ->orWhereNotIn('Estatus', [EstatusCuenta::PorVerificar->value, EstatusCuenta::PorAprobar->value]))
            ->latest('Id_Usuario')
            ->paginate(config('app.por_pagina'));
    }

    public function findOrFail(int $id): Usuario
    {
        return Usuario::query()->with('roles')->findOrFail($id);
    }

    /**
     * Registra a la persona con una contraseña aleatoria: para entrar usa
     * «¿Olvidaste tu contraseña?» y define la suya con el código que le llega al correo.
     *
     * @param  array<string, mixed>  $datos
     */
    public function registrar(array $datos, RolUsuario $rol): Usuario
    {
        return DB::transaction(function () use ($datos, $rol) {
            $usuario = Usuario::query()->create([
                'Nombre_Usuario' => $datos['nombre_usuario'],
                'APaterno_Usuario' => $datos['apaterno_usuario'],
                'AMaterno_Responsable' => $datos['amaterno_responsable'] ?? null,
                'Correo_Usuario' => $datos['correo_usuario'],
                'Contra_Usuario' => Str::password(32),
                'Area_adscripcion' => $datos['area_adscripcion'] ?? null,
                'Estatus' => Usuario::ACTIVO,
            ]);

            return $this->asignarRol($usuario, $rol);
        });
    }

    /**
     * Cuenta creada por la propia persona desde «Crear cuenta». Queda «Por verificar»
     * hasta que escriba el código del correo; si ya la había pedido sin verificarla,
     * se actualizan sus datos.
     *
     * @param  array<string, mixed>  $datos
     */
    public function solicitarCuenta(array $datos): Usuario
    {
        return Usuario::query()->updateOrCreate(
            ['Correo_Usuario' => $datos['correo_usuario'], 'Estatus' => EstatusCuenta::PorVerificar->value],
            [
                'Nombre_Usuario' => $datos['nombre_usuario'],
                'APaterno_Usuario' => $datos['apaterno_usuario'],
                'AMaterno_Responsable' => $datos['amaterno_responsable'] ?? null,
                'Area_adscripcion' => $datos['area_adscripcion'] ?? null,
                'Contra_Usuario' => $datos['contrasena'],
                'Terminos_Aceptados' => now(),
            ],
        );
    }

    public function porVerificar(string $correo): ?Usuario
    {
        return Usuario::query()
            ->where('Correo_Usuario', $correo)
            ->where('Estatus', EstatusCuenta::PorVerificar->value)
            ->first();
    }

    /**
     * El correo quedó verificado: la cuenta espera la aprobación de un administrador.
     */
    public function marcarCorreoVerificado(Usuario $usuario): Usuario
    {
        $usuario->forceFill(['Estatus' => EstatusCuenta::PorAprobar->value])->save();

        return $usuario;
    }

    /**
     * @return Collection<int, Usuario>
     */
    public function pendientesDeAprobacion(): Collection
    {
        return Usuario::query()
            ->where('Estatus', EstatusCuenta::PorAprobar->value)
            ->orderBy('Id_Usuario')
            ->get();
    }

    public function totalPorAprobar(): int
    {
        return Usuario::query()->where('Estatus', EstatusCuenta::PorAprobar->value)->count();
    }

    /**
     * Administradores con la cuenta activa (a quienes se avisa de las cuentas nuevas).
     *
     * @return Collection<int, Usuario>
     */
    public function administradoresActivos(): Collection
    {
        return Usuario::query()
            ->where('Estatus', Usuario::ACTIVO)
            ->whereHas('roles', fn (Builder $rol) => $rol
                ->where('Nombre_Rol', RolUsuario::Administrador->value)
                ->where('Estado_Rol', Rol::ACTIVO))
            ->get();
    }

    /**
     * Aprueba la cuenta con el rol que eligió el administrador: desde ahora puede iniciar sesión.
     */
    public function aprobar(Usuario $usuario, RolUsuario $rol): Usuario
    {
        return DB::transaction(function () use ($usuario, $rol) {
            $usuario->forceFill(['Estatus' => EstatusCuenta::Activo->value])->save();

            return $this->asignarRol($usuario, $rol);
        });
    }

    /**
     * Rechaza una solicitud que aún no se aprueba: se borra para que el correo pueda volver a pedirla.
     */
    public function rechazar(Usuario $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $usuario->roles()->delete();
            $usuario->delete();
        });
    }

    /**
     * Da de baja a la persona: ya no puede iniciar sesión y se cierran las sesiones que tenga abiertas.
     * Sus muebles, resguardos y movimientos se conservan como historial.
     */
    public function darDeBaja(Usuario $usuario): Usuario
    {
        $usuario->forceFill(['Estatus' => EstatusCuenta::Inactivo->value])->save();
        $this->cerrarSesiones($usuario);

        return $usuario;
    }

    public function reactivar(Usuario $usuario): Usuario
    {
        $usuario->forceFill(['Estatus' => EstatusCuenta::Activo->value])->save();

        return $usuario;
    }

    /**
     * Deja a la persona con un único rol activo (reemplaza los que tuviera).
     */
    public function asignarRol(Usuario $usuario, RolUsuario $rol): Usuario
    {
        DB::transaction(function () use ($usuario, $rol) {
            $usuario->roles()->delete();
            $usuario->roles()->create(['Nombre_Rol' => $rol->value, 'Estado_Rol' => Rol::ACTIVO]);
        });

        return $usuario->load('roles');
    }

    /**
     * Personas activas con el rol de administrador.
     */
    public function totalAdministradores(): int
    {
        return $this->administradoresActivos()->count();
    }

    /**
     * Las sesiones se guardan en la base de datos (SESSION_DRIVER=database): al borrarlas,
     * la persona sale del sistema en todas sus computadoras.
     */
    private function cerrarSesiones(Usuario $usuario): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $usuario->getKey())->delete();
        }
    }
}
