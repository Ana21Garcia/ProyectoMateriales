@extends('layouts.invitado')

@section('title', 'Recuperar contraseña')
@section('subtitle', 'Escribe tu correo y te enviaremos un código de 6 números para crear una nueva contraseña.')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5" novalidate>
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

        <button type="submit" class="btn btn-primary w-full py-2.5">Enviar código</button>
    </form>

    <a href="{{ route('password.reset') }}" class="mt-4 block text-center text-sm text-slate-500 transition duration-150 hover:text-institucional hover:underline motion-reduce:transition-none">
        Ya tengo un código
    </a>

    <a href="{{ route('login') }}" class="mt-6 block text-center text-sm font-semibold text-institucional transition duration-150 hover:text-oscuro hover:underline focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none">
        ← Volver a iniciar sesión
    </a>
@endsection
