@extends('layouts.app')
@use('App\Enums\EstadoMueble')

@section('eyebrow', 'Catálogo de bienes')
@section('title', 'Muebles')

@section('actions')
    <form id="etiquetas-muebles" method="GET" action="{{ route('muebles.etiquetas') }}" data-reporte-seleccion
          class="flex items-center overflow-hidden rounded-lg border border-slate-300 bg-white">
        <button type="submit" disabled data-boton-reporte
                class="flex items-center gap-2 px-3 py-2 text-sm font-semibold text-institucional transition duration-150 hover:bg-institucional/5 disabled:cursor-not-allowed disabled:opacity-40 motion-reduce:transition-none"
                title="Marca las casillas de la tabla para elegir qué etiquetas imprimir">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/></svg>
            Etiquetas QR (<span data-contador>0</span>)
        </button>
        <button type="submit" disabled data-boton-reporte formaction="{{ route('muebles.etiquetas.pdf') }}" formtarget="_blank"
                class="border-l border-slate-300 px-3 py-2 text-sm font-semibold text-institucional transition duration-150 hover:bg-institucional/5 disabled:cursor-not-allowed disabled:opacity-40 motion-reduce:transition-none"
                title="Descargar en PDF las etiquetas de los muebles marcados" aria-label="Descargar las etiquetas QR en PDF">
            PDF
        </button>
    </form>
    <a href="{{ route('muebles.facturas.index') }}" class="btn btn-secondary">Buscar facturas</a>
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
                        <th class="w-10 py-3 pl-4">
                            <input type="checkbox" data-seleccionar-todos="etiquetas-muebles" class="size-4 cursor-pointer accent-institucional"
                                   aria-label="Seleccionar todos los muebles para imprimir sus etiquetas">
                        </th>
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
                        <tr class="hover:bg-slate-50 has-checked:bg-institucional/5">
                            <td class="py-3 pl-4">
                                <input type="checkbox" name="ids[]" value="{{ $mueble->Id_Mueble }}" form="etiquetas-muebles"
                                       class="size-4 cursor-pointer accent-institucional"
                                       aria-label="Incluir {{ $mueble->Codigo_Mueble ?? $mueble->Nombre_Mueble }} en las etiquetas">
                            </td>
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
                            <td colspan="9" class="px-4 py-12 text-center text-slate-500">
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
