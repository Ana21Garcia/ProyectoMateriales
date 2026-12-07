<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarPerfilRequest;
use App\Http\Requests\CambiarContrasenaRequest;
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

    public function actualizarFoto(Request $request): RedirectResponse
    {
        $request->validateWithBag('foto', [
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.required' => 'Selecciona una imagen.',
            'foto.image' => 'El archivo debe ser una imagen.',
            'foto.mimes' => 'La foto debe ser JPG, PNG o WEBP.',
            'foto.max' => 'La foto no debe pesar más de 2 MB.',
        ]);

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

    public function cerrarSesion(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
