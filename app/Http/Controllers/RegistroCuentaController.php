<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrarCuentaRequest;
use App\Http\Requests\VerificarCuentaRequest;
use App\Models\Usuario;
use App\Notifications\CodigoVerificacionCuenta;
use App\Notifications\CuentaPorAprobar;
use App\Repositories\CodigoVerificacionRepository;
use App\Repositories\PersonaRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeExceptionInterface;

/**
 * «Crear cuenta»: la persona se registra con su correo electrónico, lo verifica con un
 * código de 6 dígitos y espera a que un administrador apruebe su cuenta y le asigne su rol.
 */
class RegistroCuentaController extends Controller
{
    private const SESION_CORREO = 'registro.correo';

    public function __construct(
        private PersonaRepository $personas,
        private CodigoVerificacionRepository $codigos,
    ) {}

    public function create(): View
    {
        return view('auth.crear-cuenta');
    }

    public function store(RegistrarCuentaRequest $request): RedirectResponse
    {
        $usuario = $this->personas->solicitarCuenta($request->validated());
        $request->session()->put(self::SESION_CORREO, $usuario->Correo_Usuario);

        if (! $this->enviarCodigo($usuario)) {
            return redirect()->route('registro.verificar')->withErrors([
                'codigo' => 'Tu solicitud quedó guardada, pero no pudimos enviar el código. Usa «Enviar otro código» en unos minutos.',
            ]);
        }

        return redirect()
            ->route('registro.verificar')
            ->with('status', "Te enviamos un código de 6 números a {$usuario->Correo_Usuario}. Revisa tu bandeja de entrada (y la carpeta de spam).");
    }

    public function mostrarVerificacion(Request $request): View
    {
        return view('auth.verificar-cuenta', [
            'correo' => $request->session()->get(self::SESION_CORREO, ''),
        ]);
    }

    /**
     * Código correcto: la cuenta pasa a «Por aprobar» y se avisa a los administradores.
     */
    public function verificar(VerificarCuentaRequest $request): RedirectResponse
    {
        $correo = $request->validated('correo');

        if ($this->codigos->intentosAgotados($correo)) {
            return $this->errorDeCodigo('Hiciste demasiados intentos con este código. Pide uno nuevo con «Enviar otro código».');
        }

        $usuario = $this->personas->porVerificar($correo);

        if (! $usuario || ! $this->codigos->esValido($correo, $request->validated('codigo'))) {
            $restantes = $this->codigos->registrarIntentoFallido($correo);

            return $this->errorDeCodigo($restantes > 0
                ? "El código no es correcto o ya venció. Te quedan {$restantes} intento(s)."
                : 'Hiciste demasiados intentos con este código. Pide uno nuevo con «Enviar otro código».');
        }

        $this->personas->marcarCorreoVerificado($usuario);
        $this->codigos->eliminar($correo);
        $this->codigos->limpiarIntentos($correo);
        $request->session()->forget(self::SESION_CORREO);

        $this->avisarAdministradores($usuario);

        return redirect()->route('login')->with('status', 'Tu correo quedó verificado. Un administrador revisará tu cuenta y te avisaremos por correo cuando esté aprobada; hasta entonces no podrás iniciar sesión.');
    }

    /**
     * Envía un código nuevo. La respuesta es la misma aunque el correo no tenga una
     * solicitud pendiente, para no revelar qué correos están registrados.
     */
    public function reenviar(Request $request): RedirectResponse
    {
        $correo = mb_strtolower(trim((string) $request->validate(
            ['correo' => ['required', 'email', 'max:120']],
            ['correo.required' => 'Escribe el correo con el que creaste tu cuenta.', 'correo.email' => 'Escribe un correo válido.'],
        )['correo']));

        if ($this->codigos->enviadoRecientemente($correo)) {
            return back()->withInput()->withErrors(['codigo' => 'Ya enviamos un código hace poco. Espera un minuto antes de pedir otro.']);
        }

        $usuario = $this->personas->porVerificar($correo);

        if ($usuario && ! $this->enviarCodigo($usuario)) {
            return back()->withInput()->withErrors(['codigo' => 'No pudimos enviar el correo en este momento. Intenta de nuevo en unos minutos.']);
        }

        $request->session()->put(self::SESION_CORREO, $correo);

        return redirect()->route('registro.verificar')->with('status', 'Si tu solicitud está pendiente de verificar, te enviamos un código nuevo.');
    }

    private function enviarCodigo(Usuario $usuario): bool
    {
        try {
            $usuario->notify(new CodigoVerificacionCuenta($this->codigos->generar($usuario->Correo_Usuario)));
        } catch (TransportExceptionInterface|MimeExceptionInterface $error) {
            report($error);
            $this->codigos->eliminar($usuario->Correo_Usuario);

            return false;
        }

        return true;
    }

    /**
     * Si el correo de aviso falla, la solicitud igual aparece en Personas › «Cuentas por aprobar».
     */
    private function avisarAdministradores(Usuario $usuario): void
    {
        try {
            Notification::send($this->personas->administradoresActivos(), new CuentaPorAprobar($usuario));
        } catch (TransportExceptionInterface|MimeExceptionInterface $error) {
            report($error);
        }
    }

    private function errorDeCodigo(string $mensaje): RedirectResponse
    {
        return back()->withInput(request()->only('correo'))->withErrors(['codigo' => $mensaje]);
    }
}
