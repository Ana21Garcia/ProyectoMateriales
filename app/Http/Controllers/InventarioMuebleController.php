<?php

namespace App\Http\Controllers;

use App\Models\Mueble;
use App\Models\Usuario;
use Illuminate\Http\Request;

class InventarioMuebleController extends Controller
{
    // Para el botón "Productos (Muebles)"
    public function index(Request $request)
    {
        $muebles = Mueble::with(['area', 'usuario'])->latest('FechReg_Mueble')->paginate(15);
        return view('inventario.muebles', compact('muebles'));
    }

    // Para el botón "Directorio de Personas"
        public function personas()
    {
        // Cambiamos 'Estado' por 'Estatus' para que coincida con tu BD
        $personas = Usuario::with('roles')->where('Estatus', 'Activo')->paginate(15);
        return view('inventario.personas', compact('personas'));
    }
}