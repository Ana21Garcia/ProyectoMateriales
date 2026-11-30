<?php

namespace Tests\Unit;

use App\Rules\ContrasenaSegura;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ContrasenaSeguraTest extends TestCase
{
    public function test_acepta_una_contrasena_que_cumple_todo(): void
    {
        $this->assertSame([], ContrasenaSegura::faltantes('Sailor21$'));
        $this->assertSame([], ContrasenaSegura::faltantes('Ñandú#2026'));
    }

    /**
     * @param  list<string>  $esperado
     */
    #[DataProvider('contrasenasDebiles')]
    public function test_indica_lo_que_le_falta(string $contrasena, array $esperado): void
    {
        $this->assertSame($esperado, ContrasenaSegura::faltantes($contrasena));
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function contrasenasDebiles(): array
    {
        return [
            'vacía' => ['', ['8 caracteres más (mínimo 8)', 'una letra mayúscula', 'un número', 'un carácter especial (por ejemplo $ # @ ! %)']],
            'corta' => ['Ab1$xyz', ['1 carácter más (mínimo 8)']],
            'sin mayúscula' => ['sailor21$', ['una letra mayúscula']],
            'sin número' => ['Sailorrr$', ['un número']],
            'sin especial' => ['Sailor212', ['un carácter especial (por ejemplo $ # @ ! %)']],
            'solo letras' => ['contrasena', ['una letra mayúscula', 'un número', 'un carácter especial (por ejemplo $ # @ ! %)']],
        ];
    }

    public function test_el_mensaje_une_los_faltantes_en_una_frase(): void
    {
        $mensaje = null;

        (new ContrasenaSegura)->validate('contrasena', 'abc', function (string $texto) use (&$mensaje) {
            $mensaje = $texto;
        });

        $this->assertSame(
            'A la contraseña le falta: 5 caracteres más (mínimo 8), una letra mayúscula, un número y un carácter especial (por ejemplo $ # @ ! %).',
            $mensaje,
        );
    }
}
