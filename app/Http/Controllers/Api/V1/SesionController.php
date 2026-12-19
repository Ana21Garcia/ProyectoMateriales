<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\IniciarSesionRequest;
use App\Http\Resources\PersonaResumenResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Inicio y cierre de sesión. La API usa la misma sesión (cookie) que las vistas,
 * con su token CSRF; no se entregan tokens que se puedan copiar a otro equipo.
 */
class SesionController extends Controller
{
    public function store(IniciarSesionRequest $request): JsonResponse
    {
        $request->autenticar();
        $request->session()->regenerate();

        return response()->json([
            'data' => new PersonaResumenResource($request->user()),
            'csrf_token' => $request->session()->token(),
            'message' => 'Sesión iniciada.',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'csrf_token' => $request->session()->token(),
            'message' => 'Sesión cerrada.',
        ]);
    }
}
