{{--
    Botón de acción con ícono para las tablas.

    Uso:
      <x-boton-accion icono="ver" :href="route('...')" />
      <x-boton-accion icono="editar" :href="route('...')" />
      <x-boton-accion icono="eliminar" :action="route('...')" confirmar="¿Eliminar?" />
      <x-boton-accion icono="reporte" :href="route('...')" />
      <x-boton-accion icono="resguardos" :href="route('resguardos.index', ['persona' => 1])" />
--}}
@props([
    'icono',
    'href' => null,
    'action' => null,
    'confirmar' => null,
    'etiqueta' => null,
])

@php
    $iconos = [
        'ver' => ['texto' => 'Ver detalle', 'clases' => 'bg-institucional/10 text-institucional hover:bg-institucional hover:text-white focus-visible:ring-institucional'],
        'editar' => ['texto' => 'Editar', 'clases' => 'bg-dorado/15 text-dorado hover:bg-dorado hover:text-white focus-visible:ring-dorado'],
        'eliminar' => ['texto' => 'Eliminar', 'clases' => 'bg-guinda/10 text-guinda hover:bg-guinda hover:text-white focus-visible:ring-guinda'],
        'reporte' => ['texto' => 'Abrir reporte PDF', 'clases' => 'bg-oscuro/10 text-oscuro hover:bg-oscuro hover:text-white focus-visible:ring-oscuro'],
        'resguardos' => ['texto' => 'Ver resguardos', 'clases' => 'bg-lima/30 text-oscuro hover:bg-lima focus-visible:ring-lima'],
    ];

    $config = $iconos[$icono];
    $etiqueta ??= $config['texto'];
    $clases = 'inline-flex size-9 items-center justify-center rounded-lg transition duration-150 ease-in-out focus-visible:ring-2 focus-visible:ring-offset-1 focus-visible:outline-none motion-reduce:transition-none '.$config['clases'];
@endphp

@php
    $svg = match ($icono) {
        'ver' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'editar' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'eliminar' => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/>',
        'reporte' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 12v6"/><path d="m9 15 3 3 3-3"/>',
        'resguardos' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
    };
@endphp

@if ($action)
    <form method="POST" action="{{ $action }}" class="inline-flex"
          data-confirmar="eliminar" data-confirmar-titulo="{{ $confirmar ?? '¿Estás seguro de eliminar la información?' }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="{{ $clases }}" title="{{ $etiqueta }}" aria-label="{{ $etiqueta }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" class="size-4.5" aria-hidden="true">{!! $svg !!}</svg>
        </button>
    </form>
@else
    <a href="{{ $href }}" class="{{ $clases }}" title="{{ $etiqueta }}" aria-label="{{ $etiqueta }}"
       @if ($icono === 'reporte') target="_blank" rel="noopener" @endif>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round" class="size-4.5" aria-hidden="true">{!! $svg !!}</svg>
    </a>
@endif
