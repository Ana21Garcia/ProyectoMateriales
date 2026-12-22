<?php

namespace App\Notifications;

use App\Models\Usuario;
use App\Notifications\Concerns\CorreoDelSistema;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso a los administradores: una persona verificó su correo y espera que aprueben su cuenta.
 */
class CuentaPorAprobar extends Notification
{
    use CorreoDelSistema;

    public function __construct(public Usuario $solicitante) {}

    /**
     * @return list<string>
     */
    public function via(Usuario $administrador): array
    {
        return ['mail'];
    }

    public function toMail(Usuario $administrador): MailMessage
    {
        return $this->correoDelSistema("Cuenta pendiente por aprobar: {$this->solicitante->nombreCompleto()}", [
            'titulo' => 'Hay una cuenta por aprobar',
            'saludo' => "Hola, {$administrador->nombreCompleto()}",
            'parrafos' => [
                'Una persona creó su cuenta en el sistema de inventario y ya verificó su correo. Está esperando que un administrador la apruebe y le asigne su rol:',
            ],
            'detalles' => array_filter([
                'Nombre' => $this->solicitante->nombreCompleto(),
                'Correo' => $this->solicitante->Correo_Usuario,
                'Área' => $this->solicitante->Area_adscripcion,
            ]),
            'boton' => ['texto' => 'Revisar en Personas', 'url' => $this->enlace('personas.index')],
            'cierre' => [
                'Hasta que la apruebes, la persona no podrá iniciar sesión.',
            ],
            'nota' => 'Si no reconoces a esta persona, puedes rechazar la solicitud desde la misma pantalla.',
        ]);
    }
}
