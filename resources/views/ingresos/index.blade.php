@extends('layouts.app')

@section('title', 'Ingresos')
@section('eyebrow', 'Registro de Entradas')

@section('actions')
    <a href="{{ route('ingresos.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-institucional px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-institucional/90 focus-visible:ring-2 focus-visible:ring-lima">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
        Nuevo Ingreso
    </a>
@endsection

@section('content')
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Fecha</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Persona / Proveedor</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Descripción</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                {{-- Aquí iría tu bucle @forelse ($ingresos as $ingreso) --}}
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-oscuro">01/06/2026</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-oscuro">Juan Pérez</td>
                    <td class="px-6 py-4 text-sm text-slate-500">Lote de 20 sillas ergonómicas</td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <a href="#" class="text-institucional hover:text-institucional/80">Ver</a>
                        <a href="#" class="ml-3 text-slate-500 hover:text-oscuro">Editar</a>
                    </td>
                </tr>
                {{-- @empty --}}
                <tr>
                    <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">No hay ingresos registrados.</td>
                </tr>
                {{-- @endforelse --}}
            </tbody>
        </table>
    </div>
@endsection