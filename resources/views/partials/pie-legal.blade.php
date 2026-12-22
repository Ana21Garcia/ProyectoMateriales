{{-- Enlaces a los documentos legales, en el pie de todas las páginas. --}}
<nav aria-label="Documentos legales" class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-sm">
    <a href="{{ route('legal.privacidad') }}" class="text-white/90 underline-offset-4 transition duration-150 hover:text-lima hover:underline focus-visible:ring-2 focus-visible:ring-lima focus-visible:outline-none motion-reduce:transition-none">Aviso de privacidad y seguridad</a>
    <span aria-hidden="true" class="text-white/40">·</span>
    <a href="{{ route('legal.terminos') }}" class="text-white/90 underline-offset-4 transition duration-150 hover:text-lima hover:underline focus-visible:ring-2 focus-visible:ring-lima focus-visible:outline-none motion-reduce:transition-none">Términos y condiciones</a>
    <span aria-hidden="true" class="text-white/40">·</span>
    <button type="button" data-preferencias-cookies class="text-white/90 underline-offset-4 transition duration-150 hover:text-lima hover:underline focus-visible:ring-2 focus-visible:ring-lima focus-visible:outline-none motion-reduce:transition-none">Preferencias de cookies</button>
</nav>
