<?php

namespace App\Enums;

/**
 * Tipos de movimiento (columna Tipo_mov).
 */
enum TipoMovimiento: string
{
    case Traslado = 'traslado';
    case Baja = 'baja';
    case Prestamo = 'prestamo';
    case Mantenimiento = 'mantenimiento';
    case Reasignacion = 'reasignacion';

    public function label(): string
    {
        return match ($this) {
            self::Traslado => 'Traslado',
            self::Baja => 'Baja',
            self::Prestamo => 'Préstamo',
            self::Mantenimiento => 'Mantenimiento',
            self::Reasignacion => 'Reasignación',
        };
    }

    /**
     * Una baja no lleva el mueble a otra área: lo retira del inventario.
     */
    public function requiereAreaDestino(): bool
    {
        return $this !== self::Baja;
    }
}
