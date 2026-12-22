@extends('layouts.invitado')

@section('title', 'Iniciar sesión')
@section('subtitle', 'Ingresa con tu correo electrónico y tu contraseña.')

@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="space-y-5" novalidate>
        @csrf

        <div>
            <label for="correo" class="form-label">Correo electrónico</label>
            <input id="correo" name="correo" type="email" value="{{ old('correo') }}" maxlength="120"
                   class="form-input @error('correo') border-guinda @enderror"
                   autocomplete="email" autofocus required
                   placeholder="nombre@itssmt.edu.mx"
                   @error('correo') aria-invalid="true" aria-describedby="correo-error" @enderror>
            @error('correo')
                <p id="correo-error" class="form-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="contrasena" class="form-label mb-0">Contraseña</label>
                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-institucional transition duration-150 hover:text-oscuro hover:underline focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none">
                    ¿Olvidaste tu contraseña?
                </a>
            </div>
            <div class="relative">
                <input id="contrasena" name="contrasena" type="password" maxlength="72"
                       class="form-input pr-12 @error('contrasena') border-guinda @enderror"
                       autocomplete="current-password" required
                       @error('contrasena') aria-invalid="true" aria-describedby="contrasena-error" @enderror>
                {{-- Muestra u oculta la contraseña (resources/js/app.js) --}}
                <button type="button" data-ver-contrasena="contrasena" aria-controls="contrasena" aria-pressed="false"
                        title="Mostrar contraseña"
                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-500 transition duration-150 ease-in-out hover:text-institucional focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none">
                    <span class="sr-only" data-texto>Mostrar contraseña</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5" data-icono-mostrar aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden size-5" data-icono-ocultar aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a13.2 13.2 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.5 13.5 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.39-1.61"/><path d="m2 2 20 20"/></svg>
                </button>
            </div>
            @error('contrasena')
                <p id="contrasena-error" class="form-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-full py-2.5">Iniciar sesión</button>
    </form>

    <p class="mt-6 border-t border-slate-200 pt-5 text-center text-sm text-slate-600">
        ¿Aún no tienes cuenta?
        <a href="{{ route('registro.create') }}" class="font-semibold text-institucional transition duration-150 hover:text-oscuro hover:underline focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none">
            Crear una cuenta
        </a>
    </p>
@endsection
