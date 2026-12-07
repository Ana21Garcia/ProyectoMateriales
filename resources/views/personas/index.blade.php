@extends('layouts.app')
@use('App\Enums\Estatus')

@section('eyebrow', 'Gestión de usuarios')
@section('title', 'Personas')

@section('actions')
    <a href="{{ route('personas.create') }}" class="btn btn-primary">+ Nueva persona</a>
@endsection

@section('content')
    <div class="card">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Nombre</th>
                        <th class="px-4 py-3">Correo</th>
                        <th class="px-4 py-3">Área</th>
                        <th class="px-4 py-3">Roles</th>
                        <th class="px-4 py-3">Estatus</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($personas as $persona)
                        @php($estatus = Estatus::tryFrom((string) $persona->Estatus))
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-semibold">{{ $persona->nombreCompleto() }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $persona->Correo_Usuario }}</td>
                            <td class="px-4 py-3">{{ $persona->Area_adscripcion ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($persona->roles as $rol)
                                        <span class="badge bg-institucional/10 text-institucional ring-institucional">{{ $rol->Nombre_Rol }}</span>
                                    @empty
                                        <span class="text-xs text-slate-500 italic">Sin rol</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($estatus)
                                    <span class="badge {{ $estatus->badgeClasses() }}">{{ $estatus->label() }}</span>
                                @else
                                    {{ $persona->Estatus ?? '—' }}
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end">
                                    <x-boton-accion icono="resguardos" :href="route('resguardos.index', ['persona' => $persona->Id_Usuario])"
                                                    :etiqueta="'Ver los resguardos de '.$persona->nombreCompleto()" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-500">No hay personas registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $personas->links() }}
    </div>
@endsection
