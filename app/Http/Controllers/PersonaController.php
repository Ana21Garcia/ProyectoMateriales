<?php

namespace App\Http\Controllers;

use App\Enums\RolUsuario;
use App\Http\Requests\PersonaRequest;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PersonaController extends Controller
{
    public function index(): View
    {
        return view('personas.index', [
            'personas' => Usuario::query()->with('roles')->latest('Id_Usuario')->paginate(config('app.por_pagina')),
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
        $datos = $request->validated();

        $usuario = DB::transaction(function () use ($datos) {
            $usuario = Usuario::query()->create([
                'Nombre_Usuario' => $datos['nombre_usuario'],
                'APaterno_Usuario' => $datos['apaterno_usuario'],
                'AMaterno_Responsable' => $datos['amaterno_responsable'] ?? null,
                'Correo_Usuario' => $datos['correo_usuario'],
                'Contra_Usuario' => Str::password(32),
                'Area_adscripcion' => $datos['area_adscripcion'] ?? null,
                'Estatus' => Usuario::ACTIVO,
            ]);

            $usuario->roles()->createMany(
                collect($datos['roles'])->unique()->map(fn (string $rol) => ['Nombre_Rol' => $rol, 'Estado_Rol' => 'Activo'])->all()
            );

            return $usuario;
        });

        return redirect()
            ->route('personas.index')
            ->with('status', "{$usuario->nombreCompleto()} quedó registrada. Para entrar, debe usar «¿Olvidaste tu contraseña?» con su correo.");
    }
}
