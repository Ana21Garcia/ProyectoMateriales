@extends('layouts.app')

@section('eyebrow', 'Inventario')
@section('title', 'Directorio de Personas')

@section('actions')
    <a href="{{ route('personas.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-institucional px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-institucional/90">
        + Nueva Persona
    </a>
@endsection

@section('content')
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Nombre</th>
                        <th class="px-4 py-3">Correo</th>
                        <th class="px-4 py-3">Área</th>
                        <th class="px-4 py-3">Rol</th>
                        <th class="px-4 py-3">Estatus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($personas as $p)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-semibold text-oscuro">
                                {{ $p->Nombre_Usuario }} {{ $p->APaterno_Usuario }} {{ $p->AMaterno_Usuario }}
                            </td>
                            <td class="px-4 py-3 text-slate-500">{{ $p->Correo_Usuario }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $p->Area_Asignacion ?? '—' }}</td>
                            <td class="px-4 py-3">
                                {{-- Al ser relación belongsTo, accedemos directo sin foreach --}}
                                @if($p->roles)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                        {{ $p->roles->Nombre_Rol }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400 italic">Sin rol</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full {{ $p->Estatus === 'Activo' ? 'bg-lima/20 text-oscuro' : 'bg-red-100 text-red-700' }} px-2.5 py-0.5 text-xs font-bold">
                                    {{ $p->Estatus }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-slate-500">
                                No hay personas registradas en el sistema.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{-- Paginación --}}
        @if(method_exists($personas, 'links'))
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $personas->links() }}
            </div>
        @endif
    </div>
@endsection