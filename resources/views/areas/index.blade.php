@extends('layouts.app')
@use('App\Enums\Estatus')


@section('title', 'Áreas')

@section('actions')
    <a href="{{ route('areas.create') }}" class="btn btn-primary">+ Nueva área</a>
@endsection

@section('content')
    <div class="card">
        @include('partials.filtros', [
            'ruta' => route('areas.index'),
            'placeholder' => 'Nombre, descripción, edificio o planta',
            'estados' => Estatus::cases(),
            'estadoActual' => $estadoActual,
        ])

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Área</th>
                        <th class="px-4 py-3">Edificio</th>
                        <th class="px-4 py-3">Planta</th>
                        <th class="px-4 py-3 text-center">Muebles</th>
                        <th class="px-4 py-3">Estatus</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($areas as $area)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $area->nombre_area }}</p>
                                <p class="text-xs text-slate-500">{{ $area->descripcion_area }}</p>
                            </td>
                            <td class="px-4 py-3">{{ $area->edificio?->nombre_edificio ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $area->edificio?->planta ? 'Planta '.$area->edificio->planta : '—' }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-institucional">{{ $area->muebles_count }}</td>
                            <td class="px-4 py-3">
                                <span class="badge {{ $area->estatus->badgeClasses() }}">{{ $area->estatus->label() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1.5">
                                    <x-boton-accion icono="editar" :href="route('areas.edit', $area->id_area)" />
                                    <x-boton-accion icono="eliminar" :action="route('areas.destroy', $area->id_area)"
                                                    :confirmar="'¿Estás seguro de eliminar el área '.$area->nombre_area.'?'" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-500">
                                No hay áreas que coincidan con la búsqueda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $areas->links() }}
    </div>
@endsection
