<?php

namespace App\Notifications;

use App\Notifications\Concerns\CorreoDelSistema;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso a la persona de que un administrador rechazó su solicitud de cuenta.
 * La cuenta ya se borró, así que se envía directo a su correo con el nombre que registró.
 */
class CuentaRechazada extends Notification
{
    use CorreoDelSistema;

    public function __construct(public string $nombreCompleto) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->correoDelSistema('Tu solicitud de cuenta no fue aprobada', [
            'titulo' => 'Tu solicitud no fue aprobada',
            'saludo' => "Hola, {$this->nombreCompleto}",
            'parrafos' => [
                'Un administrador revisó tu solicitud para crear una cuenta en el sistema de inventario de Recursos Materiales y no fue aprobada, por lo que no podrás iniciar sesión con este correo.',
                'Si crees que se trata de un error, comunícate con el Departamento de Recursos y Materiales. Después podrás volver a solicitar tu cuenta.',
            ],
            'boton' => ['texto' => 'Volver a solicitar mi cuenta', 'url' => $this->enlace('registro.create')],
            'nota' => 'Si tú no solicitaste esta cuenta, ignora este correo: no se creó ninguna cuenta.',
        ]);
    }
}
