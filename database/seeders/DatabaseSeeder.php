<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Cuenta inicial para entrar al sistema. Cambiar la contraseña después del primer acceso.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'maria.lopez@itssmt.edu.mx'],
            [
                'name' => 'María López Hernández',
                'password' => 'materiales2026',
                'email_verified_at' => now(),
            ],
        );
    }
}
