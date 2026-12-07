@extends('layouts.app')
@use('App\Enums\EstadoInventario')
@use('App\Models\Resguardo')

@section('eyebrow', 'Solo consulta')
@section('title', 'Inventario')

@section('content')
    <p class="mb-4 text-sm text-slate-600">
        El inventario se actualiza solo cuando se registra o modifica un
        <a href="{{ route('muebles.index') }}" class="font-semibold text-institucional hover:underline">mueble</a> o un
        <a href="{{ route('resguardos.index') }}" class="font-semibold text-institucional hover:underline">resguardo</a>.
    </p>

    <div class="card">
        @include('partials.filtros', [
            'ruta' => route('inventario.index'),
            'placeholder' => 'Folio, código, nombre, categoría, marca o área',
            'estados' => EstadoInventario::cases(),
            'estadoActual' => $estadoActual,
        ])

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Folio</th>
                        <th class="px-4 py-3">Mueble</th>
                        <th class="px-4 py-3">Categoría</th>
                        <th class="px-4 py-3">Área</th>
                        <th class="px-4 py-3">Resguardo activo</th>
                        <th class="px-4 py-3 text-center">Piezas</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Detalle</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($registros as $registro)
                        @php
                            $mueble = $registro->mueble;
                            $resguardo = $mueble?->resguardos->first();
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-semibold whitespace-nowrap text-dorado">{{ $registro->Folio_Inven }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $mueble?->Nombre_Mueble ?? 'Mueble eliminado' }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $mueble?->Codigo_Mueble }}{{ $mueble?->Marca_Mueble ? ' · '.$mueble->Marca_Mueble : '' }}
                                </p>
                            </td>
                            <td class="px-4 py-3">{{ $mueble?->Categoria ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $mueble?->area?->Nombre_Area ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($resguardo)
                                    <p class="font-semibold text-dorado">{{ Resguardo::formatearFolio($resguardo->Folio_Resguardo, substr((string) $resguardo->Fech_Resguardo, 0, 10)) }}</p>
                                    <p class="text-xs text-slate-500">{{ $resguardo->usuario?->nombreCompleto() }}</p>
                                @else
                                    <span class="text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center text-base font-bold text-institucional">{{ $registro->Cantidad_Inven }}</td>
                            <td class="px-4 py-3">
                                @if ($registro->Estado_Inven)
                                    <span class="badge {{ $registro->Estado_Inven->badgeClasses() }}">{{ $registro->Estado_Inven->label() }}</span>
                                @else
                                    <span class="text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($mueble)
                                    <div class="flex justify-end">
                                        <x-boton-accion icono="ver" :href="route('muebles.show', $mueble->Id_Mueble)" />
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-slate-500">
                                No hay registros en el inventario que coincidan con la búsqueda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $registros->links() }}
    </div>
@endsection
