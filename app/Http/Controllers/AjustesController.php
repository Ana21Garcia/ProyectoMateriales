<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarPerfilRequest;
use App\Http\Requests\CambiarContrasenaRequest;
use App\Http\Requests\FotoPerfilRequest;
use App\Http\Requests\TamanoLetraRequest;
use App\Repositories\PerfilRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AjustesController extends Controller
{
    public function __construct(private PerfilRepository $perfil) {}

    /**
     * Perfil: información de la cuenta, resumen, pendientes, comentarios y actividad.
     */
    public function index(): View
    {
        return view('ajustes.index', $this->perfil->resumen());
    }

    /**
     * Página aparte para editar foto, datos de inicio de sesión y contraseña.
     */
    public function editar(): View
    {
        return view('ajustes.editar');
    }

    public function actualizarPerfil(ActualizarPerfilRequest $request): RedirectResponse
    {
        $this->perfil->actualizarDatos($request->datos());

        return redirect()->route('ajustes.editar')->with('status', 'Tus datos se actualizaron. Si cambiaste tu correo, úsalo la próxima vez que inicies sesión.');
    }

    public function verFoto(): StreamedResponse
    {
        return $this->perfil->respuestaFoto() ?? abort(404);
    }

    public function actualizarFoto(FotoPerfilRequest $request): RedirectResponse
    {
        $ruta = $request->file('foto')->store($this->perfil->carpetaFotos(), $this->perfil->disco());
        $this->perfil->cambiarFoto($ruta);

        return redirect()->route('ajustes.editar')->with('status', 'Foto de perfil actualizada.');
    }

    public function eliminarFoto(): RedirectResponse
    {
        $this->perfil->quitarFoto();

        return redirect()->route('ajustes.editar')->with('status', 'Foto de perfil eliminada.');
    }

    public function actualizarContrasena(CambiarContrasenaRequest $request): RedirectResponse
    {
        $this->perfil->cambiarContrasena($request->validated('contrasena'));

        return redirect()->route('ajustes.editar')->with('status', 'Contraseña actualizada correctamente.');
    }

    /**
     * Tamaño de letra de todo el sistema para esta persona (se guarda en su cuenta).
     */
    public function actualizarTamanoLetra(TamanoLetraRequest $request): RedirectResponse
    {
        $this->perfil->cambiarTamanoLetra($request->tamano());

        return redirect()->route('ajustes.editar')->with('status', "Tamaño de letra: {$request->tamano()->label()}.");
    }

    public function cerrarSesion(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
