@extends('layouts.app')

@section('title', 'Inventario de Productos')
@section('eyebrow', 'Control de Existencias')

@section('actions')
    <a href="{{ route('inventario.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-institucional px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-institucional/90 focus-visible:ring-2 focus-visible:ring-lima">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
        Agregar Producto
    </a>
@endsection

@section('content')
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Código / SKU</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Nombre del Producto</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Categoría</th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider">Stock</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                {{-- Aquí iría tu bucle @forelse ($productos as $producto) --}}
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-slate-500">MUE-001</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-oscuro">Silla Ergonómica</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">Mobiliario</td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <span class="inline-flex items-center rounded-full bg-lima/20 px-2.5 py-0.5 text-xs font-bold text-oscuro">20</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <a href="#" class="text-institucional hover:text-institucional/80">Editar</a>
                    </td>
                </tr>
                {{-- @empty --}}
                <tr>
                    <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">No hay productos en el inventario.</td>
                </tr>
                {{-- @endforelse --}}
            </tbody>
        </table>
    </div>
@endsection