<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreguntaAyudaRequest;
use App\Repositories\AsistenteRepository;
use Illuminate\Http\JsonResponse;

/**
 * Asistente de ayuda que aparece en todas las pantallas (botón «¿Necesitas ayuda?»).
 */
class AyudaController extends Controller
{
    public function preguntar(PreguntaAyudaRequest $request, AsistenteRepository $asistente): JsonResponse
    {
        return response()->json($asistente->responder($request->validated('pregunta')));
    }
}
