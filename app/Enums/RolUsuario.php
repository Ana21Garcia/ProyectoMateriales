<?php

namespace App\Enums;

/**
 * Roles que se pueden asignar a una persona (columna Nombre_Rol de la tabla rol).
 */
enum RolUsuario: string
{
    case Administrador = 'Administrador';
    case EncargadoInventario = 'Encargado de inventario';
    case Resguardante = 'Resguardante';

    public function label(): string
    {
        return $this->value;
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Administrador => 'Gestiona usuarios, áreas y reportes.',
            self::EncargadoInventario => 'Registra ingresos, movimientos y resguardos.',
            self::Resguardante => 'Tiene bienes a su cargo.',
        };
    }
}
