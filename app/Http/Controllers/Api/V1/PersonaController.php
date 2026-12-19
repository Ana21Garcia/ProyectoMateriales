<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstatusCuenta;
use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarRolRequest;
use App\Http\Requests\AdministrarCuentaRequest;
use App\Http\Requests\AprobarCuentaRequest;
use App\Http\Requests\DarDeBajaPersonaRequest;
use App\Http\Requests\PersonaRequest;
use App\Http\Resources\PersonaResource;
use App\Notifications\CuentaAprobada;
use App\Notifications\CuentaRechazada;
use App\Repositories\PersonaRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PersonaController extends Controller
{
    public function __construct(private PersonaRepository $personas) {}

    public function index(): AnonymousResourceCollection
    {
        return PersonaResource::collection($this->personas->paginar());
    }

    /**
     * Solicitudes de cuenta que esperan la aprobación de un administrador.
     */
    public function porAprobar(AdministrarCuentaRequest $request): AnonymousResourceCollection
    {
        return PersonaResource::collection($this->personas->pendientesDeAprobacion());
    }

    /**
     * La persona entra después con «¿Olvidaste tu contraseña?»: nunca se envía ni se recibe una contraseña aquí.
     * Solo un administrador puede elegir el rol; si no, queda como resguardante.
     */
    public function store(PersonaRequest $request): JsonResponse
    {
        $usuario = $this->personas->registrar($request->validated(), $request->rol());

        return (new PersonaResource($usuario))
            ->additional(['message' => "{$usuario->nombreCompleto()} quedó registrada como {$usuario->rol()->label()}. Para entrar, debe usar «¿Olvidaste tu contraseña?» con su correo."])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Cambia el rol de una persona (solo administradores).
     */
    public function actualizarRol(ActualizarRolRequest $request, int $persona): PersonaResource
    {
        $usuario = $this->personas->asignarRol($this->personas->findOrFail($persona), $request->rol());

        return (new PersonaResource($usuario))
            ->additional(['message' => "{$usuario->nombreCompleto()} ahora tiene el rol de {$usuario->rol()->label()}."]);
    }

    public function aprobar(AprobarCuentaRequest $request, int $persona): PersonaResource
    {
        $usuario = $this->personas->aprobar($this->personas->findOrFail($persona), $request->rol());
        $mensaje = "La cuenta de {$usuario->nombreCompleto()} quedó aprobada como {$usuario->rol()->label()}.";

        try {
            $usuario->notify(new CuentaAprobada);
        } catch (TransportExceptionInterface $error) {
            report($error);
            $mensaje .= ' No se pudo enviar el correo de aviso; avísale por otro medio.';
        }

        return (new PersonaResource($usuario))->additional(['message' => $mensaje]);
    }

    public function rechazar(AdministrarCuentaRequest $request, int $persona): JsonResponse
    {
        $usuario = $this->personas->findOrFail($persona);

        if (! in_array($usuario->estatusCuenta(), [EstatusCuenta::PorAprobar, EstatusCuenta::PorVerificar], true)) {
            return response()->json(['message' => 'Solo se pueden rechazar solicitudes de cuenta que aún no se aprueban.'], 409);
        }

        $correoVerificado = $usuario->estatusCuenta() === EstatusCuenta::PorAprobar;
        $this->personas->rechazar($usuario);
        $mensaje = "Se rechazó la solicitud de {$usuario->nombreCompleto()}.";

        if (! $correoVerificado) {
            return response()->json(['message' => $mensaje, 'correo_enviado' => false]);
        }

        try {
            Notification::route('mail', $usuario->Correo_Usuario)->notify(new CuentaRechazada($usuario->nombreCompleto()));
        } catch (TransportExceptionInterface $error) {
            report($error);

            return response()->json(['message' => "{$mensaje} No se pudo enviar el correo de aviso.", 'correo_enviado' => false]);
        }

        return response()->json(['message' => "{$mensaje} Le avisamos por correo.", 'correo_enviado' => true]);
    }

    public function darDeBaja(DarDeBajaPersonaRequest $request, int $persona): PersonaResource
    {
        $usuario = $this->personas->darDeBaja($this->personas->findOrFail($persona));

        return (new PersonaResource($usuario))
            ->additional(['message' => "{$usuario->nombreCompleto()} fue dada de baja y ya no puede iniciar sesión."]);
    }

    public function reactivar(AdministrarCuentaRequest $request, int $persona): JsonResponse|PersonaResource
    {
        $usuario = $this->personas->findOrFail($persona);

        if ($usuario->estatusCuenta() !== EstatusCuenta::Inactivo) {
            return response()->json(['message' => 'Solo se puede reactivar a una persona dada de baja.'], 409);
        }

        return (new PersonaResource($this->personas->reactivar($usuario)))
            ->additional(['message' => "{$usuario->nombreCompleto()} se reactivó y ya puede iniciar sesión."]);
    }
}
