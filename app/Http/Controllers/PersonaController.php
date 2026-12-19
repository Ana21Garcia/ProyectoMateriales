<?php

namespace App\Http\Controllers;

use App\Enums\EstatusCuenta;
use App\Enums\RolUsuario;
use App\Http\Requests\ActualizarRolRequest;
use App\Http\Requests\AdministrarCuentaRequest;
use App\Http\Requests\AprobarCuentaRequest;
use App\Http\Requests\DarDeBajaPersonaRequest;
use App\Http\Requests\PersonaRequest;
use App\Notifications\CuentaAprobada;
use App\Notifications\CuentaRechazada;
use App\Repositories\PersonaRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PersonaController extends Controller
{
    public function __construct(private PersonaRepository $personas) {}

    public function index(): View
    {
        return view('personas.index', [
            'personas' => $this->personas->paginar(),
            'porAprobar' => Gate::allows('administrar-roles') ? $this->personas->pendientesDeAprobacion() : collect(),
            'roles' => RolUsuario::cases(),
        ]);
    }

    public function create(): View
    {
        return view('personas.create', [
            'roles' => RolUsuario::cases(),
        ]);
    }

    /**
     * Registra a la persona con una contraseña aleatoria: para entrar usa
     * «¿Olvidaste tu contraseña?» y define la suya con el código que le llega al correo.
     */
    public function store(PersonaRequest $request): RedirectResponse
    {
        $usuario = $this->personas->registrar($request->validated(), $request->rol());

        return redirect()
            ->route('personas.index')
            ->with('status', "{$usuario->nombreCompleto()} quedó registrada como {$usuario->rol()->label()}. Para entrar, debe usar «¿Olvidaste tu contraseña?» con su correo.");
    }

    /**
     * Cambia el rol de una persona (solo administradores).
     */
    public function actualizarRol(ActualizarRolRequest $request, int $persona): RedirectResponse
    {
        $usuario = $this->personas->asignarRol($this->personas->findOrFail($persona), $request->rol());

        return redirect()
            ->route('personas.index')
            ->with('status', "{$usuario->nombreCompleto()} ahora tiene el rol de {$usuario->rol()->label()}.");
    }

    /**
     * Aprueba una cuenta creada desde «Crear cuenta» y le avisa a la persona por correo.
     */
    public function aprobar(AprobarCuentaRequest $request, int $persona): RedirectResponse
    {
        $usuario = $this->personas->aprobar($this->personas->findOrFail($persona), $request->rol());
        $mensaje = "La cuenta de {$usuario->nombreCompleto()} quedó aprobada como {$usuario->rol()->label()}.";

        try {
            $usuario->notify(new CuentaAprobada);
        } catch (TransportExceptionInterface $error) {
            report($error);

            return redirect()->route($this->rutaTrasRevisar($request))
                ->with('status', $mensaje)
                ->with('error', 'No se pudo enviar el correo de aviso. La persona ya puede iniciar sesión; avísale por otro medio.');
        }

        return redirect()->route($this->rutaTrasRevisar($request))->with('status', "{$mensaje} Le avisamos por correo.");
    }

    /**
     * Rechaza una solicitud de cuenta: se borra y el correo puede volver a solicitarla.
     */
    public function rechazar(AdministrarCuentaRequest $request, int $persona): RedirectResponse
    {
        $usuario = $this->personas->findOrFail($persona);

        if (! in_array($usuario->estatusCuenta(), [EstatusCuenta::PorAprobar, EstatusCuenta::PorVerificar], true)) {
            return back()->with('error', 'Solo se pueden rechazar solicitudes de cuenta que aún no se aprueban.');
        }

        $correoVerificado = $usuario->estatusCuenta() === EstatusCuenta::PorAprobar;
        $this->personas->rechazar($usuario);
        $mensaje = "Se rechazó la solicitud de {$usuario->nombreCompleto()}.";

        if (! $correoVerificado) {
            return redirect()->route($this->rutaTrasRevisar($request))->with('status', $mensaje);
        }

        try {
            Notification::route('mail', $usuario->Correo_Usuario)->notify(new CuentaRechazada($usuario->nombreCompleto()));
        } catch (TransportExceptionInterface $error) {
            report($error);

            return redirect()->route($this->rutaTrasRevisar($request))
                ->with('status', $mensaje)
                ->with('error', 'No se pudo enviar el correo de aviso. Avísale a la persona por otro medio.');
        }

        return redirect()->route($this->rutaTrasRevisar($request))->with('status', "{$mensaje} Le avisamos por correo.");
    }

    /**
     * Da de baja a la persona: ya no puede iniciar sesión (su historial se conserva).
     */
    public function darDeBaja(DarDeBajaPersonaRequest $request, int $persona): RedirectResponse
    {
        $usuario = $this->personas->darDeBaja($this->personas->findOrFail($persona));

        return redirect()->route('personas.index')->with('status', "{$usuario->nombreCompleto()} fue dada de baja y ya no puede iniciar sesión.");
    }

    public function reactivar(AdministrarCuentaRequest $request, int $persona): RedirectResponse
    {
        $usuario = $this->personas->findOrFail($persona);

        if ($usuario->estatusCuenta() !== EstatusCuenta::Inactivo) {
            return back()->with('error', 'Solo se puede reactivar a una persona dada de baja.');
        }

        $this->personas->reactivar($usuario);

        return redirect()->route('personas.index')->with('status', "{$usuario->nombreCompleto()} se reactivó y ya puede iniciar sesión.");
    }

    /**
     * Al aprobar o rechazar desde Inicio se regresa a Inicio; desde Personas, a Personas.
     */
    private function rutaTrasRevisar(Request $request): string
    {
        return $request->input('volver') === 'inicio' ? 'inicio' : 'personas.index';
    }
}
