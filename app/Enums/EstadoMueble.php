<?php

namespace App\Enums;

/**
 * Estado físico de un mueble (columna Estado_Mueble).
 *
 * «En revisión» lo asigna un ingreso pendiente y «Baja» un movimiento de baja
 * o un ingreso rechazado; en el formulario de muebles solo se eligen los demás.
 */
enum EstadoMueble: string
{
    case Bueno = 'Bueno';
    case Regular = 'Regular';
    case Malo = 'Malo';
    case EnRevision = 'En revisión';
    case Baja = 'Baja';

    public function label(): string
    {
        return $this->value;
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Bueno => 'bg-lima/30 text-oscuro ring-lima',
            self::Regular => 'bg-dorado/15 text-dorado ring-dorado',
            self::Malo => 'bg-guinda/10 text-guinda ring-guinda',
            self::EnRevision => 'bg-institucional/10 text-institucional ring-institucional',
            self::Baja => 'bg-vino/10 text-vino ring-vino',
        };
    }

    /**
     * Un mueble en revisión o dado de baja no cambia de estado desde el formulario.
     */
    public function loAsignaOtroModulo(): bool
    {
        return in_array($this, [self::EnRevision, self::Baja], true);
    }

    /**
     * @return list<self>
     */
    public static function seleccionables(): array
    {
        return [self::Bueno, self::Regular, self::Malo];
    }
}
