@extends('layouts.app')
@use('App\Enums\EstadoResguardo')
@use('Illuminate\Support\Carbon')


@section('eyebrow', $persona ? 'Resguardos de la persona' : '')
@section('title', $persona ? $persona->nombre_completo : 'Resguardos')

@section('actions')
    @include('partials.reporte-seleccion', ['formulario' => 'reporte-resguardos', 'ruta' => route('resguardos.reporte.general')])
    <a href="{{ route('resguardos.create') }}" class="btn btn-primary">+ Nuevo resguardo</a>
@endsection

@section('content')
    @if ($persona)
        {{-- Resguardos de una persona (se llega desde Personas › Ver resguardos) --}}
        <section class="card mb-6 flex flex-wrap items-center justify-between gap-4 p-5" aria-labelledby="titulo-persona">
            <div class="flex items-center gap-4">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-institucional/10 text-lg font-bold text-institucional" aria-hidden="true">
                    {{ mb_substr($persona->nombre_usuario, 0, 1) }}{{ mb_substr($persona->apaterno_usuario, 0, 1) }}
                </span>
                <div>
                    <h2 id="titulo-persona" class="font-bold">{{ $persona->nombre_completo }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $persona->correo_usuario }}{{ $persona->area_adscripcion ? ' · '.$persona->area_adscripcion : '' }}
                    </p>
                    <p class="text-sm font-semibold text-institucional">
                        {{ $resguardos->total() === 1 ? '1 resguardo' : $resguardos->total().' resguardos' }}
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('reportes.index', ['modulo' => 'resguardos', 'persona' => $persona->id_usuario]) }}" class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 12v6"/><path d="m9 15 3 3 3-3"/></svg>
                    Generar reporte de esta persona
                </a>
                <a href="{{ route('personas.index') }}" class="btn btn-secondary">← Personas</a>
                <a href="{{ route('resguardos.index') }}" class="btn btn-secondary">Ver todos los resguardos</a>
            </div>
            <p class="w-full text-xs text-slate-500">
                También puedes marcar resguardos en la tabla y usar «Reporte general», o descargar el PDF de cada uno con su botón.
            </p>
        </section>
    @endif

    <div class="card">
        @include('partials.filtros', [
            'ruta' => route('resguardos.index', array_filter(['persona' => $persona?->id_usuario])),
            'placeholder' => 'Folio, mueble, código o responsable',
            'estados' => EstadoResguardo::cases(),
            'estadoActual' => $estadoActual,
            'ocultos' => ['persona' => $persona?->id_usuario],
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
                                {{ $persona && blank(request('buscar')) && ! $estadoActual ? 'Esta persona no tiene resguardos registrados por ti.' : 'No hay resguardos que coincidan con la búsqueda.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $resguardos->links() }}
    </div>
@endsection
