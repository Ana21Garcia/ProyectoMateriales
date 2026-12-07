<?php

namespace App\Enums;

/**
 * Estado de un ingreso (columna Estatus de la tabla ingreso).
 */
enum EstadoIngreso: string
{
    case Pendiente = 'Pendiente';
    case Aprobado = 'Aprobado';
    case Rechazado = 'Rechazado';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de aprobación',
            self::Aprobado => 'Aprobado (en inventario)',
            self::Rechazado => 'Rechazado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pendiente => 'bg-dorado/15 text-dorado ring-dorado',
            self::Aprobado => 'bg-lima/30 text-oscuro ring-lima',
            self::Rechazado => 'bg-guinda/10 text-guinda ring-guinda',
        };
    }

    public function esFinal(): bool
    {
        return $this !== self::Pendiente;
    }
}
