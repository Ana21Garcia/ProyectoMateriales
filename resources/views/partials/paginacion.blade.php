{{--
    Paginación de los listados (se registra como vista predeterminada en AppServiceProvider).
    Muestra el rango de registros y los enlaces a cada página con la paleta institucional.
--}}
@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-sm" aria-label="Paginación">
        <p class="text-slate-500">
            Mostrando <span class="font-semibold text-oscuro">{{ $paginator->firstItem() }}</span>
            a <span class="font-semibold text-oscuro">{{ $paginator->lastItem() }}</span>
            de <span class="font-semibold text-oscuro">{{ $paginator->total() }}</span> registros
        </p>

        @php
            $clasesBase = 'inline-flex min-w-9 items-center justify-center rounded-lg px-3 py-1.5 font-semibold transition duration-150 ease-in-out focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none';
            $clasesEnlace = $clasesBase.' text-institucional hover:bg-institucional/10';
            $clasesInactivo = $clasesBase.' cursor-not-allowed text-slate-300';
        @endphp

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $clasesInactivo }}" aria-disabled="true">‹ Anterior</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $clasesEnlace }}">‹ Anterior</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="{{ $clasesInactivo }}" aria-disabled="true">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $pagina => $url)
                        <li>
                            @if ($pagina == $paginator->currentPage())
                                <span class="{{ $clasesBase }} bg-institucional text-white" aria-current="page">{{ $pagina }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $clasesEnlace }}" aria-label="Ir a la página {{ $pagina }}">{{ $pagina }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $clasesEnlace }}">Siguiente ›</a>
                @else
                    <span class="{{ $clasesInactivo }}" aria-disabled="true">Siguiente ›</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
