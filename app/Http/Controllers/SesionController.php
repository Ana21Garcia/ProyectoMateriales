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

        return redirect()->intended(route('movimientos.index'));
    }
}
