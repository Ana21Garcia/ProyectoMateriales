<?php

namespace App\Providers;

use App\Models\User;
use App\Repositories\PerfilRepository;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Usuario actual disponible en la plantilla y en la página de ajustes.
        View::composer(['layouts.app', 'ajustes.index'], function ($view) {
            $view->with('perfilActual', app(PerfilRepository::class)->actual());
        });

        ResetPassword::createUrlUsing(fn (User $usuario, string $token) => route('password.reset', [
            'token' => $token,
            'correo' => $usuario->email,
        ]));

        ResetPassword::toMailUsing(fn (User $usuario, string $token) => (new MailMessage)
            ->subject('Recupera tu contraseña · Recursos Materiales')
            ->greeting("Hola, {$usuario->name}")
            ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta.')
            ->action('Crear nueva contraseña', route('password.reset', ['token' => $token, 'correo' => $usuario->email]))
            ->line('El enlace vence en '.config('auth.passwords.users.expire').' minutos.')
            ->line('Si tú no lo solicitaste, ignora este correo; tu contraseña no cambiará.')
            ->salutation('Departamento de Recursos y Materiales'));
    }
}
