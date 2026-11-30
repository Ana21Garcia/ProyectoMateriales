<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Contraseña de al menos 8 caracteres con una mayúscula, un número y un
 * carácter especial. Si no cumple, el mensaje dice exactamente qué le falta.
 */
class ContrasenaSegura implements ValidationRule
{
    public const LONGITUD_MINIMA = 8;

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $faltantes = self::faltantes((string) $value);

        if ($faltantes !== []) {
            $fail('A la contraseña le falta: '.self::unirEnEspanol($faltantes).'.');
        }
    }

    /**
     * Lista de requisitos que la contraseña todavía no cumple.
     *
     * @return list<string>
     */
    public static function faltantes(string $contrasena): array
    {
        $faltantes = [];
        $longitud = mb_strlen($contrasena);

        if ($longitud < self::LONGITUD_MINIMA) {
            $restantes = self::LONGITUD_MINIMA - $longitud;
            $faltantes[] = $restantes === 1 ? '1 carácter más (mínimo 8)' : "{$restantes} caracteres más (mínimo 8)";
        }

        if (! preg_match('/\p{Lu}/u', $contrasena)) {
            $faltantes[] = 'una letra mayúscula';
        }

        if (! preg_match('/\d/', $contrasena)) {
            $faltantes[] = 'un número';
        }

        if (! preg_match('/[^\p{L}\p{N}\s]/u', $contrasena)) {
            $faltantes[] = 'un carácter especial (por ejemplo $ # @ ! %)';
        }

        return $faltantes;
    }

    /**
     * @param  list<string>  $elementos
     */
    private static function unirEnEspanol(array $elementos): string
    {
        $ultimo = array_pop($elementos);

        return $elementos === [] ? $ultimo : implode(', ', $elementos).' y '.$ultimo;
    }
}
