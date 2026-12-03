@extends('layouts.app')

@section('title', 'Registrar Ingreso')
@section('eyebrow', 'Nuevo Movimiento')

@section('content')
    <div class="mx-auto max-w-3xl">
        <form action="{{ route('ingresos.store') }}" method="POST" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                {{-- Campo: Persona --}}
                <div class="sm:col-span-2">
                    <label for="persona_id" class="block text-sm font-medium text-oscuro">Persona / Proveedor</label>
                    <select name="persona_id" id="persona_id" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm" required>
                        <option value="">Seleccione una persona...</option>
                        {{-- @foreach($personas as $persona)
                            <option value="{{ $persona->id }}" {{ old('persona_id') == $persona->id ? 'selected' : '' }}>{{ $persona->nombre_completo }}</option>
                        @endforeach --}}
                    </select>
                    @error('persona_id') <p class="mt-1 text-xs text-guinda">{{ $message }}</p> @enderror
                </div>

                {{-- Campo: Fecha --}}
                <div>
                    <label for="fecha_ingreso" class="block text-sm font-medium text-oscuro">Fecha de Ingreso</label>
                    <input type="date" name="fecha_ingreso" id="fecha_ingreso" value="{{ old('fecha_ingreso', date('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm" required>
                    @error('fecha_ingreso') <p class="mt-1 text-xs text-guinda">{{ $message }}</p> @enderror
                </div>

                {{-- Campo: Descripción --}}
                <div class="sm:col-span-2">
                    <label for="descripcion" class="block text-sm font-medium text-oscuro">Descripción / Notas</label>
                    <textarea name="descripcion" id="descripcion" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm">{{ old('descripcion') }}</textarea>
                    @error('descripcion') <p class="mt-1 text-xs text-guinda">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                <a href="{{ route('ingresos.index') }}" class="text-sm font-semibold text-slate-500 hover:text-oscuro">Cancelar</a>
                <button type="submit" class="rounded-lg bg-institucional px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-institucional/90 focus-visible:ring-2 focus-visible:ring-lima">
                    Guardar Ingreso
                </button>
            </div>
        </form>
    </div>
@endsection