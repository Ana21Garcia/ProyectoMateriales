@extends('layouts.app')
@use('App\Models\Resguardo')
@use('Illuminate\Support\Carbon')

@section('eyebrow', 'Mi cuenta')
@section('title', 'Mi perfil')

@section('actions')
    <a href="{{ route('ajustes.editar') }}" class="btn btn-primary">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
        Editar perfil
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- Información del perfil --}}
        <section class="card overflow-hidden" aria-labelledby="titulo-perfil">
            <div class="h-20 bg-institucional"></div>
            <div class="flex flex-wrap items-end gap-5 px-6 pb-6">
                <x-avatar :perfil="$perfilActual" class="-mt-12 size-28 text-3xl ring-4 ring-white" />
                <div class="min-w-0 flex-1 pt-3">
                    <h2 id="titulo-perfil" class="text-2xl font-bold">{{ $perfilActual->nombre_completo }}</h2>
                    <div class="mt-1 flex flex-wrap gap-1.5">
                        @forelse ($roles as $rol)
                            <span class="badge bg-institucional/10 text-institucional ring-institucional">{{ $rol }}</span>
                        @empty
                            <span class="text-sm text-slate-500">Sin rol asignado</span>
                        @endforelse
                    </div>
                </div>
            </div>

            <dl class="grid gap-4 border-t border-slate-100 px-6 py-5 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Correo para iniciar sesión</dt>
                    <dd class="mt-1 font-semibold break-all">{{ $perfilActual->correo_usuario }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Área de adscripción</dt>
                    <dd class="mt-1">{{ $perfilActual->area_adscripcion ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold tracking-wide text-slate-500 uppercase">Estatus</dt>
                    <dd class="mt-1">
                        <span class="badge {{ $perfilActual->estatus === 'Activo' ? 'bg-lima/30 text-oscuro ring-lima' : 'bg-slate-100 text-slate-500 ring-slate-300' }}">{{ $perfilActual->estatus ?? '—' }}</span>
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Resumen --}}
        <section aria-labelledby="titulo-resumen">
            <h2 id="titulo-resumen" class="sr-only">Resumen</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['valor' => $totales['muebles'], 'texto' => 'Muebles a tu cargo', 'ruta' => route('muebles.index')],
                    ['valor' => $totales['resguardos_a_cargo'], 'texto' => 'Resguardos activos a tu nombre', 'ruta' => route('resguardos.index', ['persona' => $perfilActual->id_usuario])],
                    ['valor' => $totales['resguardos_registrados'], 'texto' => 'Resguardos que registraste', 'ruta' => route('resguardos.index')],
                    ['valor' => $totales['reportes'], 'texto' => 'Reportes guardados', 'ruta' => route('reportes.index')],
                ] as $dato)
                    <a href="{{ $dato['ruta'] }}" class="card group block p-5 transition duration-150 hover:-translate-y-0.5 hover:shadow-md focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                        <p class="text-3xl font-bold text-institucional">{{ $dato['valor'] }}</p>
                        <p class="mt-1 text-sm text-slate-600 group-hover:text-oscuro">{{ $dato['texto'] }}</p>
                    </a>
                @endforeach
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Actividades pendientes --}}
            <section class="card overflow-hidden" aria-labelledby="titulo-pendientes">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
                    <h2 id="titulo-pendientes" class="text-lg font-bold">Actividades pendientes</h2>
                    <span class="badge bg-dorado/15 text-dorado ring-dorado">{{ $pendientes['total_movimientos'] + $pendientes['total_ingresos'] }}</span>
                </div>

                <div class="divide-y divide-slate-100">
                    <div class="px-6 py-4">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-bold text-oscuro">Movimientos en curso ({{ $pendientes['total_movimientos'] }})</h3>
                            <a href="{{ route('movimientos.index', ['estado' => 'en_curso']) }}" class="text-xs font-semibold text-institucional hover:underline">Ver todos</a>
                        </div>
                        <ul class="space-y-2 text-sm">
                            @forelse ($pendientes['movimientos'] as $movimiento)
                                <li>
                                    <a href="{{ route('movimientos.show', $movimiento->Id_mov) }}" class="flex items-center justify-between gap-3 rounded-lg px-2 py-1.5 transition duration-150 hover:bg-slate-50 motion-reduce:transition-none">
                                        <span class="min-w-0">
                                            <span class="block truncate font-semibold">{{ $movimiento->mueble?->Nombre_Mueble ?? 'Mueble eliminado' }}</span>
                                            <span class="block text-xs text-slate-500">{{ $movimiento->Tipo_mov->label() }} · {{ Carbon::parse($movimiento->Fech_mov)->format('d/m/Y') }}</span>
                                        </span>
                                        <span class="badge {{ $movimiento->Estado_mov->badgeClasses() }}">{{ $movimiento->Estado_mov->label() }}</span>
                                    </a>
                                </li>
                            @empty
                                <li class="px-2 text-slate-500">No hay movimientos por completar.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="px-6 py-4">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-bold text-oscuro">Ingresos por aprobar ({{ $pendientes['total_ingresos'] }})</h3>
                            <a href="{{ route('ingresos.index', ['estado' => 'Pendiente']) }}" class="text-xs font-semibold text-institucional hover:underline">Ver todos</a>
                        </div>
                        <ul class="space-y-2 text-sm">
                            @forelse ($pendientes['ingresos'] as $ingreso)
                                <li>
                                    <a href="{{ route('ingresos.show', $ingreso->Id_Ingreso) }}" class="flex items-center justify-between gap-3 rounded-lg px-2 py-1.5 transition duration-150 hover:bg-slate-50 motion-reduce:transition-none">
                                        <span class="min-w-0">
                                            <span class="block truncate font-semibold">{{ $ingreso->mueble?->Nombre_Mueble ?? 'Mueble eliminado' }}</span>
                                            <span class="block text-xs text-slate-500">Ingresó el {{ $ingreso->Fecha_Ingreso->format('d/m/Y') }}</span>
                                        </span>
                                        <span class="badge {{ $ingreso->Estatus->badgeClasses() }}">Pendiente</span>
                                    </a>
                                </li>
                            @empty
                                <li class="px-2 text-slate-500">No hay ingresos por aprobar.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </section>

            {{-- Comentarios recientes (observaciones de los movimientos) --}}
            <section class="card overflow-hidden" aria-labelledby="titulo-comentarios">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 id="titulo-comentarios" class="text-lg font-bold">Comentarios recientes</h2>
                    <p class="text-xs text-slate-500">Observaciones registradas en los movimientos.</p>
                </div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($comentarios as $comentario)
                        <li class="px-6 py-3">
                            <div class="flex items-center justify-between gap-3">
                                <a href="{{ route('movimientos.show', $comentario->Id_mov) }}" class="truncate font-semibold text-institucional hover:underline">
                                    {{ $comentario->mueble?->Nombre_Mueble ?? 'Movimiento #'.$comentario->Id_mov }}
                                </a>
                                <span class="shrink-0 text-xs text-slate-500">{{ Carbon::parse($comentario->Fech_mov)->format('d/m/Y') }}</span>
                            </div>
                            <p class="mt-1 line-clamp-2 whitespace-pre-line text-slate-600">{{ $comentario->Observaciones_mov }}</p>
                        </li>
                    @empty
                        <li class="px-6 py-8 text-center text-slate-500">Aún no hay comentarios.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        {{-- Actividad reciente: resguardos que registró el usuario --}}
        <section class="card overflow-hidden" aria-labelledby="titulo-actividad">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
                <h2 id="titulo-actividad" class="text-lg font-bold">Tu actividad reciente</h2>
                <a href="{{ route('resguardos.index') }}" class="text-xs font-semibold text-institucional hover:underline">Ver tus resguardos</a>
            </div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($actividad as $resguardo)
                    <li>
                        <a href="{{ route('resguardos.show', $resguardo->Folio_Resguardo) }}" class="flex flex-wrap items-center justify-between gap-3 px-6 py-3 transition duration-150 hover:bg-slate-50 motion-reduce:transition-none">
                            <span>
                                Registraste el resguardo
                                <strong class="text-dorado">{{ Resguardo::formatearFolio($resguardo->Folio_Resguardo, substr((string) $resguardo->Fech_Resguardo, 0, 10)) }}</strong>
                                de <strong>{{ $resguardo->mueble?->Nombre_Mueble ?? 'un mueble eliminado' }}</strong>
                                para {{ $resguardo->usuario?->nombreCompleto() ?? '—' }}
                            </span>
                            <span class="flex items-center gap-3">
                                <span class="text-xs text-slate-500">{{ Carbon::parse($resguardo->Fech_Resguardo)->format('d/m/Y') }}</span>
                                <span class="badge {{ $resguardo->Estado_Resguardo->badgeClasses() }}">{{ $resguardo->Estado_Resguardo->label() }}</span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-8 text-center text-slate-500">Todavía no has registrado resguardos.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
