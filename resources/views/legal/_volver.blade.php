{{-- Regresar al sistema o al inicio de sesión, según haya sesión iniciada. --}}
<div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-5 text-sm">
    @auth
        <a href="{{ route('inicio') }}" class="btn btn-secondary">← Volver al sistema</a>
    @else
        <a href="{{ route('login') }}" class="btn btn-secondary">← Ir a iniciar sesión</a>
    @endauth
    <p class="text-slate-500">Última actualización: 21 de diciembre de 2026</p>
</div>
