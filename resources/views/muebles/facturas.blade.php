@extends('layouts.app')

@section('eyebrow', 'Muebles')
@section('title', 'Buscar facturas')

@section('actions')
    <a href="{{ route('muebles.index') }}" class="btn btn-secondary">← Volver a muebles</a>
@endsection

@section('content')
    <div class="card">
        <form method="GET" action="{{ route('muebles.facturas.index') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4" role="search">
            <div class="min-w-60 flex-1">
                <label for="buscar" class="form-label">Nombre de la factura</label>
                <div class="relative">
                    <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" maxlength="150" autofocus
                           class="form-input pr-12" placeholder="Nombre del archivo escaneado, código del mueble o número de factura"
                           aria-describedby="ayuda-buscar">
                    <button type="submit" aria-label="Buscar" title="Buscar"
                            class="absolute inset-y-1 right-1 flex w-10 items-center justify-center rounded-md bg-institucional text-white transition duration-150 ease-in-out hover:bg-oscuro focus-visible:ring-2 focus-visible:ring-institucional focus-visible:ring-offset-1 focus-visible:outline-none motion-reduce:transition-none">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                    </button>
                </div>
                <p id="ayuda-buscar" class="mt-1 text-xs text-slate-500">Las facturas se encuentran por el nombre con el que se guardó el escaneo (por ejemplo, «A-10234»).</p>
                @error('buscar')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="w-40">
                <label for="tipo" class="form-label">Tipo</label>
                <select id="tipo" name="tipo" class="form-input" onchange="this.form.requestSubmit()">
                    <option value="">Todos</option>
                    @foreach ($tipos as $valor => $texto)
                        <option value="{{ $valor }}" @selected($tipoActual === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>

            {{-- El tipo se cambia desde su lista; «Limpiar» solo borra el texto buscado. --}}
            @if (filled($buscar))
                <a href="{{ route('muebles.facturas.index', array_filter(['tipo' => $tipoActual])) }}" class="btn btn-secondary">Limpiar</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Factura</th>
                        <th class="px-4 py-3">Mueble</th>
                        <th class="px-4 py-3">Área</th>
                        <th class="px-4 py-3">Subida</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($facturas as $factura)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="badge {{ $factura->esPdf() ? 'bg-guinda/10 text-guinda ring-guinda' : 'bg-institucional/10 text-institucional ring-institucional' }}">{{ $factura->esPdf() ? 'PDF' : 'Imagen' }}</span>
                                    <span class="font-semibold break-all">{{ $factura->Nombre_Original }}</span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $factura->pesoLegible() }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @if ($factura->mueble)
                                    <p class="font-semibold text-dorado">{{ $factura->mueble->Codigo_Mueble ?? '—' }}</p>
                                    <p class="text-slate-600">{{ $factura->mueble->Nombre_Mueble }}</p>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $factura->mueble?->area?->Nombre_Area ?? '—' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $factura->Fecha_Subida?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('muebles.facturas.ver', [$factura->Id_Mueble, $factura->Id_Factura]) }}" target="_blank" rel="noopener"
                                       class="btn btn-primary px-3 py-1.5">Abrir</a>
                                    @if ($factura->mueble)
                                        <x-boton-accion icono="ver" :href="route('muebles.show', $factura->Id_Mueble)" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-slate-500">
                                {{ filled($buscar) ? "No hay facturas que coincidan con «{$buscar}»." : 'Aún no hay facturas guardadas. Se suben al registrar o editar un mueble.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $facturas->links() }}
    </div>
@endsection
