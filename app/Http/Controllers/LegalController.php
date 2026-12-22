<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Aviso de privacidad (con la política de seguridad y de cookies) y Términos y condiciones.
 * Se aceptan una sola vez, al crear la cuenta (RegistrarCuentaRequest).
 */
class LegalController extends Controller
{
    public function privacidad(): View
    {
        return view('legal.privacidad');
    }

    public function terminos(): View
    {
        return view('legal.terminos');
    }
}
