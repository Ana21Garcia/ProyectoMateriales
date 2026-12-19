@extends('layouts.app')

@section('eyebrow', 'Personas')
@section('title', 'Nueva persona')

@section('content')
    <form method="POST" action="{{ route('personas.store') }}" class="max-w-3xl" data-confirmar="registrar" data-confirmar-titulo="¿Deseas registrar a la persona?">
        @csrf

        <div class="card space-y-5 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="nombre_usuario" class="form-label">Nombre(s)</label>
                    <input type="text" id="nombre_usuario" name="nombre_usuario" maxlength="100" required autofocus
                           value="{{ old('nombre_usuario') }}"
                           class="form-input @error('nombre_usuario') border-guinda @enderror"
                           @error('nombre_usuario') aria-invalid="true" aria-describedby="nombre-error" @enderror>
                    @error('nombre_usuario') <p id="nombre-error" class="form-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="apaterno_usuario" class="form-label">Apellido paterno</label>
                    <input type="text" id="apaterno_usuario" name="apaterno_usuario" maxlength="80" required
                           value="{{ old('apaterno_usuario') }}"
                           class="form-input @error('apaterno_usuario') border-guinda @enderror"
                           @error('apaterno_usuario') aria-invalid="true" aria-describedby="apaterno-error" @enderror>
                    @error('apaterno_usuario') <p id="apaterno-error" class="form-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="amaterno_responsable" class="form-label">Apellido materno <span class="font-normal text-slate-500">(opcional)</span></label>
                    <input type="text" id="amaterno_responsable" name="amaterno_responsable" maxlength="80"
                           value="{{ old('amaterno_responsable') }}"
                           class="form-input @error('amaterno_responsable') border-guinda @enderror">
                    @error('amaterno_responsable') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="correo_usuario" class="form-label">Correo institucional</label>
                    <input type="email" id="correo_usuario" name="correo_usuario" maxlength="120" required
                           value="{{ old('correo_usuario') }}" placeholder="nombre.apellido@itssmt.edu.mx"
                           class="form-input @error('correo_usuario') border-guinda @enderror"
                           @error('correo_usuario') aria-invalid="true" aria-describedby="correo-error" @enderror>
                    @error('correo_usuario') <p id="correo-error" class="form-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="area_adscripcion" class="form-label">Área de adscripción <span class="font-normal text-slate-500">(opcional)</span></label>
                    <input type="text" id="area_adscripcion" name="area_adscripcion" maxlength="120"
                           value="{{ old('area_adscripcion') }}" placeholder="Ej. Recursos Materiales"
                           class="form-input @error('area_adscripcion') border-guinda @enderror">
                    @error('area_adscripcion') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>

            @can('administrar-roles')
                <fieldset>
                    <legend class="form-label">Rol</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($roles as $rol)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-300 p-3 text-sm transition duration-150 has-checked:border-institucional has-checked:bg-institucional/10 motion-reduce:transition-none">
                                <input type="radio" name="rol" value="{{ $rol->value }}" class="mt-0.5 accent-institucional" required
                                       @checked(old('rol', \App\Enums\RolUsuario::Resguardante->value) === $rol->value)>
                                <span>
                                    <span class="block font-semibold">{{ $rol->label() }}</span>
                                    <span class="block text-xs text-slate-500">{{ $rol->descripcion() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('rol') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                </fieldset>
            @else
                <p class="rounded-lg bg-dorado/10 p-3 text-sm" role="status">
                    La persona se registrará como <strong>Resguardante</strong>. Solo un administrador puede cambiar su rol.
                </p>
                @error('rol') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            @endcan

            <p class="text-xs text-slate-500">La persona define su contraseña desde «¿Olvidaste tu contraseña?» en la pantalla de inicio de sesión, con el código que le llega a su correo.</p>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <a href="{{ route('personas.index') }}" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Registrar persona</button>
        </div>
    </form>
@endsection
