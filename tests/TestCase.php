<?php

namespace Tests;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Con la base en memoria, Laravel migra (y siembra) una sola vez por ejecución.
     * Si la primera clase de pruebas no pide datos de ejemplo, las siguientes se quedarían
     * sin ellos; por eso se siembran dentro de la transacción de cada prueba que los pide.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (method_exists($this, 'shouldSeed') && $this->shouldSeed()) {
            $this->seed($this->seeder() ?: DatabaseSeeder::class);
        }
    }
}
