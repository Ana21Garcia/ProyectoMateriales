@extends('layouts.app')

@section('eyebrow', 'Resumen de actividades')
@section('title', 'Inicio')

@php
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $fechaCorta = fn (?\Illuminate\Support\Carbon $fecha): string => $fecha ? $fecha->day.' '.mb_substr($meses[$fecha->month - 1], 0, 3).' '.$fecha->year : 'Sin fecha';
    $hoy = now();

    $tarjetas = [
        ['texto' => 'Muebles activos', 'valor' => $totales['muebles'], 'nota' => $totales['muebles_baja'].' dados de baja', 'url' => route('muebles.index'), 'color' => 'border-institucional'],
        ['texto' => 'Movimientos en curso', 'valor' => $totales['movimientos_en_curso'], 'nota' => $esAdministrador ? 'Esperan tu validación' : 'Esperan validación', 'url' => route('movimientos.index', ['estado' => 'en_curso']), 'color' => 'border-dorado'],
        ['texto' => 'Ingresos pendientes', 'valor' => $totales['ingresos_pendientes'], 'nota' => $esAdministrador ? 'Esperan tu aprobación' : 'Esperan aprobación', 'url' => route('ingresos.index', ['estado' => 'Pendiente']), 'color' => 'border-dorado'],
        ['texto' => 'Mis resguardos activos', 'valor' => $totales['resguardos_activos'], 'nota' => 'Capturados por ti', 'url' => route('resguardos.index', ['estado' => 'activo']), 'color' => 'border-lima'],
    ];

    $accesos = [
        ['texto' => 'Registrar mueble', 'descripcion' => 'Da de alta un mueble nuevo', 'url' => route('muebles.create'),
         'icono' => '<path d="M4 18v3M20 18v3M3 11a2 2 0 0 1 2 2v2h14v-2a2 2 0 1 1 4 0v3a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2Z"/><path d="M5 11V7a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v4"/>'],
        ['texto' => 'Nuevo movimiento', 'descripcion' => 'Traslado, préstamo o baja', 'url' => route('movimientos.create'),
         'icono' => '<path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/>'],
        ['texto' => 'Nuevo resguardo', 'descripcion' => 'Asigna un mueble a una persona', 'url' => route('resguardos.create'),
         'icono' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>'],
        ['texto' => 'Registrar ingreso', 'descripcion' => 'Captura una compra o donación', 'url' => route('ingresos.create'),
         'icono' => '<path d="M21 8 12 3 3 8v8l9 5 9-5Z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/>'],
        ['texto' => 'Generar reporte', 'descripcion' => 'PDF o Excel por periodo', 'url' => route('reportes.index'),
         'icono' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/>'],
        ['texto' => 'Etiquetas QR', 'descripcion' => 'Imprime las etiquetas de los muebles', 'url' => route('muebles.etiquetas'),
         'icono' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>'],
    ];
@endphp

@section('content')
    <p class="-mt-2 mb-6 text-slate-600">
        Hola, <span class="font-semibold text-oscuro">{{ $usuario->nombreCompleto() }}</span>.
        Este es el resumen al {{ $hoy->day }} de {{ $meses[$hoy->month - 1] }} de {{ $hoy->year }}.
    </p>

    {{-- Totales --}}
    <section aria-label="Totales" class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($tarjetas as $tarjeta)
            <a href="{{ $tarjeta['url'] }}"
               class="card border-l-4 {{ $tarjeta['color'] }} p-5 transition duration-200 ease-out hover:shadow-md focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none">
                <p class="text-sm font-semibold text-slate-500">{{ $tarjeta['texto'] }}</p>
                <p class="mt-1 text-3xl font-bold text-oscuro">{{ number_format($tarjeta['valor']) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $tarjeta['nota'] }}</p>
            </a>
        @endforeach
    </section>

    {{-- Validaciones (solo administradores) --}}
    @if ($esAdministrador)
        <section aria-labelledby="titulo-validaciones" class="mb-8">
            <h2 id="titulo-validaciones" class="mb-3 text-lg font-bold">Validaciones pendientes</h2>

            @include('personas._cuentas-por-aprobar', ['desdeInicio' => true])

            <div class="grid gap-4 sm:grid-cols-2">
                <a href="{{ route('movimientos.index', ['estado' => 'en_curso']) }}"
                   class="card flex items-center justify-between gap-4 px-5 py-4 transition duration-200 ease-out hover:shadow-md motion-reduce:transition-none">
                    <span>
                        <span class="block font-semibold">Movimientos por validar</span>
                        <span class="block text-sm text-slate-500">Completa o rechaza los movimientos en curso.</span>
                    </span>
                    <span class="badge bg-dorado/15 text-base text-dorado ring-dorado/30">{{ $totales['movimientos_en_curso'] }}</span>
                </a>
                <a href="{{ route('ingresos.index', ['estado' => 'Pendiente']) }}"
                   class="card flex items-center justify-between gap-4 px-5 py-4 transition duration-200 ease-out hover:shadow-md motion-reduce:transition-none">
                    <span>
                        <span class="block font-semibold">Ingresos por aprobar</span>
                        <span class="block text-sm text-slate-500">Aprueba o rechaza los ingresos pendientes.</span>
                    </span>
                    <span class="badge bg-dorado/15 text-base text-dorado ring-dorado/30">{{ $totales['ingresos_pendientes'] }}</span>
                </a>
            </div>

            @if ($porAprobar->isEmpty())
                <p class="mt-3 text-sm text-slate-500">No hay cuentas nuevas por aprobar.</p>
            @endif
        </section>
    @endif

    {{-- Accesos rápidos --}}
    <section aria-labelledby="titulo-accesos" class="mb-8">
        <h2 id="titulo-accesos" class="mb-3 text-lg font-bold">Accesos rápidos</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($accesos as $acceso)
                <a href="{{ $acceso['url'] }}" data-acceso-rapido
                   class="group card flex items-center gap-4 p-5 transition duration-200 ease-out hover:-translate-y-1 hover:scale-[1.02] hover:border-institucional hover:shadow-xl hover:ring-2 hover:ring-lima/70 focus-visible:-translate-y-1 focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none active:translate-y-0 active:scale-100 motion-reduce:transition-none motion-reduce:hover:translate-y-0 motion-reduce:hover:scale-100">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-institucional/10 text-institucional transition duration-200 group-hover:bg-institucional group-hover:text-white motion-reduce:transition-none">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round" class="size-6" aria-hidden="true">{!! $acceso['icono'] !!}</svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block font-bold text-oscuro">{{ $acceso['texto'] }}</span>
                        <span class="block text-sm text-slate-500">{{ $acceso['descripcion'] }}</span>
                    </span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                         class="ml-auto size-5 shrink-0 text-slate-400 transition duration-200 group-hover:translate-x-1 group-hover:text-institucional motion-reduce:transition-none" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Actividad reciente --}}
    <section aria-labelledby="titulo-actividad" class="card overflow-hidden">
        <div class="px-5 py-4">
            <h2 id="titulo-actividad" class="text-lg font-bold">Actividad reciente</h2>
            <p class="text-sm text-slate-500">Últimos movimientos, ingresos y resguardos que capturaste.</p>
        </div>
        <ul class="divide-y divide-slate-100 border-t border-slate-100">
            @forelse ($actividad as $registro)
                <li>
                    <a href="{{ $registro['url'] }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-3 transition duration-150 hover:bg-slate-50 motion-reduce:transition-none">
                        <span class="w-24 shrink-0 text-xs font-bold tracking-wide text-institucional uppercase">{{ $registro['modulo'] }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold">{{ $registro['descripcion'] }}</span>
                            <span class="block truncate text-sm text-slate-500">{{ $registro['detalle'] }}</span>
                        </span>
                        @if ($registro['estado'])
                            <span class="badge {{ $registro['estado']->badgeClasses() }}">{{ $registro['estado']->label() }}</span>
                        @endif
                        <span class="w-24 shrink-0 text-right text-sm text-slate-500">{{ $fechaCorta($registro['fecha']) }}</span>
                    </a>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-slate-500">Aún no hay actividad registrada.</li>
            @endforelse
        </ul>
    </section>
@endsection
