<?php

namespace App\Notifications;

use App\Models\Usuario;
use App\Repositories\CodigoRecuperacionRepository;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * Correo con el código de 6 dígitos para cambiar la contraseña.
 */
class CodigoRecuperacion extends Notification
{
    public function __construct(public string $codigo) {}

    /**
     * @return list<string>
     */
    public function via(Usuario $usuario): array
    {
        return ['mail'];
    }

    public function toMail(Usuario $usuario): MailMessage
    {
        return (new MailMessage)
            ->subject("Tu código para cambiar la contraseña: {$this->codigo}")
            ->greeting("Hola, {$usuario->Nombre_Usuario}")
            ->line('Recibimos una solicitud para cambiar la contraseña de tu cuenta del sistema de inventario. Escribe este código en la pantalla de recuperación:')
            ->line(new HtmlString(
                '<p style="margin: 24px 0; text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 10px; color: #1f364a;">'.e($this->codigo).'</p>'
            ))
            ->line('El código vence en '.CodigoRecuperacionRepository::MINUTOS_VIGENCIA.' minutos y solo se puede usar una vez.')
            ->line('Si tú no lo solicitaste, ignora este correo: tu contraseña no cambiará. Nunca compartas este código con nadie.')
            ->salutation(new HtmlString('Departamento de Recursos y Materiales'));
    }
}
