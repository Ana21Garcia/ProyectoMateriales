@extends('layouts.app')
@use('App\Enums\EstadoResguardo')
@use('Illuminate\Support\Carbon')


@section('title', 'Resguardos')

@section('actions')
    @include('partials.reporte-seleccion', ['formulario' => 'reporte-resguardos', 'ruta' => route('resguardos.reporte.general')])
    <a href="{{ route('resguardos.create') }}" class="btn btn-primary">+ Nuevo resguardo</a>
@endsection

@section('content')
    <div class="card">
        @include('partials.filtros', [
            'ruta' => route('resguardos.index'),
            'placeholder' => 'Folio, mueble, código o responsable',
            'estados' => EstadoResguardo::cases(),
            'estadoActual' => $estadoActual,
        ])

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="w-10 py-3 pl-4">
                            <input type="checkbox" data-seleccionar-todos="reporte-resguardos" class="size-4 cursor-pointer accent-institucional"
                                   aria-label="Seleccionar todos los resguardos para el reporte">
                        </th>
                        <th class="px-4 py-3">Folio</th>
                        <th class="px-4 py-3">Mueble</th>
                        <th class="px-4 py-3">Responsable</th>
                        <th class="px-4 py-3">Ubicación</th>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($resguardos as $resguardo)
                        <tr class="hover:bg-slate-50 has-checked:bg-institucional/5">
                            <td class="py-3 pl-4">
                                <input type="checkbox" name="ids[]" value="{{ $resguardo->id_resguardo }}" form="reporte-resguardos"
                                       class="size-4 cursor-pointer accent-institucional"
                                       aria-label="Incluir el resguardo {{ $resguardo->folio_resguardo }} en el reporte">
                            </td>
                            <td class="px-4 py-3 font-semibold whitespace-nowrap text-institucional">{{ $resguardo->folio_resguardo }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $resguardo->mueble?->nombre_mueble }}</p>
                                <p class="text-xs text-slate-500">{{ $resguardo->mueble?->codigo_mueble }}</p>
                            </td>
                            <td class="px-4 py-3">{{ $resguardo->usuario?->nombre_completo }}</td>
                            <td class="px-4 py-3">{{ $resguardo->ubicacion?->nombre_area }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ Carbon::parse($resguardo->fech_resguardo)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="badge {{ $resguardo->estado_resguardo->badgeClasses() }}">{{ $resguardo->estado_resguardo->label() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1.5">
                                    <x-boton-accion icono="ver" :href="route('resguardos.show', $resguardo->id_resguardo)" />
                                    <x-boton-accion icono="reporte" :href="route('resguardos.reporte', $resguardo->id_resguardo)" />
                                    <x-boton-accion icono="editar" :href="route('resguardos.edit', $resguardo->id_resguardo)" />
                                    <x-boton-accion icono="eliminar" :action="route('resguardos.destroy', $resguardo->id_resguardo)"
                                                    :confirmar="'¿Estás seguro de eliminar el resguardo '.$resguardo->folio_resguardo.'?'" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-slate-500">
                                No hay resguardos que coincidan con la búsqueda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
