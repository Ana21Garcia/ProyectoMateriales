<?php

namespace App\Notifications;

use App\Models\Usuario;
use App\Notifications\Concerns\CorreoDelSistema;
use App\Repositories\CodigoRecuperacionRepository;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Correo con el código de 6 dígitos para cambiar la contraseña.
 */
class CodigoRecuperacion extends Notification
{
    use CorreoDelSistema;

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
        return $this->correoDelSistema(self::ASUNTO, [
            'titulo' => 'Cambia tu contraseña',
            'saludo' => "Hola, {$usuario->nombreCompleto()}",
            'parrafos' => [
                'Recibimos una solicitud para cambiar la contraseña de tu cuenta del sistema de inventario. Escribe este código en la pantalla de recuperación:',
            ],
            'codigo' => $this->codigo,
            'vigencia' => 'El código vence en '.CodigoRecuperacionRepository::MINUTOS_VIGENCIA.' minutos y solo se puede usar una vez.',
            'cierre' => [
                'Si no lo solicitaste, ignora este correo: tu contraseña no cambiará.',
            ],
            'nota' => 'Por seguridad, no compartas este código con nadie.',
        ]);
    }
}
