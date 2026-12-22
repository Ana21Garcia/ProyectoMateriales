@extends('layouts.invitado')

@section('title', 'Crear cuenta')
@section('subtitle', 'Regístrate con tu correo electrónico. Te enviaremos un código para verificarlo y después un administrador aprobará tu cuenta.')

@section('content')
    <form method="POST" action="{{ route('registro.store') }}" class="space-y-5" novalidate>
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="nombre_usuario" class="form-label">Nombre(s)</label>
                <input id="nombre_usuario" name="nombre_usuario" type="text" value="{{ old('nombre_usuario') }}" maxlength="100"
                       class="form-input @error('nombre_usuario') border-guinda @enderror" autocomplete="given-name" required autofocus
                       @error('nombre_usuario') aria-invalid="true" aria-describedby="nombre-error" @enderror>
                @error('nombre_usuario') <p id="nombre-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="apaterno_usuario" class="form-label">Apellido paterno</label>
                <input id="apaterno_usuario" name="apaterno_usuario" type="text" value="{{ old('apaterno_usuario') }}" maxlength="80"
                       class="form-input @error('apaterno_usuario') border-guinda @enderror" autocomplete="family-name" required
                       @error('apaterno_usuario') aria-invalid="true" aria-describedby="apaterno-error" @enderror>
                @error('apaterno_usuario') <p id="apaterno-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="amaterno_responsable" class="form-label">Apellido materno <span class="font-normal text-slate-500">(opcional)</span></label>
                <input id="amaterno_responsable" name="amaterno_responsable" type="text" value="{{ old('amaterno_responsable') }}" maxlength="80"
                       class="form-input @error('amaterno_responsable') border-guinda @enderror">
                @error('amaterno_responsable') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="correo_usuario" class="form-label">Correo electrónico</label>
            <input id="correo_usuario" name="correo_usuario" type="email" value="{{ old('correo_usuario') }}" maxlength="120"
                   placeholder="nombre@ejemplo.com"
                   class="form-input @error('correo_usuario') border-guinda @enderror" autocomplete="email" required
                   aria-describedby="correo-ayuda @error('correo_usuario') correo-error @enderror"
                   @error('correo_usuario') aria-invalid="true" @enderror>
            <p id="correo-ayuda" class="mt-1 text-xs text-slate-500">Puede ser tu correo institucional o personal: ahí te llegará el código y el aviso de aprobación.</p>
            @error('correo_usuario') <p id="correo-error" class="form-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="area_adscripcion" class="form-label">Área de adscripción <span class="font-normal text-slate-500">(opcional)</span></label>
            <input id="area_adscripcion" name="area_adscripcion" type="text" value="{{ old('area_adscripcion') }}" maxlength="120"
                   placeholder="Ej. Centro de Cómputo" class="form-input @error('area_adscripcion') border-guinda @enderror">
            @error('area_adscripcion') <p class="form-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="contrasena" class="form-label">Contraseña</label>
            <input id="contrasena" name="contrasena" type="password" maxlength="72"
                   class="form-input @error('contrasena') border-guinda @enderror" autocomplete="new-password" required
                   @error('contrasena') aria-invalid="true" aria-describedby="contrasena-error" @enderror>
            <x-requisitos-contrasena campo="contrasena" />
            @error('contrasena') <p id="contrasena-error" class="form-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="contrasena_confirmation" class="form-label">Confirmar contraseña</label>
            <input id="contrasena_confirmation" name="contrasena_confirmation" type="password" maxlength="72"
                   class="form-input" autocomplete="new-password" required>
        </div>

        <div>
            <label for="acepto_terminos" class="flex items-start gap-3 rounded-lg border border-slate-200 p-3 text-sm @error('acepto_terminos') border-guinda @enderror">
                <input id="acepto_terminos" name="acepto_terminos" type="checkbox" value="1" @checked(old('acepto_terminos'))
                       class="mt-0.5 size-5 shrink-0 accent-institucional" required
                       @error('acepto_terminos') aria-invalid="true" aria-describedby="terminos-error" @enderror>
                <span>
                    He leído y acepto los
                    <a href="{{ route('legal.terminos') }}" target="_blank" rel="noopener" class="font-semibold text-institucional underline hover:text-oscuro">Términos y condiciones</a>
                    y el
                    <a href="{{ route('legal.privacidad') }}" target="_blank" rel="noopener" class="font-semibold text-institucional underline hover:text-oscuro">Aviso de privacidad</a>.
                </span>
            </label>
            @error('acepto_terminos') <p id="terminos-error" class="form-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="btn btn-primary w-full py-2.5">Crear cuenta y enviar código</button>
    </form>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-2 text-sm">
        <a href="{{ route('login') }}" class="font-semibold text-institucional transition duration-150 hover:text-oscuro hover:underline focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none">
            ← Ya tengo cuenta
        </a>
        <a href="{{ route('registro.verificar') }}" class="text-slate-500 transition duration-150 hover:text-institucional hover:underline motion-reduce:transition-none">
            Ya tengo un código
        </a>
    </div>
@endsection
