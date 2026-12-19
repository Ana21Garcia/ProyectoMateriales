<?php

namespace App\Enums;

/**
 * Tamaño de letra del sistema que elige cada persona (columna Tamano_Letra de usuario).
 *
 * Cambia el tamaño base de la página: como los textos y espacios del diseño se miden
 * en rem, todo crece o se reduce en la misma proporción.
 */
enum TamanoLetra: string
{
    case Chica = 'chica';
    case Mediana = 'mediana';
    case Grande = 'grande';
    case MuyGrande = 'muy_grande';

    public function label(): string
    {
        return match ($this) {
            self::Chica => 'Chica',
            self::Mediana => 'Mediana',
            self::Grande => 'Grande',
            self::MuyGrande => 'Muy grande',
        };
    }

    /**
     * Tamaño base de la página respecto al del navegador (16 px = 100 %).
     */
    public function porcentaje(): int
    {
        return match ($this) {
            self::Chica => 87,
            self::Mediana => 100,
            self::Grande => 115,
            self::MuyGrande => 130,
        };
    }
}
