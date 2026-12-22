<?php

namespace App\Http\Controllers;

use App\Http\Requests\IniciarSesionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SesionController extends Controller
{
    public function create(): View
    {
        return view('auth.iniciar-sesion');
    }

    public function store(IniciarSesionRequest $request): RedirectResponse
    {
        $request->autenticar();
        $request->session()->regenerate();

        // Siempre se entra a Inicio (el dashboard), aunque antes se haya intentado abrir otra página.
        $request->session()->forget('url.intended');

        return redirect()->route('inicio');
    }
}
