<?php

namespace Database\Factories;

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
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'Estatus' => 'Inactivo',
        ]);
    }
}
