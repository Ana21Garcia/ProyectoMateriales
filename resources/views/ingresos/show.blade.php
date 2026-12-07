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
                        <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Factura</dt>
                        <dd class="mt-1">{{ $ingreso->Factura_Ingreso ?? '—' }}</dd>
                    </div>
                    @if ($ingreso->FechaVal_Ingreso)
                        <div>
                            <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Revisado el</dt>
                            <dd class="mt-1">{{ $ingreso->FechaVal_Ingreso->format('d/m/Y') }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            @unless ($ingreso->Estatus?->esFinal())
                <div class="card p-6">
                    <h2 class="mb-2 text-lg font-bold">Revisión</h2>
                    <p class="mb-4 text-sm text-slate-500">Al aprobarlo, el mueble queda disponible en el inventario. Al rechazarlo, se marca como baja.</p>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('ingresos.estado', $ingreso->Id_Ingreso) }}">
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
