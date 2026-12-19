<?php

namespace App\Console\Commands;

use App\Enums\RolUsuario;
use App\Models\Usuario;
use App\Repositories\PersonaRepository;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('roles:asignar-iniciales {correo : Correo de la persona que será administradora}')]
#[Description('Deja a una persona como Administrador y a todas las demás como Resguardante.')]
class AsignarRolesIniciales extends Command
{
    public function handle(PersonaRepository $personas): int
    {
        $correo = mb_strtolower(trim((string) $this->argument('correo')));
        $administrador = Usuario::query()->where('Correo_Usuario', $correo)->first();

        if ($administrador === null) {
            $this->error("No hay ninguna persona registrada con el correo {$correo}.");

            return self::FAILURE;
        }

        $usuarios = Usuario::query()->with('roles')->orderBy('Id_Usuario')->get();
        $antes = $usuarios->mapWithKeys(fn (Usuario $usuario) => [
            $usuario->Id_Usuario => $usuario->roles->pluck('Nombre_Rol')->implode(', ') ?: 'Sin rol',
        ]);

        DB::transaction(function () use ($usuarios, $administrador, $personas) {
            foreach ($usuarios as $usuario) {
                $personas->asignarRol(
                    $usuario,
                    $usuario->is($administrador) ? RolUsuario::Administrador : RolUsuario::Resguardante,
                );
            }
        });

        $this->table(
            ['Id', 'Persona', 'Correo', 'Antes', 'Ahora'],
            $usuarios->map(fn (Usuario $usuario) => [
                $usuario->Id_Usuario,
                $usuario->nombreCompleto(),
                $usuario->Correo_Usuario,
                $antes[$usuario->Id_Usuario],
                $usuario->rol()->label(),
            ])->all(),
        );

        $this->info("{$administrador->nombreCompleto()} es Administrador; las demás personas quedaron como Resguardante.");

        return self::SUCCESS;
    }
}
