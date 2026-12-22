@extends('layouts.app')
@use('Illuminate\Support\Carbon')

@section('eyebrow', 'Resguardos')
@section('title', "Resguardo {$resguardo->folio_resguardo}")

@section('actions')
    <a href="{{ route('resguardos.index') }}" class="btn btn-secondary">← Volver</a>
    <a href="{{ route('resguardos.reporte', $resguardo->id_resguardo) }}" target="_blank" rel="noopener" class="btn btn-secondary">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 12v6"/><path d="m9 15 3 3 3-3"/></svg>
        Descargar resguardo
    </a>
    <a href="{{ route('resguardos.edit', $resguardo->id_resguardo) }}" class="btn btn-secondary">Editar</a>
    <form method="POST" action="{{ route('resguardos.destroy', $resguardo->id_resguardo) }}"
          data-confirmar="eliminar" data-confirmar-titulo="¿Estás seguro de eliminar el resguardo {{ $resguardo->folio_resguardo }}?">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">Eliminar</button>
    </form>
@endsection

@section('content')
    @php($mueble = $resguardo->mueble)
    @php($usuario = $resguardo->usuario)

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-5">
                <div>
                    <p class="text-sm text-slate-500">Folio</p>
                    <p class="text-2xl font-bold text-institucional">{{ $resguardo->folio_resguardo }}</p>
                </div>
                <span class="badge {{ $resguardo->estado_resguardo->badgeClasses() }} text-sm">{{ $resguardo->estado_resguardo->label() }}</span>
            </div>

            <dl class="mt-5 grid gap-5 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-slate-500">Fecha del resguardo</dt>
                    <dd class="font-semibold">{{ Carbon::parse($resguardo->fech_resguardo)->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Ubicación</dt>
                    <dd class="font-semibold">{{ $resguardo->ubicacion?->nombre_area }}</dd>
                    <dd class="text-slate-500">{{ $resguardo->ubicacion?->edificio?->nombre_edificio }} · Planta {{ $resguardo->ubicacion?->edificio?->planta }}</dd>
                </div>
            </dl>

            <h2 class="mt-8 mb-3 text-sm font-bold tracking-wide text-oscuro uppercase">Responsable</h2>
            <div class="flex items-center gap-4 rounded-lg bg-slate-50 p-4">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-oscuro font-bold text-lima">
                    {{ mb_substr($usuario?->nombre_usuario ?? '?', 0, 1) }}{{ mb_substr($usuario?->apaterno_usuario ?? '', 0, 1) }}
                </span>
                <div class="text-sm">
                    <p class="font-semibold">{{ $usuario?->nombre_completo }}</p>
                    <p class="text-slate-500">{{ $usuario?->correo_usuario }}</p>
                    <p class="text-slate-500">{{ $usuario?->area_adscripcion }}</p>
                </div>
            </div>
        </div>

        <aside class="card h-fit overflow-hidden">
            <div class="bg-institucional px-5 py-3">
                <h2 class="text-sm font-bold tracking-wide text-white uppercase">Mueble resguardado</h2>
            </div>
            @if ($resguardo->foto_url)
                <button type="button" id="abrir-foto"
                        class="group relative block aspect-4/3 w-full overflow-hidden bg-slate-100 focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none focus-visible:ring-inset"
                        aria-label="Ver foto de {{ $mueble?->nombre_mueble }} en tamaño completo">
                    <img src="{{ $resguardo->foto_url }}" alt="Foto de {{ $mueble?->nombre_mueble }}"
                         class="size-full object-cover transition duration-300 ease-in-out group-hover:scale-105 motion-reduce:transition-none">
                    <span class="absolute right-2 bottom-2 rounded-md bg-oscuro/80 px-2 py-1 text-xs font-semibold text-white opacity-0 transition duration-150 group-hover:opacity-100 group-focus-visible:opacity-100 motion-reduce:transition-none">
                        Ver en grande
                    </span>
                </button>
            @else
                <div class="flex aspect-4/3 w-full flex-col items-center justify-center gap-2 bg-slate-50 text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="size-10" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.09-3.09a2 2 0 0 0-2.82 0L6 21"/>
                    </svg>
                    <p class="text-sm">Sin foto del mueble</p>
                    <a href="{{ route('resguardos.edit', $resguardo->id_resguardo) }}" class="text-sm font-semibold text-institucional hover:underline">Agregar foto</a>
                </div>
            @endif
            <div class="border-b border-slate-100 px-5 py-4">
                <p class="text-lg font-bold">{{ $mueble?->nombre_mueble }}</p>
                <p class="text-xs font-semibold text-dorado">{{ $mueble?->codigo_mueble }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ $mueble?->descripcion_mueble }}</p>
            </div>
            <dl class="divide-y divide-slate-100 text-sm">
                @foreach ([
                    'Categoría' => $mueble?->categoria,
                    'Marca' => $mueble?->marca_mueble,
                    'Modelo' => $mueble?->modelo_mueble,
                    'Estado' => $mueble?->estado_mueble,
                    'Área actual' => $mueble?->area?->nombre_area,
                ] as $etiqueta => $valor)
                    <div class="flex justify-between gap-4 px-5 py-2.5">
                        <dt class="text-slate-500">{{ $etiqueta }}</dt>
                        <dd class="text-right font-medium">{{ $valor ?? '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </aside>
    </div>

    @if ($resguardo->foto_url)
        <dialog id="foto-completa" class="m-auto max-h-[90vh] max-w-[90vw] overflow-hidden rounded-xl bg-transparent p-0 backdrop:bg-oscuro/80">
            <figure class="relative">
                <img src="{{ $resguardo->foto_url }}" alt="Foto de {{ $mueble?->nombre_mueble }}" class="max-h-[85vh] max-w-[90vw] rounded-xl object-contain">
                <figcaption class="mt-2 text-center text-sm font-semibold text-white">{{ $mueble?->nombre_mueble }} · {{ $mueble?->codigo_mueble }}</figcaption>
                <form method="dialog">
                    <button type="submit" class="absolute top-2 right-2 flex size-9 items-center justify-center rounded-full bg-oscuro/80 text-white transition duration-150 hover:bg-oscuro focus-visible:ring-2 focus-visible:ring-lima focus-visible:outline-none motion-reduce:transition-none" aria-label="Cerrar foto">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-5" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </form>
            </figure>
        </dialog>
    @endif
@endsection

@push('scripts')
    <script>
        // Abre la foto en grande; se cierra con el botón, con Escape o al hacer clic fuera.
        (() => {
            const dialogo = document.getElementById('foto-completa');
            if (!dialogo) return;
            document.getElementById('abrir-foto').addEventListener('click', () => dialogo.showModal());
            dialogo.addEventListener('click', (e) => { if (e.target === dialogo) dialogo.close(); });
        })();
    </script>
@endpush
