<?php

namespace App\Enums;

/**
 * Roles que se pueden asignar a una persona (columna Nombre_Rol de la tabla rol).
 *
 * Quien no tiene el rol de administrador trabaja como resguardante.
 */
enum RolUsuario: string
{
    case Administrador = 'Administrador';
    case Resguardante = 'Resguardante';

    public function label(): string
    {
        return $this->value;
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Administrador => 'Hace todo en el sistema: valida movimientos e ingresos y cambia los roles de las personas.',
            self::Resguardante => 'Registra muebles, movimientos, ingresos y reportes; lo que registra espera la validación de un administrador.',
        };
    }

    /**
     * Si puede validar movimientos (también dar de baja un mueble) y aprobar o rechazar ingresos.
     * Para darle este permiso a un resguardante, el administrador le cambia el rol a Administrador.
     */
    public function puedeValidar(): bool
    {
        return match ($this) {
            self::Administrador => true,
            self::Resguardante => false,
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Administrador => 'bg-institucional/10 text-institucional ring-institucional',
            self::Resguardante => 'bg-dorado/10 text-dorado ring-dorado',
        };
    }
}
