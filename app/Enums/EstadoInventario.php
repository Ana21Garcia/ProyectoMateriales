<?php

namespace App\Enums;

/**
 * Estado de un registro de inventario (columna Estado_Inven).
 *
 * No se elige a mano: se calcula con los datos del mueble y de sus resguardos.
 */
enum EstadoInventario: string
{
    case Disponible = 'Disponible';
    case EnResguardo = 'En resguardo';
    case Agotado = 'Agotado';
    case Baja = 'Baja';

    public function label(): string
    {
        return $this->value;
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Disponible => 'bg-lima/30 text-oscuro ring-lima',
            self::EnResguardo => 'bg-institucional/10 text-institucional ring-institucional',
            self::Agotado => 'bg-dorado/15 text-dorado ring-dorado',
            self::Baja => 'bg-vino/10 text-vino ring-vino',
        };
    }

    public static function calcular(?string $estadoMueble, bool $tieneResguardoActivo, int $cantidad): self
    {
        return match (true) {
            $estadoMueble === EstadoMueble::Baja->value => self::Baja,
            $tieneResguardoActivo => self::EnResguardo,
            $cantidad <= 0 => self::Agotado,
            default => self::Disponible,
        };
    }
}
