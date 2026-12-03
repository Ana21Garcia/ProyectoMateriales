<?php

namespace App\Http\Controllers;

use App\Models\Ingreso;
use App\Models\Mueble;
use App\Models\Usuario;
use Illuminate\Http\Request;
use App\Enums\EstadoIngreso;
use Illuminate\Support\Carbon;

class IngresoProductoController extends Controller
{
    public function index()
    {
        $ingresos = Ingreso::with(['usuario', 'mueble'])->latest('Fech_Ingreso')->paginate(15);
        return view('ingresos.index', compact('ingresos'));
    }

    public function create()
    {
        $usuarios = Usuario::where('Estado', 'Activo')->orderBy('Nombre_Usuario')->get();
        return view('ingresos.create', compact('usuarios'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'Nombre_Mueble' => 'required|string|max:120',
            'Codigo_Mueble' => 'required|string|max:100|unique:mueble,Codigo_Mueble',
            'Descripcion_Mueble' => 'nullable|string|max:255',
            'Categoria' => 'required|string|max:80',
            'Fech_Ingreso' => 'required|date',
            'Precio' => 'nullable|numeric',
            'Id_Usuario' => 'required|exists:usuario,Id_Usuario',
        ]);

        $mueble = Mueble::create([
            'Id_Mueble' => 'MUE-' . time(),
            'Nombre_Mueble' => $validated['Nombre_Mueble'],
            'Codigo_Mueble' => $validated['Codigo_Mueble'],
            'Descripcion_Mueble' => $validated['Descripcion_Mueble'] ?? null,
            'Categoria' => $validated['Categoria'],
            'FechReg_Mueble' => Carbon::now(),
            'Estado_Mueble' => 'En Revisión',
            'Id_Usuario' => $validated['Id_Usuario'],
            'Id_Area' => 1, // Ajusta esto si es requerido en tu BD
        ]);

        Ingreso::create([
            'Id_Ingreso' => 'ING-' . time(),
            'Fech_Ingreso' => $validated['Fech_Ingreso'],
            'Precio' => $validated['Precio'] ?? 0,
            'Cantidad_Ingreso' => 1,
            'Procedencia_Ingreso' => 'Alta Nueva',
            'Estado' => 'Activo',
            'Id_Usuario' => $validated['Id_Usuario'],
            'Id_Mueble' => $mueble->Id_Mueble,
        ]);

        return redirect()->route('ingresos.index')->with('status', 'Ingreso registrado.');
    }

    // Método show (Obligatorio para Route::resource)
    public function show($id)
    {
        $ingreso = Ingreso::with(['usuario', 'mueble'])->findOrFail($id);
        return view('ingresos.show', compact('ingreso'));
    }

    // Método edit (Obligatorio para Route::resource)
    public function edit($id)
    {
        $ingreso = Ingreso::findOrFail($id);
        $usuarios = Usuario::where('Estado', 'Activo')->get();
        return view('ingresos.edit', compact('ingreso', 'usuarios'));
    }

    // Método update (Obligatorio para Route::resource)
    public function update(Request $request, $id)
    {
        $ingreso = Ingreso::findOrFail($id);
        // Lógica para actualizar (puedes copiar la lógica de store o simplificarlo)
        return redirect()->route('ingresos.index')->with('status', 'Ingreso actualizado.');
    }

    // Método destroy (Obligatorio para Route::resource)
    public function destroy($id)
    {
        $ingreso = Ingreso::findOrFail($id);
        $ingreso->delete();
        return redirect()->route('ingresos.index')->with('status', 'Ingreso eliminado.');
    }

    public function cambiarEstado(Request $request, $id)
    {
        $request->validate(['estado' => 'required|string']);
        $ingreso = Ingreso::findOrFail($id);

        if ($request->estado === EstadoIngreso::Aprobado->value) {
            if ($ingreso->mueble) {
                $ingreso->mueble->update(['Estado_Mueble' => 'Activo']);
            }
            $ingreso->update(['FechVal_Ingreso' => Carbon::now()]);
        } else {
            $ingreso->update(['FechVal_Ingreso' => Carbon::now()]);
        }

        return back()->with('status', 'Estado del ingreso actualizado.');
    }
}