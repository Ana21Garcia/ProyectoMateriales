<?php

namespace App\Notifications;

use App\Models\Usuario;
use App\Notifications\Concerns\CorreoDelSistema;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso a la persona de que un administrador aprobó su cuenta: ya puede iniciar sesión.
 */
class CuentaAprobada extends Notification
{
    use CorreoDelSistema;

    /**
     * @return list<string>
     */
    public function via(Usuario $usuario): array
    {
        return ['mail'];
    }

    public function toMail(Usuario $usuario): MailMessage
    {
        $rol = $usuario->rol();

        return $this->correoDelSistema('Tu cuenta del sistema de inventario fue aprobada', [
            'titulo' => 'Tu cuenta fue aprobada',
            'saludo' => "Hola, {$usuario->nombreCompleto()}",
            'parrafos' => [
                '¡Buenas noticias! Un administrador revisó tu solicitud y aprobó tu cuenta. Ya puedes iniciar sesión con tu correo y la contraseña que creaste.',
            ],
            'detalles' => [
                'Correo' => $usuario->Correo_Usuario,
                'Rol asignado' => $rol->label(),
            ],
            'boton' => ['texto' => 'Iniciar sesión', 'url' => $this->enlace('login')],
            'cierre' => [
                "Con tu rol podrás: {$rol->descripcion()}",
                'Si olvidas tu contraseña, usa «¿Olvidaste tu contraseña?» en la pantalla de inicio de sesión.',
            ],
            'nota' => 'Si tú no solicitaste esta cuenta, avisa al Departamento de Recursos y Materiales.',
        ]);
    }
}
