<?php

namespace Database\Factories;

use App\Enums\RolUsuario;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    /**
     * Contraseña cifrada que comparten los usuarios de prueba ("password").
     */
    protected static ?string $contrasena;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'Nombre_Usuario' => fake()->firstName(),
            'APaterno_Usuario' => fake()->lastName(),
            'AMaterno_Responsable' => fake()->lastName(),
            'Correo_Usuario' => fake()->unique()->safeEmail(),
            'Contra_Usuario' => static::$contrasena ??= Hash::make('password'),
            'Area_adscripcion' => 'Recursos Materiales',
            'Estatus' => Usuario::ACTIVO,
            'Terminos_Aceptados' => now(),
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'Estatus' => 'Inactivo',
        ]);
    }

    public function administrador(): static
    {
        return $this->conRol(RolUsuario::Administrador);
    }

    public function resguardante(): static
    {
        return $this->conRol(RolUsuario::Resguardante);
    }

    private function conRol(RolUsuario $rol): static
    {
        return $this->afterCreating(function (Usuario $usuario) use ($rol) {
            $usuario->roles()->create(['Nombre_Rol' => $rol->value, 'Estado_Rol' => Rol::ACTIVO]);
        });
    }
}
