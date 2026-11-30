@extends('layouts.invitado')

@section('title', 'Nueva contraseña')
@section('subtitle', 'Crea una contraseña de al menos 8 caracteres con letras y números.')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="correo" class="form-label">Correo electrónico</label>
            <input id="correo" name="correo" type="email" value="{{ old('correo', $correo) }}"
                   class="form-input @error('correo') border-guinda @enderror"
                   autocomplete="email" required
                   @error('correo') aria-invalid="true" aria-describedby="correo-error" @enderror>
            @error('correo')
                <p id="correo-error" class="form-error" role="alert">{{ $message }}</p>
            @enderror
            @error('token')
                <p class="form-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contrasena" class="form-label">Nueva contraseña</label>
            <input id="contrasena" name="contrasena" type="password"
                   class="form-input @error('contrasena') border-guinda @enderror"
                   autocomplete="new-password" autofocus required
                   @error('contrasena') aria-invalid="true" aria-describedby="contrasena-error" @enderror>
            @error('contrasena')
                <p id="contrasena-error" class="form-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contrasena_confirmation" class="form-label">Confirmar nueva contraseña</label>
            <input id="contrasena_confirmation" name="contrasena_confirmation" type="password"
                   class="form-input" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary w-full py-2.5">Guardar nueva contraseña</button>
    </form>

    <a href="{{ route('login') }}" class="mt-6 block text-center text-sm font-semibold text-institucional transition duration-150 hover:text-oscuro hover:underline focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none">
        ← Volver a iniciar sesión
    </a>
@endsection
