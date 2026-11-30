@extends('layouts.invitado')

@section('title', 'Ingresa tu código')
@section('subtitle', 'Escribe el código de 6 números que te enviamos por correo y crea tu nueva contraseña.')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5" novalidate>
        @csrf

        <div>
            <label for="correo" class="form-label">Correo electrónico</label>
            <input id="correo" name="correo" type="email" value="{{ old('correo', $correo) }}"
                   class="form-input @error('correo') border-guinda @enderror"
                   autocomplete="email" required @unless (old('correo', $correo)) autofocus @endunless
                   @error('correo') aria-invalid="true" aria-describedby="correo-error" @enderror>
            @error('correo')
                <p id="correo-error" class="form-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="codigo" class="form-label">Código de verificación</label>
            <input id="codigo" name="codigo" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                   autocomplete="one-time-code" required placeholder="••••••"
                   @if (old('correo', $correo)) autofocus @endif
                   class="form-input text-center font-mono text-2xl font-bold tracking-[0.6em] @error('codigo') border-guinda @enderror"
                   @error('codigo') aria-invalid="true" aria-describedby="codigo-error" @enderror>
            @error('codigo')
                <p id="codigo-error" class="form-error" role="alert">{{ $message }}</p>
            @else
                <p class="mt-1 text-xs text-slate-500">El código vence 15 minutos después de enviarse.</p>
            @enderror
        </div>

        <div>
            <label for="contrasena" class="form-label">Nueva contraseña</label>
            <input id="contrasena" name="contrasena" type="password"
                   class="form-input @error('contrasena') border-guinda @enderror"
                   autocomplete="new-password" required
                   @error('contrasena') aria-invalid="true" aria-describedby="contrasena-error" @enderror>
            <x-requisitos-contrasena campo="contrasena" />
            @error('contrasena')
                <p id="contrasena-error" class="form-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contrasena_confirmation" class="form-label">Confirmar nueva contraseña</label>
            <input id="contrasena_confirmation" name="contrasena_confirmation" type="password"
                   class="form-input" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary w-full py-2.5">Cambiar contraseña</button>
    </form>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-2 text-sm">
        <a href="{{ route('login') }}" class="font-semibold text-institucional transition duration-150 hover:text-oscuro hover:underline focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none">
            ← Volver a iniciar sesión
        </a>
        <a href="{{ route('password.request') }}" class="text-slate-500 transition duration-150 hover:text-institucional hover:underline motion-reduce:transition-none">
            ¿No te llegó? Pedir otro código
        </a>
    </div>
@endsection

@push('scripts')
    <script>
        // Solo deja escribir números en el código (también al pegarlo).
        document.getElementById('codigo').addEventListener('input', (evento) => {
            evento.target.value = evento.target.value.replace(/\D/g, '').slice(0, 6);
        });
    </script>
@endpush
