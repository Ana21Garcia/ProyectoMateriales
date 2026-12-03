<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\Rol;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PersonaController extends Controller
{
    public function index() 
    {
        // Cargamos la relación 'roles' (asumiendo que el modelo Usuario tiene la función)
        $personas = Usuario::with('roles')->latest('Id_Usuario')->paginate(15);
        return view('personas.index', compact('personas'));
    }

    public function create() 
    {
        $roles = Rol::where('Estado_Rol', 'Activo')->get();
        return view('personas.create', compact('roles'));
    }

    public function store(Request $request) 
    {
        $validated = $request->validate([
            'Nombre_Usuario' => 'required|string|max:100',
            'APaterno_Usuario' => 'required|string|max:80',
            'AMaterno_Usuario' => 'nullable|string|max:80',
            'Correo_Usuario' => 'required|email|unique:usuario,Correo_Usuario',
            'Area_Asignacion' => 'nullable|string|max:120',
            'roles' => 'required|array', // El formulario envía un array
            'roles.*' => 'exists:rol,Id_Rol'
        ]);

        // Tomamos el primer rol seleccionado (ya que tu BD guarda 1 solo rol por usuario)
        $idRolSeleccionado = $validated['roles'][0]; 

        $usuario = Usuario::create([
            'Nombre_Usuario' => $validated['Nombre_Usuario'],
            'APaterno_Usuario' => $validated['APaterno_Usuario'],
            'AMaterno_Usuario' => $validated['AMaterno_Usuario'],
            'Correo_Usuario' => $validated['Correo_Usuario'],
            'Contra_Usuario' => Hash::make('12345678'), // Contraseña temporal
            'Area_Asignacion' => $validated['Area_Asignacion'],
            'Estado' => 'Activo',
            'Id_Rol' => $idRolSeleccionado, // Guardamos el rol directo en el usuario
        ]);

        // (Opcional) Si tu tabla 'rol' necesita actualizarse con el Id_Usuario:
        $rol = Rol::find($idRolSeleccionado);
        if ($rol) {
            $rol->Id_Usuario = $usuario->Id_Usuario;
            $rol->save();
        }

        return redirect()->route('personas.index')->with('status', 'Usuario registrado correctamente.');
    }
}