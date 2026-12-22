@extends('layouts.app')

@section('eyebrow', 'Reportes')
@section('title', 'Generador de reportes')

@section('content')
    @php
        $moduloActual = old('modulo', $parametros['modulo']);
        $columnasActuales = old('columnas', $parametros['columnas']);
        $estadoActual = old('estado', $parametros['estado']);
        $tipoActual = old('tipo', $parametros['tipo']);
        $personaActual = old('persona', $parametros['persona'] ?? null);
    @endphp

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Formulario para armar el reporte --}}
        <form method="POST" action="{{ route('reportes.vista-previa') }}" id="form-generador" class="card space-y-6 p-6 lg:col-span-2" novalidate>
            @csrf

            <fieldset>
                <legend class="form-label">¿De qué es el reporte?</legend>
                <div class="flex flex-wrap gap-3">
                    @foreach ($modulos as $modulo)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold transition duration-150 has-checked:border-institucional has-checked:bg-institucional/10 has-checked:text-institucional motion-reduce:transition-none">
                            <input type="radio" name="modulo" value="{{ $modulo->value }}" class="accent-institucional" data-cambia-modulo
                                   @checked($moduloActual === $modulo->value)>
                            {{ $modulo->label() }}
                        </label>
                    @endforeach
                </div>
                @error('modulo') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </fieldset>

            <fieldset>
                <legend class="form-label">Periodo</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="fecha_inicio" class="text-xs font-semibold text-slate-500">Desde</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-input mt-1"
                               value="{{ old('fecha_inicio', $parametros['fecha_inicio']) }}">
                        @error('fecha_inicio') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fecha_fin" class="text-xs font-semibold text-slate-500">Hasta</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" class="form-input mt-1"
                               value="{{ old('fecha_fin', $parametros['fecha_fin']) }}">
                        @error('fecha_fin') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-2 flex flex-wrap gap-2 text-xs">
                    @foreach (['mes' => 'Este mes', 'mes-anterior' => 'Mes anterior', 'anio' => 'Este año', 'todo' => 'Todo'] as $atajo => $texto)
                        <button type="button" data-periodo="{{ $atajo }}"
                                class="rounded-full border border-slate-300 px-3 py-1 font-semibold text-slate-600 transition duration-150 hover:border-institucional hover:text-institucional focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none">
                            {{ $texto }}
                        </button>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($modulos as $modulo)
                    <div data-solo-modulo="{{ $modulo->value }}">
                        <label for="estado-{{ $modulo->value }}" class="form-label">Estado</label>
                        <select id="estado-{{ $modulo->value }}" name="estado" class="form-input">
                            <option value="">Todos</option>
                            @foreach ($modulo->estados() as $estado)
                                <option value="{{ $estado->value }}" @selected($moduloActual === $modulo->value && $estadoActual === $estado->value)>{{ $estado->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div data-solo-modulo="movimientos">
                    <label for="tipo" class="form-label">Tipo de movimiento</label>
                    <select id="tipo" name="tipo" class="form-input">
                        <option value="">Todos</option>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo->value }}" @selected($tipoActual === $tipo->value)>{{ $tipo->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div data-solo-modulo="resguardos">
                    <label for="persona" class="form-label">Persona responsable</label>
                    <select id="persona" name="persona" class="form-input @error('persona') border-guinda @enderror">
                        <option value="">Todas las personas</option>
                        @foreach ($personas as $persona)
                            <option value="{{ $persona->id_usuario }}" @selected((string) $personaActual === (string) $persona->id_usuario)>{{ $persona->nombre_completo }}</option>
                        @endforeach
                    </select>
                    @error('persona') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                </div>
                @error('estado') <p class="form-error sm:col-span-2" role="alert">{{ $message }}</p> @enderror
            </div>

            <fieldset>
                <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                    <legend class="form-label mb-0">Datos que incluye el reporte</legend>
                    <div class="flex gap-3 text-xs font-semibold">
                        <button type="button" data-columnas="todas" class="text-institucional hover:underline">Marcar todas</button>
                        <button type="button" data-columnas="ninguna" class="text-slate-500 hover:underline">Quitar todas</button>
                    </div>
                </div>
                @foreach ($modulos as $modulo)
                    <div data-solo-modulo="{{ $modulo->value }}" class="grid gap-2 sm:grid-cols-3">
                        @foreach ($modulo->columnas() as $clave => $etiqueta)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm transition duration-150 has-checked:border-institucional/50 has-checked:bg-institucional/5 motion-reduce:transition-none">
                                <input type="checkbox" name="columnas[]" value="{{ $clave }}" class="size-4 accent-institucional"
                                       @checked($moduloActual === $modulo->value ? in_array($clave, $columnasActuales, true) : in_array($clave, $modulo->columnasPredeterminadas(), true))>
                                {{ $etiqueta }}
                            </label>
                        @endforeach
                    </div>
                @endforeach
                @error('columnas') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </fieldset>

            <div>
                <label for="nombre" class="form-label">Nombre del reporte <span class="font-normal text-slate-500">(para guardarlo)</span></label>
                <input type="text" id="nombre" name="nombre" maxlength="100" class="form-input"
                       value="{{ old('nombre', $parametros['nombre']) }}" placeholder="Ej. Bajas del primer semestre">
                @error('nombre')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @else
                    <p class="mt-1 text-xs text-slate-500">Al guardarlo recibe un folio único que no se repite (el siguiente será <strong class="text-dorado">{{ $siguienteFolio }}</strong>).</p>
                @enderror
            </div>

            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-5">
                <button type="submit" formaction="{{ route('reportes.guardar') }}" class="btn btn-secondary">Guardar reporte</button>
                <button type="submit" class="btn btn-secondary">Vista previa</button>
                <button type="submit" formaction="{{ route('reportes.descargar') }}" formtarget="_blank" name="formato" value="pdf" class="btn btn-danger">Abrir PDF</button>
                <button type="submit" formaction="{{ route('reportes.descargar') }}" data-descarga name="formato" value="xlsx" class="btn bg-lima text-oscuro hover:bg-lima/80 focus-visible:ring-lima">Descargar Excel</button>
            </div>
        </form>

        {{-- Reportes guardados del usuario --}}
        <aside class="card h-fit overflow-hidden">
            <div class="bg-institucional px-5 py-3">
                <h2 class="text-sm font-bold tracking-wide text-white uppercase">Mis reportes guardados</h2>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($guardados as $guardado)
                    <li @class(['px-5 py-4', 'bg-institucional/5' => $idGuardado === $guardado->Id_Reporte])>
                        <p class="text-xs font-bold text-dorado">{{ $guardado->Folio_Reporte }}</p>
                        <a href="{{ route('reportes.index', ['guardado' => $guardado->Id_Reporte]) }}" class="font-semibold text-oscuro hover:text-institucional hover:underline">
                            {{ $guardado->Nombre_Reporte }}
                        </a>
                        <p class="text-xs text-slate-500">
                            {{ $guardado->Modulo->label() }} ·
                            {{ app(\App\Repositories\ReporteRepository::class)->describirPeriodo($guardado->Fecha_Inicio?->toDateString(), $guardado->Fecha_Fin?->toDateString()) }}
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-3 text-xs font-semibold">
                            <a href="{{ route('reportes.guardado.descargar', [$guardado->Id_Reporte, 'pdf']) }}" target="_blank" rel="noopener" class="text-guinda hover:underline">PDF</a>
                            <a href="{{ route('reportes.guardado.descargar', [$guardado->Id_Reporte, 'xlsx']) }}" class="text-institucional hover:underline">Excel</a>
                            <form method="POST" action="{{ route('reportes.guardado.eliminar', $guardado->Id_Reporte) }}" class="ml-auto"
                                  data-confirmar="eliminar" data-confirmar-titulo="¿Eliminar el reporte guardado «{{ $guardado->Nombre_Reporte }}»?"
                                  data-confirmar-texto="Solo se borra la configuración; los datos del sistema no cambian.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-slate-400 hover:text-guinda hover:underline">Eliminar</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">
                        Aún no tienes reportes guardados. Arma uno, ponle nombre y presiona «Guardar reporte».
                    </li>
                @endforelse
            </ul>
            {{ $guardados->onEachSide(0)->links() }}
        </aside>
    </div>

    {{-- Vista previa --}}
    @if ($reporte)
        <section class="card mt-6" aria-labelledby="titulo-vista-previa">
            <div class="flex flex-wrap items-end justify-between gap-2 border-b border-slate-200 p-5">
                <div>
                    <p class="text-xs font-bold tracking-widest text-institucional uppercase">
                        Vista previa @if ($reporte['folio']) · <span class="text-dorado">{{ $reporte['folio'] }}</span> @endif
                    </p>
                    <h2 id="titulo-vista-previa" class="text-lg font-bold">{{ $reporte['titulo'] }}</h2>
                    <p class="text-sm text-slate-500">{{ $reporte['periodo'] }} · {{ $reporte['total'] }} registro(s)</p>
                    @if (count($reporte['filas']) > config('app.por_pagina'))
                        <p class="mt-1 text-xs text-dorado">
                            La vista previa muestra los primeros {{ config('app.por_pagina') }} registros; el PDF y el Excel incluyen todos.
                        </p>
                    @endif
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                        <tr>
                            @foreach ($reporte['encabezados'] as $encabezado)
                                <th class="px-4 py-3 whitespace-nowrap">{{ $encabezado }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($reporte['filas'] as $fila)
                            <tr class="hover:bg-slate-50">
                                @foreach ($fila as $valor)
                                    <td class="px-4 py-2.5">{{ $valor }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($reporte['encabezados']) }}" class="px-4 py-12 text-center text-slate-500">
                                    No hay registros en ese periodo con los filtros elegidos.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
    <script>
        (() => {
            const formulario = document.getElementById('form-generador');
            const inicio = document.getElementById('fecha_inicio');
            const fin = document.getElementById('fecha_fin');

            // Muestra solo los campos del módulo elegido; los ocultos se desactivan para no enviarse.
            const aplicarModulo = () => {
                const modulo = formulario.querySelector('[data-cambia-modulo]:checked')?.value;
                formulario.querySelectorAll('[data-solo-modulo]').forEach((bloque) => {
                    const activo = bloque.dataset.soloModulo === modulo;
                    bloque.classList.toggle('hidden', !activo);
                    bloque.querySelectorAll('input, select').forEach((campo) => { campo.disabled = !activo; });
                });
            };

            formulario.querySelectorAll('[data-cambia-modulo]').forEach((radio) => radio.addEventListener('change', aplicarModulo));
            aplicarModulo();

            // Atajos de periodo.
            const iso = (fecha) => new Date(fecha.getTime() - fecha.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
            formulario.querySelectorAll('[data-periodo]').forEach((boton) => boton.addEventListener('click', () => {
                const hoy = new Date();
                const rangos = {
                    'mes': [new Date(hoy.getFullYear(), hoy.getMonth(), 1), hoy],
                    'mes-anterior': [new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1), new Date(hoy.getFullYear(), hoy.getMonth(), 0)],
                    'anio': [new Date(hoy.getFullYear(), 0, 1), hoy],
                    'todo': [null, null],
                };
                const [desde, hasta] = rangos[boton.dataset.periodo];
                inicio.value = desde ? iso(desde) : '';
                fin.value = hasta ? iso(hasta) : '';
            }));

            // Marcar o quitar todas las columnas del módulo visible.
            formulario.querySelectorAll('[data-columnas]').forEach((boton) => boton.addEventListener('click', () => {
                formulario.querySelectorAll('[data-solo-modulo]:not(.hidden) input[name="columnas[]"]')
                    .forEach((casilla) => { casilla.checked = boton.dataset.columnas === 'todas'; });
            }));
        })();
    </script>
@endpush
