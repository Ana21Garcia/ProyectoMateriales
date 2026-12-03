@extends('layouts.app')

@section('title', 'Registrar Usuario')
@section('eyebrow', 'Nuevo Registro')

@section('content')
    <div class="mx-auto max-w-3xl">
        {{-- Mostrar errores de validación generales --}}
        @if ($errors->any())
            <div class="mb-6 rounded-lg border-l-4 border-guinda bg-guinda/10 px-4 py-3 text-sm text-guinda">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('personas.store') }}" method="POST" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div>
                    <label for="Nombre_Usuario" class="block text-sm font-medium text-oscuro">Nombre(s)</label>
                    <input type="text" name="Nombre_Usuario" id="Nombre_Usuario" value="{{ old('Nombre_Usuario') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm" required>
                </div>

                <div>
                    <label for="APaterno_Usuario" class="block text-sm font-medium text-oscuro">Apellido Paterno</label>
                    <input type="text" name="APaterno_Usuario" id="APaterno_Usuario" value="{{ old('APaterno_Usuario') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm" required>
                </div>

                <div>
                    <label for="AMaterno_Usuario" class="block text-sm font-medium text-oscuro">Apellido Materno</label>
                    <input type="text" name="AMaterno_Usuario" id="AMaterno_Usuario" value="{{ old('AMaterno_Usuario') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm">
                </div>

                <div>
                    <label for="Correo_Usuario" class="block text-sm font-medium text-oscuro">Correo Electrónico</label>
                    <input type="email" name="Correo_Usuario" id="Correo_Usuario" value="{{ old('Correo_Usuario') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm" required>
                </div>

                <div class="sm:col-span-2">
                    <label for="Area_Asignacion" class="block text-sm font-medium text-oscuro">Área de Asignación</label>
                    <input type="text" name="Area_Asignacion" id="Area_Asignacion" value="{{ old('Area_Asignacion') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm">
                </div>

                {{-- Selección de Roles --}}
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-oscuro mb-2">Roles del Usuario</label>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach($roles as $rol)
                            <label class="flex items-center gap-3 rounded-lg border border-slate-200 p-3 hover:bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="roles[]" value="{{ $rol->Id_Rol }}" 
                                    {{ in_array($rol->Id_Rol, old('roles', [])) ? 'checked' : '' }}
                                    class="rounded border-slate-300 text-institucional focus:ring-institucional">
                                <span class="text-sm font-medium text-oscuro">{{ $rol->Nombre_Rol ?? $rol->nombre }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                <a href="{{ route('personas.index') }}" class="text-sm font-semibold text-slate-500 hover:text-oscuro">Cancelar</a>
                <button type="submit" class="rounded-lg bg-institucional px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-institucional/90 focus-visible:ring-2 focus-visible:ring-lima">
                    Guardar Usuario
                </button>
            </div>
        </form>
    </div>
@endsection