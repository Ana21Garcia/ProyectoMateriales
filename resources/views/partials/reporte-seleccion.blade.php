{{--
    Botones de reporte general (PDF o Excel) para los listados. Envían las
    casillas marcadas (inputs name="ids[]" con form="{{ $formulario }}").
    Variables: $formulario (id del form) y $ruta.
--}}
<form id="{{ $formulario }}" method="GET" action="{{ $ruta }}" data-reporte-seleccion
      class="flex items-center overflow-hidden rounded-lg border border-slate-300 bg-white">
    <span class="flex items-center gap-2 px-3 text-sm font-semibold text-slate-600">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 12v6"/><path d="m9 15 3 3 3-3"/></svg>
        Reporte general (<span data-contador>0</span>)
    </span>
    <button type="submit" name="formato" value="pdf" disabled data-boton-reporte formtarget="_blank"
            class="border-l border-slate-300 px-3 py-2 text-sm font-semibold text-guinda transition duration-150 hover:bg-guinda/5 disabled:cursor-not-allowed disabled:opacity-40 motion-reduce:transition-none"
            title="Marca las casillas de la tabla para elegir qué incluir">PDF</button>
    <button type="submit" name="formato" value="xlsx" disabled data-boton-reporte data-descarga
            class="border-l border-slate-300 px-3 py-2 text-sm font-semibold text-institucional transition duration-150 hover:bg-institucional/5 disabled:cursor-not-allowed disabled:opacity-40 motion-reduce:transition-none"
            title="Marca las casillas de la tabla para elegir qué incluir">Excel</button>
</form>
