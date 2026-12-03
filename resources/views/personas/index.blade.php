@extends('layouts.app')

@section('title', 'Directorio de Personas')
@section('eyebrow', 'Gestión de Usuarios')

@section('actions')
    <a href="{{ route('personas.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-institucional px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-institucional/90 focus-visible:ring-2 focus-visible:ring-lima">
        Nuevo Usuario
    </a>
@endsection

@section('content')
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Nombre Completo</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Correo</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Área</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($personas as $persona)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-oscuro">
                            {{ $persona->Nombre_Usuario }} {{ $persona->APaterno_Usuario }} {{ $persona->AMaterno_Usuario }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">{{ $persona->Correo_Usuario }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">{{ $persona->Area_Asignacion ?? 'N/A' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center rounded-full {{ $persona->Estado === 'Activo' ? 'bg-lima/20 text-oscuro' : 'bg-guinda/10 text-guinda' }} px-2.5 py-0.5 text-xs font-bold">
                                {{ $persona->Estado }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">No hay usuarios registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-200 px-6 py-4">
            {{ $personas->links() }}
        </div>
    </div>
@endsection