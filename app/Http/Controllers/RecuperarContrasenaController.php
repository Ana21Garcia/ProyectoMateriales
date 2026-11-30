<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestablecerContrasenaRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RecuperarContrasenaController extends Controller
{
    public function solicitar(): View
    {
        return view('auth.olvide-contrasena');
    }

    /**
     * Envía el enlace de recuperación. La respuesta es la misma exista o no el
     * correo, para no revelar qué cuentas están registradas.
     */
    public function enviarEnlace(Request $request): RedirectResponse
    {
        $request->validate([
            'correo' => ['required', 'string', 'email'],
        ], [
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo electrónico válido.',
        ]);

        $estado = Password::sendResetLink(['email' => $request->string('correo')->lower()->toString()]);

        if ($estado === Password::RESET_THROTTLED) {
            return back()->withInput()->withErrors([
                'correo' => 'Ya enviamos un enlace hace poco. Espera un minuto antes de pedir otro.',
            ]);
        }

        return back()->with('status', 'Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña. Revisa tu bandeja de entrada.');
    }

    public function mostrarRestablecer(Request $request, string $token): View
    {
        return view('auth.restablecer-contrasena', [
            'token' => $token,
            'correo' => $request->query('correo', ''),
        ]);
    }

    public function restablecer(RestablecerContrasenaRequest $request): RedirectResponse
    {
        $estado = Password::reset(
            [
                'email' => $request->string('correo')->lower()->toString(),
                'password' => $request->validated('contrasena'),
                'password_confirmation' => $request->input('contrasena_confirmation'),
                'token' => $request->validated('token'),
            ],
            function (User $usuario, string $contrasena) {
                $usuario->forceFill([
                    'password' => $contrasena,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($usuario));
            },
        );

        if ($estado !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('correo'))->withErrors([
                'correo' => 'El enlace no es válido o ya expiró. Solicita uno nuevo.',
            ]);
        }

        return redirect()->route('login')->with('status', 'Tu contraseña se restableció. Ya puedes iniciar sesión.');
    }
}
