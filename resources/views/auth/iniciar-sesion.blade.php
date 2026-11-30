@extends('layouts.invitado')

@section('title', 'Iniciar sesión')
@section('subtitle', 'Ingresa con tu correo institucional y tu contraseña.')

@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="space-y-5" novalidate>
        @csrf

        <div>
            <label for="correo" class="form-label">Correo electrónico</label>
            <input id="correo" name="correo" type="email" value="{{ old('correo') }}"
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
            <input id="contrasena" name="contrasena" type="password"
                   class="form-input @error('contrasena') border-guinda @enderror"
                   autocomplete="current-password" required
                   @error('contrasena') aria-invalid="true" aria-describedby="contrasena-error" @enderror>
            @error('contrasena')
                <p id="contrasena-error" class="form-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <label for="recordarme" class="flex items-center gap-2 text-sm">
            <input id="recordarme" name="recordarme" type="checkbox" value="1" @checked(old('recordarme'))
                   class="size-4 rounded border-slate-300 accent-institucional">
            Mantener la sesión iniciada
        </label>

        <button type="submit" class="btn btn-primary w-full py-2.5">Iniciar sesión</button>
    </form>
@endsection
