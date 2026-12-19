<?php

namespace App\Notifications;

use App\Models\Usuario;
use App\Notifications\Concerns\CorreoDelSistema;
use App\Repositories\CodigoVerificacionRepository;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Correo con el código de 6 dígitos para verificar el correo de una cuenta nueva.
 */
class CodigoVerificacionCuenta extends Notification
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
            'escudo' => false,
            'titulo' => 'Confirma tu correo electrónico',
            'saludo' => "Hola, {$usuario->nombreCompleto()}",
            'parrafos' => [
                'Recibimos una solicitud para crear tu cuenta en el sistema de inventario de Recursos Materiales. Escribe este código en el sistema para verificar tu correo:',
            ],
            'codigo' => $this->codigo,
            'vigencia' => 'El código vence en '.CodigoVerificacionRepository::MINUTOS_VIGENCIA.' minutos y solo se puede usar una vez.',
            'cierre' => [
                'Después de verificarlo, un administrador revisará tu solicitud y te avisaremos por este medio cuando tu cuenta esté aprobada.',
                'Si no solicitaste esta cuenta, ignora este correo: no se activará ninguna cuenta.',
            ],
            'nota' => 'Por seguridad, no compartas este código con nadie.',
        ]);
    }
}
