<?php

namespace Database\Factories;

use App\Models\Mueble;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mueble>
 */
class MuebleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'Nombre_Mueble' => fake()->randomElement(['Silla', 'Escritorio', 'Archivero', 'Mesa', 'Librero']).' '.fake()->word(),
            'Codigo_Mueble' => 'ITS-'.fake()->unique()->numerify('FAB-#####'),
            'Categoria' => fake()->randomElement(['Mobiliario', 'Equipo de cómputo', 'Audiovisual']),
            'Marca_Mueble' => fake()->company(),
            'FechReg_Mueble' => fake()->dateTimeBetween('-2 years')->format('Y-m-d'),
            'Estado_Mueble' => Mueble::ESTADO_BUENO,
        ];
    }
}
