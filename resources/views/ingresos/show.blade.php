@extends('layouts.app')
@use('App\Enums\EstadoIngreso')

@section('eyebrow', 'Ingresos')
@section('title', "Ingreso #{$ingreso->Id_Ingreso}")

@section('actions')
    <a href="{{ route('ingresos.index') }}" class="btn btn-secondary">← Volver</a>
@endsection

@section('content')
    @php($mueble = $ingreso->mueble)

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold">Mueble ingresado</h2>
                @if ($ingreso->Estatus)
                    <span class="badge {{ $ingreso->Estatus->badgeClasses() }} text-sm">{{ $ingreso->Estatus->label() }}</span>
                @endif
            </div>

            @if ($mueble)
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Nombre</dt>
                        <dd class="mt-1 font-semibold">{{ $mueble->Nombre_Mueble }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Código</dt>
                        <dd class="mt-1 font-semibold text-dorado">{{ $mueble->Codigo_Mueble ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Categoría</dt>
                        <dd class="mt-1">{{ $mueble->Categoria ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Marca</dt>
                        <dd class="mt-1">{{ $mueble->Marca_Mueble ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Área</dt>
                        <dd class="mt-1">{{ $mueble->area?->Nombre_Area ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Estado del mueble</dt>
                        <dd class="mt-1">{{ $mueble->Estado_Mueble ?? '—' }}</dd>
                    </div>
                    @if ($mueble->Descripcion_Mueble)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Descripción</dt>
                            <dd class="mt-1">{{ $mueble->Descripcion_Mueble }}</dd>
                        </div>
                    @endif
                </dl>
            @else
                <p class="text-sm text-slate-500">El mueble de este ingreso ya no existe.</p>
            @endif
        </div>

        <div class="space-y-6">
            <div class="card p-6">
                <h2 class="mb-4 text-lg font-bold">Datos del ingreso</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Fecha</dt>
                        <dd class="mt-1">{{ $ingreso->Fecha_Ingreso->format('d/m/Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Responsable</dt>
                        <dd class="mt-1">{{ $ingreso->usuario?->nombreCompleto() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Precio</dt>
                        <dd class="mt-1">${{ number_format((float) $ingreso->Precio, 2) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Procedencia</dt>
                        <dd class="mt-1">{{ $ingreso->Procedencia_Ingreso ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Número de factura</dt>
                        <dd class="mt-1">{{ $ingreso->Factura_Ingreso ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Archivo de la factura</dt>
                        <dd class="mt-1">
                            <ul class="space-y-2">
                                @forelse ($mueble?->facturas ?? [] as $factura)
                                    <li>
                                        <a href="{{ route('muebles.facturas.ver', [$mueble->Id_Mueble, $factura->Id_Factura]) }}" target="_blank" rel="noopener"
                                           class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 transition duration-150 hover:border-institucional hover:bg-institucional/5 motion-reduce:transition-none">
                                            <span class="badge {{ $factura->esPdf() ? 'bg-guinda/10 text-guinda ring-guinda' : 'bg-institucional/10 text-institucional ring-institucional' }}">{{ $factura->esPdf() ? 'PDF' : 'Imagen' }}</span>
                                            <span class="min-w-0 flex-1 truncate font-semibold">{{ $factura->Nombre_Original }}</span>
                                            <span class="text-xs text-slate-500">{{ $factura->pesoLegible() }}</span>
                                        </a>
                                    </li>
                                @empty
                                    <li class="text-slate-500">
                                        Sin archivo.
                                        @if ($mueble)
                                            <a href="{{ route('muebles.edit', $mueble->Id_Mueble) }}" class="font-semibold text-institucional hover:underline">Subirlo desde el mueble</a>
                                        @endif
                                    </li>
                                @endforelse
                            </ul>
                        </dd>
                    </div>
                    @if ($ingreso->FechaVal_Ingreso)
                        <div>
                            <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Revisado el</dt>
                            <dd class="mt-1">{{ $ingreso->FechaVal_Ingreso->format('d/m/Y') }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            @if (! $ingreso->Estatus?->esFinal() && auth()->user()->cannot('validar'))
                <div class="card border-l-4 border-dorado p-6" role="status">
                    <h2 class="mb-2 text-lg font-bold">Pendiente de autorización</h2>
                    <p class="text-sm text-slate-600">Un administrador debe aprobar o rechazar este ingreso. Mientras tanto, el mueble no aparece como disponible en el inventario.</p>
                </div>
            @endif

            @unless ($ingreso->Estatus?->esFinal() || auth()->user()->cannot('validar'))
                <div class="card p-6">
                    <h2 class="mb-2 text-lg font-bold">Revisión</h2>
                    <p class="mb-4 text-sm text-slate-500">Al aprobarlo, el mueble queda disponible en el inventario. Al rechazarlo, se marca como baja.</p>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('ingresos.estado', $ingreso->Id_Ingreso) }}"
                              data-confirmar="guardar" data-confirmar-boton="Sí, aprobar" data-confirmar-titulo="¿Estás seguro de aprobar este ingreso?" data-confirmar-texto="El mueble quedará disponible en el inventario.">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="estado" value="{{ EstadoIngreso::Aprobado->value }}">
                            <button type="submit" class="btn btn-primary">Aprobar</button>
                        </form>
                        <form method="POST" action="{{ route('ingresos.estado', $ingreso->Id_Ingreso) }}"
                              data-confirmar="aviso" data-confirmar-titulo="¿Estás seguro de rechazar este ingreso?"
                              data-confirmar-texto="El mueble se marcará como baja y el ingreso ya no se podrá cambiar.">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="estado" value="{{ EstadoIngreso::Rechazado->value }}">
                            <button type="submit" class="btn btn-danger">Rechazar</button>
                        </form>
                    </div>
                </div>
            @endunless
        </div>
    </div>
@endsection
