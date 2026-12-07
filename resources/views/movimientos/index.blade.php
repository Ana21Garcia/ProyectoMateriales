@extends('layouts.app')
@use('App\Enums\EstadoMovimiento')
@use('App\Enums\TipoMovimiento')


@section('title', 'Movimientos')

@section('actions')
    @include('partials.reporte-seleccion', ['formulario' => 'reporte-movimientos', 'ruta' => route('movimientos.reporte.general')])
    <a href="{{ route('movimientos.create') }}" class="btn btn-primary">+ Nuevo movimiento</a>
@endsection

@section('content')
    <div class="card">
        @include('partials.filtros', [
            'ruta' => route('movimientos.index'),
            'placeholder' => 'Mueble, código, categoría, marca, área u observaciones',
            'estados' => EstadoMovimiento::cases(),
            'estadoActual' => $estadoActual,
            'tipos' => TipoMovimiento::cases(),
            'tipoActual' => $tipoActual,
        ])

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="w-10 py-3 pl-4">
                            <input type="checkbox" data-seleccionar-todos="reporte-movimientos" class="size-4 cursor-pointer accent-institucional"
                                   aria-label="Seleccionar todos los movimientos para el reporte">
                        </th>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Mueble</th>
                        <th class="px-4 py-3">Tipo</th>
                        <th class="px-4 py-3">Origen → Destino</th>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($movimientos as $movimiento)
                        <tr class="hover:bg-slate-50 has-checked:bg-institucional/5">
                            <td class="py-3 pl-4">
                                <input type="checkbox" name="ids[]" value="{{ $movimiento->id_mov }}" form="reporte-movimientos"
                                       class="size-4 cursor-pointer accent-institucional"
                                       aria-label="Incluir el movimiento {{ $movimiento->id_mov }} en el reporte">
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-500">{{ $movimiento->id_mov }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $movimiento->mueble?->nombre_mueble ?? 'Mueble eliminado' }}</p>
                                <p class="text-xs text-slate-500">{{ $movimiento->mueble?->codigo_mueble }}</p>
                            </td>
                            <td class="px-4 py-3">{{ $movimiento->tipo_mov->label() }}</td>
                            <td class="px-4 py-3">
                                <span class="text-slate-500">{{ $movimiento->area_origen?->nombre_area ?? '—' }}</span>
                                <span class="mx-1 text-dorado">→</span>
                                @if ($movimiento->area_destino)
                                    <span class="font-semibold">{{ $movimiento->area_destino->nombre_area }}</span>
                                @else
                                    <span class="font-semibold text-vino">Baja</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($movimiento->fech_mov)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="badge {{ $movimiento->estado_mov->badgeClasses() }}">{{ $movimiento->estado_mov->label() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1.5">
                                    <x-boton-accion icono="ver" :href="route('movimientos.show', $movimiento->id_mov)" />
                                    <x-boton-accion icono="reporte" :href="route('movimientos.reporte', $movimiento->id_mov)" />
                                    @unless ($movimiento->estado_mov->esFinal())
                                        <x-boton-accion icono="editar" :href="route('movimientos.edit', $movimiento->id_mov)" />
                                        <x-boton-accion icono="eliminar" :action="route('movimientos.destroy', $movimiento->id_mov)"
                                                        confirmar="¿Estás seguro de eliminar este movimiento?" />
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-slate-500">
                                No hay movimientos que coincidan con la búsqueda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $movimientos->links() }}
    </div>
@endsection
