@extends('layouts.app')
@use('App\Enums\EstadoMueble')
@use('App\Enums\EstadoResguardo')
@use('App\Models\Resguardo')

@section('eyebrow', 'Muebles')
@section('title', $mueble->Nombre_Mueble)

@section('actions')
    <a href="{{ route('muebles.index') }}" class="btn btn-secondary">← Volver</a>
    <a href="{{ route('muebles.edit', $mueble->Id_Mueble) }}" class="btn btn-secondary">Editar</a>
    @if ($puedeEliminarse)
        <form method="POST" action="{{ route('muebles.destroy', $mueble->Id_Mueble) }}"
              data-confirmar="eliminar" data-confirmar-titulo="¿Estás seguro de eliminar «{{ $mueble->Nombre_Mueble }}»?"
              data-confirmar-texto="También se borran sus facturas y su registro de inventario.">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Eliminar</button>
        </form>
    @endif
@endsection

@section('content')
    @php
        $estado = EstadoMueble::tryFrom((string) $mueble->Estado_Mueble);
        $inventario = $mueble->inventario;
        $resguardoActivo = $mueble->resguardos->first(fn ($resguardo) => $resguardo->Estado_Resguardo === EstadoResguardo::Activo);
    @endphp

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card p-6">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-bold">Datos del mueble</h2>
                    @if ($estado)
                        <span class="badge {{ $estado->badgeClasses() }} text-sm">{{ $estado->label() }}</span>
                    @endif
                </div>

                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    @foreach ([
                        'Código' => $mueble->Codigo_Mueble,
                        'Categoría' => $mueble->Categoria,
                        'Marca' => $mueble->Marca_Mueble,
                        'Modelo' => $mueble->Modelo_Mueble,
                        'Área' => $mueble->area ? $mueble->area->Nombre_Area.($mueble->area->edificio ? ' · '.$mueble->area->edificio->Nombre_Edificio : '') : null,
                        'Ubicación exacta' => $mueble->Descri_ubicacion,
                        'Responsable' => $mueble->usuario?->nombreCompleto(),
                        'Fecha de registro' => $mueble->FechReg_Mueble ? \Illuminate\Support\Carbon::parse($mueble->FechReg_Mueble)->format('d/m/Y') : null,
                    ] as $etiqueta => $valor)
                        <div>
                            <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">{{ $etiqueta }}</dt>
                            <dd class="mt-1">{{ $valor ?: '—' }}</dd>
                        </div>
                    @endforeach
                    @if ($mueble->Descripcion_Mueble)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Descripción</dt>
                            <dd class="mt-1">{{ $mueble->Descripcion_Mueble }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="card overflow-hidden">
                <h2 class="border-b border-slate-200 px-6 py-4 text-lg font-bold">Resguardos</h2>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($mueble->resguardos as $resguardo)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3">
                            <div>
                                <p class="font-semibold text-dorado">{{ Resguardo::formatearFolio($resguardo->Folio_Resguardo, substr((string) $resguardo->Fech_Resguardo, 0, 10)) }}</p>
                                <p class="text-slate-600">{{ $resguardo->usuario?->nombreCompleto() ?? 'Sin resguardante' }} · {{ \Illuminate\Support\Carbon::parse($resguardo->Fech_Resguardo)->format('d/m/Y') }}</p>
                            </div>
                            <span class="badge {{ $resguardo->Estado_Resguardo->badgeClasses() }}">{{ $resguardo->Estado_Resguardo->label() }}</span>
                        </li>
                    @empty
                        <li class="px-6 py-8 text-center text-slate-500">Este mueble no tiene resguardos.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-6">
                <h2 class="mb-1 text-lg font-bold">Etiqueta QR</h2>
                <p class="mb-4 text-sm text-slate-500">Imprímela y pégala en el mueble: al escanearla se abre esta ficha.</p>
                <div class="flex items-center gap-4">
                    {{-- SVG generado en el servidor por CodigoQrRepository; fondo blanco también en modo oscuro para que se lea. --}}
                    <div class="shrink-0 rounded-lg bg-papel p-2 ring-1 ring-slate-200 [&_svg]:size-32" role="img" aria-label="Código QR de {{ $mueble->Codigo_Mueble }}">{!! $codigoQr !!}</div>
                    <div class="flex flex-col gap-2">
                        <a href="{{ route('muebles.etiquetas', ['ids' => [$mueble->Id_Mueble]]) }}" class="btn btn-primary">Imprimir etiqueta</a>
                        <a href="{{ route('muebles.etiquetas.pdf', ['ids' => [$mueble->Id_Mueble]]) }}" target="_blank" rel="noopener" class="btn btn-secondary">Abrir etiqueta en PDF</a>
                        <a href="{{ route('muebles.qr', $mueble->Id_Mueble) }}" class="btn btn-secondary">Descargar QR</a>
                    </div>
                </div>
            </div>

            <div class="card p-6">
                <h2 class="mb-4 text-lg font-bold">Inventario</h2>
                @if ($inventario)
                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Folio</dt>
                            <dd class="mt-1 font-semibold text-dorado">{{ $inventario->Folio_Inven }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Piezas</dt>
                            <dd class="mt-1 text-2xl font-bold text-institucional">{{ $inventario->Cantidad_Inven }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Estado</dt>
                            <dd class="mt-1"><span class="badge {{ $inventario->Estado_Inven->badgeClasses() }}">{{ $inventario->Estado_Inven->label() }}</span></dd>
                        </div>
                        @if ($resguardoActivo)
                            <div>
                                <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Resguardado por</dt>
                                <dd class="mt-1">{{ $resguardoActivo->usuario?->nombreCompleto() ?? '—' }}</dd>
                            </div>
                        @endif
                    </dl>
                @else
                    <p class="text-sm text-slate-500">
                        {{ $estado === EstadoMueble::EnRevision ? 'Entrará al inventario cuando se apruebe su ingreso.' : 'Este mueble no está en el inventario.' }}
                    </p>
                @endif
            </div>

            <div class="card p-6">
                <h2 class="mb-4 text-lg font-bold">Facturas de compra</h2>
                <ul class="space-y-2 text-sm">
                    @forelse ($mueble->facturas as $factura)
                        <li>
                            <a href="{{ route('muebles.facturas.ver', [$mueble->Id_Mueble, $factura->Id_Factura]) }}" target="_blank" rel="noopener"
                               class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 transition duration-150 hover:border-institucional hover:bg-institucional/5 motion-reduce:transition-none">
                                <span class="badge {{ $factura->esPdf() ? 'bg-guinda/10 text-guinda ring-guinda' : 'bg-institucional/10 text-institucional ring-institucional' }}">{{ $factura->esPdf() ? 'PDF' : 'Imagen' }}</span>
                                <span class="min-w-0 flex-1 truncate font-semibold">{{ $factura->Nombre_Original }}</span>
                                <span class="text-xs text-slate-500">{{ $factura->pesoLegible() }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="text-slate-500">Sin facturas. Puedes subirlas al editar el mueble.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
