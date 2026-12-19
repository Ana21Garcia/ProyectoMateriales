<?php

namespace App\Enums;

/**
 * Situación de la cuenta de una persona (columna Estatus de la tabla usuario).
 *
 * Quien crea su cuenta pasa por: Por verificar (falta el código del correo) →
 * Por aprobar (espera al administrador) → Activo. Solo una cuenta activa inicia sesión.
 */
enum EstatusCuenta: string
{
    case PorVerificar = 'Por verificar';
    case PorAprobar = 'Por aprobar';
    case Activo = 'Activo';
    case Inactivo = 'Inactivo';

    public function label(): string
    {
        return match ($this) {
            self::PorVerificar => 'Correo sin verificar',
            self::PorAprobar => 'Por aprobar',
            self::Activo => 'Activo',
            self::Inactivo => 'Dado de baja',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PorVerificar => 'bg-slate-100 text-slate-500 ring-slate-300',
            self::PorAprobar => 'bg-dorado/15 text-dorado ring-dorado',
            self::Activo => 'bg-lima/30 text-oscuro ring-lima',
            self::Inactivo => 'bg-guinda/10 text-guinda ring-guinda',
        };
    }

    /**
     * Mensaje para quien escribe bien su contraseña pero aún no puede entrar.
     */
    public function motivoSinAcceso(): ?string
    {
        return match ($this) {
            self::PorVerificar => 'Aún no verificas tu correo. Escribe el código de 6 números que te enviamos para continuar.',
            self::PorAprobar => 'Tu cuenta está esperando la aprobación de un administrador. Te avisaremos por correo cuando esté lista.',
            self::Inactivo => 'Tu cuenta fue dada de baja. Si crees que es un error, comunícate con el administrador.',
            self::Activo => null,
        };
    }
}
