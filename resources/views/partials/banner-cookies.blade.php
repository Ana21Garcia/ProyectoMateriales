{{--
    Aviso de cookies con «Aceptar» y «Rechazar» (resources/js/cookies.js).
    Está oculto hasta que el JavaScript confirma que la persona todavía no ha elegido.
--}}
<section data-banner-cookies hidden role="region" aria-labelledby="cookies-titulo" aria-describedby="cookies-texto"
         class="fixed inset-x-0 bottom-0 z-50 border-t-4 border-lima bg-oscuro text-white shadow-2xl print:hidden">
    <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
        <div class="max-w-3xl">
            <h2 id="cookies-titulo" class="text-base font-bold">Uso de cookies en este sistema</h2>
            <p id="cookies-texto" class="mt-1 text-sm leading-relaxed text-white/90">
                Usamos cookies <strong>necesarias</strong> para mantener tu sesión iniciada y proteger los formularios, y cookies
                <strong>de preferencias</strong> para recordar opciones como el modo claro u oscuro. No usamos cookies de publicidad
                ni compartimos tu información con terceros.
                <a href="{{ route('legal.privacidad') }}#cookies" class="font-semibold text-lima underline underline-offset-2 hover:text-white">Más información</a>
            </p>
        </div>
        <div class="flex shrink-0 flex-col gap-3 sm:flex-row">
            <button type="button" data-cookies="rechazadas"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border-2 border-white bg-transparent px-6 py-2.5 text-base font-bold text-white transition duration-150 ease-in-out hover:bg-white hover:text-oscuro focus-visible:ring-2 focus-visible:ring-lima focus-visible:ring-offset-2 focus-visible:ring-offset-oscuro focus-visible:outline-none motion-reduce:transition-none">
                Rechazar
            </button>
            <button type="button" data-cookies="aceptadas"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border-2 border-lima bg-lima px-6 py-2.5 text-base font-bold text-oscuro transition duration-150 ease-in-out hover:bg-white hover:border-white focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-oscuro focus-visible:outline-none motion-reduce:transition-none">
                Aceptar
            </button>
        </div>
    </div>
</section>
