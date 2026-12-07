@extends('layouts.app')
@use('App\Enums\EstadoIngreso')

@section('eyebrow', 'Registro de entradas')
@section('title', 'Ingresos')

@section('actions')
    <a href="{{ route('ingresos.create') }}" class="btn btn-primary">+ Nuevo ingreso</a>
@endsection

@section('content')
    <div class="card">
        @include('partials.filtros', [
            'ruta' => route('ingresos.index'),
            'placeholder' => 'Mueble, código, procedencia o factura',
            'estados' => EstadoIngreso::cases(),
            'estadoActual' => $estadoActual,
        ])

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Mueble</th>
                        <th class="px-4 py-3">Responsable</th>
                        <th class="px-4 py-3">Procedencia</th>
                        <th class="px-4 py-3 text-right">Precio</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($ingresos as $ingreso)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $ingreso->Fecha_Ingreso->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $ingreso->mueble?->Nombre_Mueble ?? '—' }}</p>
                                <p class="text-xs font-semibold text-dorado">{{ $ingreso->mueble?->Codigo_Mueble }}</p>
                            </td>
                            <td class="px-4 py-3">{{ $ingreso->usuario?->nombreCompleto() ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $ingreso->Procedencia_Ingreso ?? '—' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">${{ number_format((float) $ingreso->Precio, 2) }}</td>
                            <td class="px-4 py-3">
                                @if ($ingreso->Estatus)
                                    <span class="badge {{ $ingreso->Estatus->badgeClasses() }}">{{ $ingreso->Estatus->label() }}</span>
                                @else
                                    <span class="text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end">
                                    <x-boton-accion icono="ver" :href="route('ingresos.show', $ingreso->Id_Ingreso)" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-slate-500">
                                No hay ingresos que coincidan con la búsqueda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($ingresos->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $ingresos->links() }}
            </div>
        @endif
    </div>
@endsection
