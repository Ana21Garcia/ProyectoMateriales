@extends('layouts.app')

@section('eyebrow', 'Inventario')
@section('title', 'Inventario de Productos')

@section('actions')
    {{-- Los muebles nuevos entran al inventario registrando un ingreso. --}}
    <a href="{{ route('ingresos.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-institucional px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-institucional/90">
        + Nuevo Producto
    </a>
@endsection

@section('content')
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Código</th>
                        <th class="px-4 py-3">Nombre</th>
                        <th class="px-4 py-3">Categoría</th>
                        <th class="px-4 py-3">Área Actual</th>
                        <th class="px-4 py-3">Estado Físico</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($muebles as $m)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-semibold text-institucional">{{ $m->Codigo_Mueble }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-oscuro">{{ $m->Nombre_Mueble }}</p>
                                <p class="text-xs text-slate-500">{{ $m->Marca_Mueble ?? 'Sin marca' }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $m->Categoria }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $m->area?->Nombre_Area ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $m->Estado_Mueble === 'Baja' ? 'bg-vino/10 text-vino' : 'bg-lima/20 text-oscuro' }}">
                                    {{ $m->Estado_Mueble }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-slate-500">
                                No hay productos en el inventario.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{-- Paginación --}}
        @if(method_exists($muebles, 'links'))
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $muebles->links() }}
            </div>
        @endif
    </div>
@endsection