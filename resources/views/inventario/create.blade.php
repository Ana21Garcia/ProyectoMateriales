@extends('layouts.app')

@section('title', 'Nuevo Producto')
@section('eyebrow', 'Alta de Inventario')

@section('content')
    <div class="mx-auto max-w-3xl">
        <form action="{{ route('inventario.store') }}" method="POST" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                {{-- Campo: Código --}}
                <div>
                    <label for="codigo" class="block text-sm font-medium text-oscuro">Código / SKU</label>
                    <input type="text" name="codigo" id="codigo" value="{{ old('codigo') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm" placeholder="Ej. MUE-002" required>
                    @error('codigo') <p class="mt-1 text-xs text-guinda">{{ $message }}</p> @enderror
                </div>

                {{-- Campo: Nombre --}}
                <div>
                    <label for="nombre" class="block text-sm font-medium text-oscuro">Nombre del Producto</label>
                    <input type="text" name="nombre" id="nombre" value="{{ old('nombre') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm" placeholder="Ej. Escritorio de Madera" required>
                    @error('nombre') <p class="mt-1 text-xs text-guinda">{{ $message }}</p> @enderror
                </div>

                {{-- Campo: Categoría --}}
                <div>
                    <label for="categoria" class="block text-sm font-medium text-oscuro">Categoría</label>
                    <select name="categoria" id="categoria" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm">
                        <option value="Mobiliario">Mobiliario</option>
                        <option value="Equipo de Cómputo">Equipo de Cómputo</option>
                        <option value="Papelería">Papelería</option>
                        <option value="Otros">Otros</option>
                    </select>
                    @error('categoria') <p class="mt-1 text-xs text-guinda">{{ $message }}</p> @enderror
                </div>

                {{-- Campo: Stock Inicial --}}
                <div>
                    <label for="stock" class="block text-sm font-medium text-oscuro">Stock Inicial</label>
                    <input type="number" name="stock" id="stock" value="{{ old('stock', 0) }}" min="0" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm" required>
                    @error('stock') <p class="mt-1 text-xs text-guinda">{{ $message }}</p> @enderror
                </div>

                {{-- Campo: Descripción --}}
                <div class="sm:col-span-2">
                    <label for="descripcion" class="block text-sm font-medium text-oscuro">Descripción (Opcional)</label>
                    <textarea name="descripcion" id="descripcion" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-institucional focus:ring-institucional sm:text-sm">{{ old('descripcion') }}</textarea>
                    @error('descripcion') <p class="mt-1 text-xs text-guinda">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                <a href="{{ route('inventario.index') }}" class="text-sm font-semibold text-slate-500 hover:text-oscuro">Cancelar</a>
                <button type="submit" class="rounded-lg bg-institucional px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-institucional/90 focus-visible:ring-2 focus-visible:ring-lima">
                    Guardar Producto
                </button>
            </div>
        </form>
    </div>
@endsection