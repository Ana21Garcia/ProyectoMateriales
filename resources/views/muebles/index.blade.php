@extends('layouts.app')
@use('App\Enums\EstadoMueble')

@section('eyebrow', 'Catálogo de bienes')
@section('title', 'Muebles')

@section('actions')
    <a href="{{ route('muebles.create') }}" class="btn btn-primary">+ Nuevo mueble</a>
@endsection

@section('content')
    <div class="card">
        @include('partials.filtros', [
            'ruta' => route('muebles.index'),
            'placeholder' => 'Nombre, código, categoría, marca, modelo o área',
            'estados' => EstadoMueble::cases(),
            'estadoActual' => $estadoActual,
        ])

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Código</th>
                        <th class="px-4 py-3">Mueble</th>
                        <th class="px-4 py-3">Categoría</th>
                        <th class="px-4 py-3">Área</th>
                        <th class="px-4 py-3">Responsable</th>
                        <th class="px-4 py-3 text-center">Facturas</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($muebles as $mueble)
                        @php($estado = EstadoMueble::tryFrom((string) $mueble->Estado_Mueble))
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-semibold whitespace-nowrap text-dorado">{{ $mueble->Codigo_Mueble ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $mueble->Nombre_Mueble }}</p>
                                <p class="text-xs text-slate-500">{{ $mueble->Marca_Mueble ?? 'Sin marca' }}{{ $mueble->Modelo_Mueble ? ' · '.$mueble->Modelo_Mueble : '' }}</p>
                            </td>
                            <td class="px-4 py-3">{{ $mueble->Categoria ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $mueble->area?->Nombre_Area ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $mueble->usuario?->nombreCompleto() ?? '—' }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-institucional">{{ $mueble->facturas_count }}</td>
                            <td class="px-4 py-3">
                                @if ($estado)
                                    <span class="badge {{ $estado->badgeClasses() }}">{{ $estado->label() }}</span>
                                @else
                                    {{ $mueble->Estado_Mueble ?? '—' }}
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1.5">
                                    <x-boton-accion icono="ver" :href="route('muebles.show', $mueble->Id_Mueble)" />
                                    <x-boton-accion icono="editar" :href="route('muebles.edit', $mueble->Id_Mueble)" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-slate-500">
                                No hay muebles que coincidan con la búsqueda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $muebles->links() }}
    </div>
@endsection
