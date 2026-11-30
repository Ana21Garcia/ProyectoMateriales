<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestablecerContrasenaRequest;
use App\Models\Usuario;
use App\Notifications\CodigoRecuperacion;
use App\Repositories\CodigoRecuperacionRepository;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeExceptionInterface;

/**
 * Recuperación de contraseña con un código de 6 dígitos enviado por correo.
 */
class RecuperarContrasenaController extends Controller
{
    private const SESION_CORREO = 'recuperacion.correo';

    public function __construct(private CodigoRecuperacionRepository $codigos) {}

    public function solicitar(): View
    {
        return view('auth.olvide-contrasena');
    }

    /**
     * Envía el código. La respuesta es la misma exista o no el correo, para
     * no revelar qué cuentas están registradas.
     */
    public function enviarCodigo(Request $request): RedirectResponse
    {
        $request->validate([
            'correo' => ['required', 'string', 'email'],
        ], [
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo electrónico válido.',
        ]);

        $correo = $request->string('correo')->lower()->toString();

        if ($this->codigos->enviadoRecientemente($correo)) {
            return back()->withInput()->withErrors([
                'correo' => 'Ya enviamos un código hace poco. Espera un minuto antes de pedir otro.',
            ]);
        }

        $usuario = Usuario::query()
            ->where('Correo_Usuario', $correo)
            ->where('Estatus', Usuario::ACTIVO)
            ->first();

        if ($usuario) {
            try {
                $usuario->notify(new CodigoRecuperacion($this->codigos->generar($correo)));
            } catch (TransportExceptionInterface|MimeExceptionInterface $error) {
                report($error);
                $this->codigos->eliminar($correo);

                return back()->withInput()->withErrors([
                    'correo' => 'No pudimos enviar el correo en este momento. Intenta de nuevo en unos minutos o avisa al administrador.',
                ]);
            }
        }

        $request->session()->put(self::SESION_CORREO, $correo);

        return redirect()
            ->route('password.reset')
            ->with('status', 'Si el correo está registrado, te enviamos un código de 6 números. Revisa tu bandeja de entrada (y la carpeta de spam).');
    }

    public function mostrarRestablecer(Request $request): View
    {
        return view('auth.restablecer-contrasena', [
            'correo' => $request->session()->get(self::SESION_CORREO, ''),
        ]);
    }

    public function restablecer(RestablecerContrasenaRequest $request): RedirectResponse
    {
        $correo = $request->string('correo')->lower()->toString();

        if ($this->codigos->intentosAgotados($correo)) {
            return $this->errorDeCodigo('Hiciste demasiados intentos con este código. Solicita uno nuevo.');
        }

        $usuario = Usuario::query()
            ->where('Correo_Usuario', $correo)
            ->where('Estatus', Usuario::ACTIVO)
            ->first();

        if (! $usuario || ! $this->codigos->esValido($correo, $request->validated('codigo'))) {
            $restantes = $this->codigos->registrarIntentoFallido($correo);

            return $this->errorDeCodigo($restantes > 0
                ? "El código no es correcto o ya venció. Te quedan {$restantes} intento(s)."
                : 'Hiciste demasiados intentos con este código. Solicita uno nuevo.');
        }

        $usuario->forceFill(['Contra_Usuario' => $request->validated('contrasena')])->save();
        $this->codigos->eliminar($correo);
        $this->codigos->limpiarIntentos($correo);
        $request->session()->forget(self::SESION_CORREO);

        event(new PasswordReset($usuario));

        return redirect()->route('login')->with('status', 'Tu contraseña se cambió correctamente. Ya puedes iniciar sesión.');
    }

    private function errorDeCodigo(string $mensaje): RedirectResponse
    {
        return back()->withInput(request()->only('correo'))->withErrors(['codigo' => $mensaje]);
    }
}
