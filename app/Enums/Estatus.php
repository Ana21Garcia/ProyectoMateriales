<?php

namespace App\Enums;

/**
 * Estatus de los catálogos (columna Estatus de area, edificio y usuario).
 */
enum Estatus: string
{
    case Activo = 'Activo';
    case Inactivo = 'Inactivo';

    public function label(): string
    {
        return $this->value;
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Activo => 'bg-lima/30 text-oscuro ring-lima',
            self::Inactivo => 'bg-slate-100 text-slate-500 ring-slate-300',
        };
    }
}
