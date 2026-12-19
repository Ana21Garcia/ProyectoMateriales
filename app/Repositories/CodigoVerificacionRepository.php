<?php

namespace App\Repositories;

/**
 * Códigos de 6 dígitos para verificar el correo de una cuenta nueva.
 *
 * Funciona igual que la recuperación de contraseña (vence a los 15 minutos, 5 intentos)
 * y comparte su tabla: una cuenta por verificar no puede pedir recuperación y una activa
 * ya no necesita verificación, así que nunca hay dos códigos para el mismo correo.
 */
class CodigoVerificacionRepository extends CodigoRecuperacionRepository
{
    protected const PREFIJO_INTENTOS = 'codigo-verificacion';
}
