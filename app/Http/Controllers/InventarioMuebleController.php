<?php

namespace App\Http\Controllers;

use App\Models\Mueble;
use App\Models\Usuario;
use Illuminate\View\View;

class InventarioMuebleController extends Controller
{
    public function index(): View
    {
        return view('inventario.muebles', [
            'muebles' => Mueble::query()->with(['area', 'usuario'])->latest('FechReg_Mueble')->latest('Id_Mueble')->paginate(15),
        ]);
    }

    public function personas(): View
    {
        return view('inventario.personas', [
            'personas' => Usuario::query()->with('roles')->where('Estatus', Usuario::ACTIVO)->orderBy('Nombre_Usuario')->paginate(15),
        ]);
    }
}
