<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarPerfilRequest;
use App\Http\Requests\CambiarContrasenaRequest;
use App\Http\Requests\FotoPerfilRequest;
use App\Http\Requests\TamanoLetraRequest;
use App\Http\Resources\PersonaResumenResource;
use App\Repositories\PerfilRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Perfil de la persona con la sesión iniciada (página de ajustes).
 */
class PerfilController extends Controller
{
    public function __construct(private PerfilRepository $perfil) {}

    public function show(Request $request): JsonResponse
    {
        $actual = $this->perfil->actual();
        $resumen = $this->perfil->resumen();

        return response()->json(['data' => [
            ...(new PersonaResumenResource($actual))->toArray($request),
            'nombre' => $actual->nombre_usuario,
            'apellido_paterno' => $actual->apaterno_usuario,
            'apellido_materno' => $actual->amaterno_responsable,
            'iniciales' => $actual->iniciales,
            'foto_url' => $actual->foto_url,
            'roles' => $resumen['roles']->values(),
            'rol' => $request->user()->rol()->value,
            'tamano_letra' => $request->user()->tamanoLetra()->value,
            'totales' => $resumen['totales'],
            'pendientes' => [
                'movimientos' => $resumen['pendientes']['total_movimientos'],
                'ingresos' => $resumen['pendientes']['total_ingresos'],
            ],
        ]]);
    }

    public function update(ActualizarPerfilRequest $request): JsonResponse
    {
        $this->perfil->actualizarDatos($request->datos());

        return $this->conMensaje($request, 'Tus datos se actualizaron. Si cambiaste tu correo, úsalo la próxima vez que inicies sesión.');
    }

    public function actualizarContrasena(CambiarContrasenaRequest $request): JsonResponse
    {
        $this->perfil->cambiarContrasena($request->validated('contrasena'));

        return response()->json(['message' => 'Contraseña actualizada correctamente.']);
    }

    public function actualizarTamanoLetra(TamanoLetraRequest $request): JsonResponse
    {
        $this->perfil->cambiarTamanoLetra($request->tamano());
        $request->user()->refresh();

        return $this->conMensaje($request, "Tamaño de letra: {$request->tamano()->label()}.");
    }

    /**
     * Se envía como multipart/form-data; la foto se guarda en el disco privado.
     */
    public function actualizarFoto(FotoPerfilRequest $request): JsonResponse
    {
        $ruta = $request->file('foto')->store($this->perfil->carpetaFotos(), $this->perfil->disco());
        $this->perfil->cambiarFoto($ruta);

        return $this->conMensaje($request, 'Foto de perfil actualizada.');
    }

    public function eliminarFoto(Request $request): JsonResponse
    {
        $this->perfil->quitarFoto();

        return $this->conMensaje($request, 'Foto de perfil eliminada.');
    }

    private function conMensaje(Request $request, string $mensaje): JsonResponse
    {
        $respuesta = $this->show($request);

        return $respuesta->setData([...$respuesta->getData(true), 'message' => $mensaje]);
    }
}
