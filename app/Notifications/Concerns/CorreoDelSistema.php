<?php

namespace App\Notifications\Concerns;

use Illuminate\Notifications\Messages\MailMessage;

/**
 * Correos con el diseño institucional del sistema (vistas emails/cuenta y emails/cuenta-texto).
 */
trait CorreoDelSistema
{
    /**
     * Asunto de los correos con código: el código no se muestra en la bandeja de entrada.
     */
    protected const ASUNTO = 'Sistema de inventario · Recursos Materiales';

    /**
     * @param  array{escudo?: bool, titulo: string, saludo: string, parrafos?: list<string>, codigo?: ?string, vigencia?: ?string, detalles?: array<string, string>, boton?: ?array{texto: string, url: string}, cierre?: list<string>, nota?: ?string}  $datos
     */
    protected function correoDelSistema(string $asunto, array $datos): MailMessage
    {
        return (new MailMessage)
            ->subject($asunto)
            ->view(['emails.cuenta', 'emails.cuenta-texto'], [
                'escudo' => true,
                'parrafos' => [],
                'codigo' => null,
                'vigencia' => null,
                'detalles' => [],
                'boton' => null,
                'cierre' => [],
                'nota' => null,
                ...$datos,
            ]);
    }

    /**
     * Enlace para el correo con la dirección de APP_URL (por ejemplo http://192.168.1.94:8000),
     * no con la de quien lo envía: si el administrador aprueba desde «localhost», el enlace
     * debe abrir también desde un teléfono u otra computadora de la red.
     *
     * @param  array<string, mixed>  $parametros
     */
    protected function enlace(string $ruta, array $parametros = []): string
    {
        return rtrim((string) config('app.url'), '/').route($ruta, $parametros, false);
    }
}
