{{--
    Asistente de ayuda flotante (comportamiento en resources/js/asistente.js).
    Responde preguntas básicas; lo demás está en el manual de usuario.
--}}
@use('App\Enums\TemaAyuda')

<div data-asistente data-url="{{ route('ayuda.preguntar') }}" data-usuario="{{ auth()->id() }}"
     data-saludo="{{ TemaAyuda::Saludo->respuesta() }}" data-sugerencias='@json(TemaAyuda::sugerencias())'
     class="fixed right-4 bottom-4 z-40 flex flex-col items-end gap-3 sm:right-6 sm:bottom-6">

    <section id="panel-asistente" data-panel role="dialog" aria-modal="false" aria-labelledby="titulo-asistente" hidden
             class="flex max-h-[min(36rem,calc(100vh-7rem))] w-[calc(100vw-2rem)] origin-bottom-right flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl transition duration-200 ease-out data-[visible=false]:translate-y-2 data-[visible=false]:scale-95 data-[visible=false]:opacity-0 sm:w-96 motion-reduce:transition-none">
        <header class="flex items-center gap-3 bg-oscuro px-4 py-3 text-white">
            <span class="flex size-9 items-center justify-center rounded-full bg-lima text-oscuro" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
            </span>
            <div class="min-w-0 flex-1">
                <h2 id="titulo-asistente" class="font-bold">Asistente de ayuda</h2>
                <p class="text-xs text-white/70">Preguntas básicas del sistema</p>
            </div>
            <button type="button" data-limpiar title="Nueva conversación" aria-label="Nueva conversación"
                    class="rounded-lg p-1.5 text-white/70 transition hover:bg-white/10 hover:text-white focus-visible:ring-2 focus-visible:ring-lima focus-visible:outline-none">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
            </button>
            <button type="button" data-cerrar title="Cerrar" aria-label="Cerrar el asistente"
                    class="rounded-lg p-1.5 text-white/70 transition hover:bg-white/10 hover:text-white focus-visible:ring-2 focus-visible:ring-lima focus-visible:outline-none">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </header>
        <div class="h-1 bg-lima"></div>

        <div data-mensajes role="log" aria-live="polite" aria-label="Conversación con el asistente"
             class="flex-1 space-y-3 overflow-y-auto bg-fondo p-4 text-sm"></div>

        <div data-sugerencias class="flex flex-wrap gap-1.5 border-t border-slate-100 bg-white px-4 pt-3"></div>

        <form data-formulario class="flex items-end gap-2 bg-white p-3">
            <label for="pregunta-asistente" class="sr-only">Escribe tu pregunta</label>
            <textarea id="pregunta-asistente" data-pregunta rows="1" maxlength="300" placeholder="Escribe tu pregunta…"
                      class="form-input max-h-28 min-h-10 flex-1 resize-none py-2"></textarea>
            <button type="submit" data-enviar aria-label="Enviar pregunta" title="Enviar"
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-institucional text-white transition duration-150 hover:bg-oscuro focus-visible:ring-2 focus-visible:ring-institucional focus-visible:ring-offset-1 focus-visible:outline-none disabled:opacity-50 motion-reduce:transition-none">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
            </button>
        </form>
    </section>

    <button type="button" data-abrir aria-expanded="false" aria-controls="panel-asistente"
            class="flex items-center gap-2 rounded-full bg-institucional py-3 pr-5 pl-4 font-semibold text-white shadow-lg transition duration-150 ease-in-out hover:-translate-y-0.5 hover:bg-oscuro focus-visible:ring-2 focus-visible:ring-lima focus-visible:ring-offset-2 focus-visible:outline-none motion-reduce:transition-none motion-reduce:hover:translate-y-0">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span class="text-sm">¿Necesitas ayuda?</span>
    </button>
</div>
