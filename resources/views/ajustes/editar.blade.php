@extends('layouts.app')

@section('eyebrow', 'Mi perfil')
@section('title', 'Editar perfil')

@section('actions')
    <a href="{{ route('ajustes.index') }}" class="btn btn-secondary">← Volver al perfil</a>
@endsection

@section('content')
    <div class="grid max-w-5xl gap-6 lg:grid-cols-5">
        {{-- Foto de perfil --}}
        <section class="card p-6 lg:col-span-2" aria-labelledby="titulo-foto">
            <h2 id="titulo-foto" class="text-lg font-bold">Foto de perfil</h2>
            <p class="mt-1 text-sm text-slate-500">JPG, PNG o WEBP de máximo 2 MB.</p>

            <div class="mt-6 flex flex-col items-center gap-4">
                <div class="relative">
                    <x-avatar :perfil="$perfilActual" id="foto-actual" class="size-32 text-3xl ring-4 ring-lima" />
                    <img id="foto-previa" alt="Vista previa de la nueva foto"
                         class="hidden size-32 rounded-full object-cover ring-4 ring-institucional">
                </div>
                <div class="text-center">
                    <p class="font-semibold">{{ $perfilActual->nombre_completo }}</p>
                    <p class="text-sm text-slate-500">{{ $perfilActual->area_adscripcion }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('ajustes.foto') }}" enctype="multipart/form-data" class="mt-6 space-y-3"
                  data-confirmar="guardar" data-confirmar-titulo="¿Deseas guardar tu nueva foto de perfil?" data-confirmar-texto="">
                @csrf
                <label for="foto" class="btn btn-secondary w-full cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                    Elegir imagen
                </label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" class="sr-only"
                       data-foto-reducible data-nombre-foto="foto-nombre">
                <p id="foto-nombre" class="hidden truncate text-center text-sm font-semibold text-institucional" aria-live="polite"></p>
                @error('foto', 'foto') <p class="form-error text-center">{{ $message }}</p> @enderror

                <button type="submit" id="foto-guardar" class="btn btn-primary w-full" disabled>Guardar foto</button>
            </form>

            @if ($perfilActual->foto_url)
                <form method="POST" action="{{ route('ajustes.foto.eliminar') }}" class="mt-3"
                      data-confirmar="eliminar" data-confirmar-titulo="¿Quitar tu foto de perfil?" data-confirmar-texto="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full text-sm font-semibold text-guinda hover:underline">Quitar foto</button>
                </form>
            @endif
        </section>

        {{-- Datos de la cuenta: nombre y correo para iniciar sesión --}}
        <section class="card p-6 lg:col-span-3" aria-labelledby="titulo-datos">
            <h2 id="titulo-datos" class="text-lg font-bold">Datos de la cuenta</h2>
            <p class="mt-1 text-sm text-slate-500">Tu nombre aparece en el menú y en los reportes; con el correo inicias sesión.</p>

            <form method="POST" action="{{ route('ajustes.perfil') }}" class="mt-6 space-y-5" data-confirmar="guardar">
                @csrf
                @method('PUT')

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nombre_usuario" class="form-label">Nombre(s)</label>
                        <input type="text" id="nombre_usuario" name="nombre_usuario" maxlength="100" required autocomplete="given-name"
                               value="{{ old('nombre_usuario', $perfilActual->nombre_usuario) }}"
                               class="form-input @error('nombre_usuario', 'perfil') border-guinda @enderror"
                               @error('nombre_usuario', 'perfil') aria-invalid="true" aria-describedby="nombre-error" @enderror>
                        @error('nombre_usuario', 'perfil') <p id="nombre-error" class="form-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="apaterno_usuario" class="form-label">Apellido paterno</label>
                        <input type="text" id="apaterno_usuario" name="apaterno_usuario" maxlength="80" required autocomplete="family-name"
                               value="{{ old('apaterno_usuario', $perfilActual->apaterno_usuario) }}"
                               class="form-input @error('apaterno_usuario', 'perfil') border-guinda @enderror"
                               @error('apaterno_usuario', 'perfil') aria-invalid="true" aria-describedby="apaterno-error" @enderror>
                        @error('apaterno_usuario', 'perfil') <p id="apaterno-error" class="form-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="amaterno_responsable" class="form-label">Apellido materno <span class="font-normal text-slate-500">(opcional)</span></label>
                        <input type="text" id="amaterno_responsable" name="amaterno_responsable" maxlength="80"
                               value="{{ old('amaterno_responsable', $perfilActual->amaterno_responsable) }}"
                               class="form-input @error('amaterno_responsable', 'perfil') border-guinda @enderror">
                        @error('amaterno_responsable', 'perfil') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="correo_usuario" class="form-label">Correo para iniciar sesión</label>
                        <input type="email" id="correo_usuario" name="correo_usuario" maxlength="120" required autocomplete="email"
                               value="{{ old('correo_usuario', $perfilActual->correo_usuario) }}" data-correo-original="{{ $perfilActual->correo_usuario }}"
                               class="form-input @error('correo_usuario', 'perfil') border-guinda @enderror"
                               @error('correo_usuario', 'perfil') aria-invalid="true" aria-describedby="correo-error" @enderror>
                        @error('correo_usuario', 'perfil') <p id="correo-error" class="form-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    {{-- Solo se pide si cambia el correo --}}
                    <div id="confirmar-correo" class="sm:col-span-2" @unless ($errors->perfil->has('contrasena_actual')) hidden @endunless>
                        <label for="perfil_contrasena_actual" class="form-label">Contraseña actual</label>
                        <input type="password" id="perfil_contrasena_actual" name="contrasena_actual" autocomplete="current-password"
                               class="form-input @error('contrasena_actual', 'perfil') border-guinda @enderror"
                               @error('contrasena_actual', 'perfil') aria-invalid="true" aria-describedby="perfil-contrasena-error" @enderror>
                        <p class="mt-1 text-xs text-slate-500">Para cambiar tu correo confirma que eres tú.</p>
                        @error('contrasena_actual', 'perfil') <p id="perfil-contrasena-error" class="form-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">Guardar datos</button>
                </div>
            </form>
        </section>

        {{-- Cambio de contraseña --}}
        <section class="card p-6 lg:col-span-5" aria-labelledby="titulo-contrasena">
            <h2 id="titulo-contrasena" class="text-lg font-bold">Cambiar contraseña</h2>
            <p class="mt-1 text-sm text-slate-500">Mínimo 8 caracteres, con al menos una mayúscula, un número y un carácter especial.</p>

            <form method="POST" action="{{ route('ajustes.contrasena') }}" id="form-contrasena" class="mt-6 max-w-xl space-y-5"
                  data-confirmar="guardar" data-confirmar-titulo="¿Deseas cambiar tu contraseña?" data-confirmar-texto="La próxima vez inicia sesión con la contraseña nueva.">
                @csrf
                @method('PUT')

                @foreach ([
                    'contrasena_actual' => ['Contraseña actual', 'current-password'],
                    'contrasena' => ['Nueva contraseña', 'new-password'],
                    'contrasena_confirmation' => ['Confirmar nueva contraseña', 'new-password'],
                ] as $campo => [$etiqueta, $autocompletar])
                    <div>
                        <label for="{{ $campo }}" class="form-label">{{ $etiqueta }}</label>
                        <div class="relative">
                            <input type="password" id="{{ $campo }}" name="{{ $campo }}" required
                                   autocomplete="{{ $autocompletar }}" class="form-input pr-11"
                                   @error($campo, 'contrasena') aria-invalid="true" @enderror>
                            <button type="button" data-mostrar="{{ $campo }}" aria-label="Mostrar contraseña" title="Mostrar contraseña"
                                    class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-400 transition hover:text-institucional">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        @if ($campo === 'contrasena')
                            <x-requisitos-contrasena campo="contrasena" />
                        @endif
                        @error($campo, 'contrasena') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endforeach

                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">Cambiar contraseña</button>
                </div>
            </form>
        </section>

        {{-- Tamaño de letra --}}
        <section class="card p-6 lg:col-span-5" aria-labelledby="titulo-letra">
            <h2 id="titulo-letra" class="text-lg font-bold">Tamaño de letra</h2>
            <p class="mt-1 text-sm text-slate-500">Agranda o reduce los textos de todo el sistema. Al elegir una opción ves cómo queda; guárdala para conservarla en cualquier computadora donde inicies sesión.</p>

            <form method="POST" action="{{ route('ajustes.tamano-letra') }}" class="mt-5"
                  data-confirmar="guardar" data-confirmar-titulo="¿Deseas guardar el tamaño de letra?" data-confirmar-texto="">
                @csrf
                @method('PUT')
                <fieldset>
                    <legend class="sr-only">Elige el tamaño de letra</legend>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach (\App\Enums\TamanoLetra::cases() as $tamano)
                            <label class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border border-slate-300 p-4 text-center transition duration-150 hover:border-institucional has-checked:border-institucional has-checked:bg-institucional/10 has-focus-visible:ring-2 has-focus-visible:ring-institucional motion-reduce:transition-none">
                                <input type="radio" name="tamano_letra" value="{{ $tamano->value }}" class="sr-only" data-tamano-letra="{{ $tamano->porcentaje() }}"
                                       @checked(old('tamano_letra', auth()->user()->tamanoLetra()->value) === $tamano->value)>
                                {{-- Muestra fija en px para comparar los tamaños sin que cambie al elegir. --}}
                                <span class="font-bold leading-none" style="font-size: {{ round(16 * $tamano->porcentaje() / 100 * 1.5) }}px" aria-hidden="true">Aa</span>
                                <span class="text-sm font-semibold">{{ $tamano->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                @error('tamano_letra') <p class="form-error" role="alert">{{ $message }}</p> @enderror

                <div class="mt-4 flex justify-end">
                    <button type="submit" class="btn btn-primary">Guardar tamaño de letra</button>
                </div>
            </form>
        </section>
    </div>

    {{-- Confirmación antes de cambiar la contraseña --}}
    <dialog id="confirmar-contrasena" aria-labelledby="titulo-confirmar"
            class="m-auto w-full max-w-md rounded-xl p-0 shadow-xl backdrop:bg-oscuro/60">
        <div class="border-t-4 border-lima p-6">
            <div class="flex items-start gap-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-institucional/10 text-institucional">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
                <div>
                    <h3 id="titulo-confirmar" class="text-lg font-bold text-oscuro">¿Cambiar tu contraseña?</h3>
                    <p class="mt-1 text-sm text-slate-600">
                        A partir de ahora deberás usar la nueva contraseña para iniciar sesión.
                    </p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" id="cancelar-contrasena" class="btn btn-secondary">Cancelar</button>
                <button type="button" id="aceptar-contrasena" class="btn btn-primary">Sí, cambiarla</button>
            </div>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script>
        (() => {
            // Vista previa de la foto antes de guardarla.
            const inputFoto = document.getElementById('foto');
            const previa = document.getElementById('foto-previa');
            const actual = document.getElementById('foto-actual');
            const nombre = document.getElementById('foto-nombre');
            const guardar = document.getElementById('foto-guardar');

            inputFoto.addEventListener('change', () => {
                const archivo = inputFoto.files[0];
                guardar.disabled = !archivo;
                nombre.classList.toggle('hidden', !archivo);
                previa.classList.toggle('hidden', !archivo);
                actual.classList.toggle('hidden', !!archivo);
                if (!archivo) return;
                nombre.textContent = archivo.name;
                previa.src = URL.createObjectURL(archivo);
            });

            // Pedir la contraseña actual solo si cambia el correo.
            const correo = document.getElementById('correo_usuario');
            const confirmarCorreo = document.getElementById('confirmar-correo');
            correo.addEventListener('input', () => {
                const cambio = correo.value.trim().toLowerCase() !== correo.dataset.correoOriginal.toLowerCase();
                confirmarCorreo.hidden = !cambio && !confirmarCorreo.querySelector('.form-error');
            });

            // Mostrar u ocultar contraseñas.
            document.querySelectorAll('[data-mostrar]').forEach((boton) => {
                boton.addEventListener('click', () => {
                    const campo = document.getElementById(boton.dataset.mostrar);
                    const visible = campo.type === 'text';
                    campo.type = visible ? 'password' : 'text';
                    boton.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
                });
            });

            // Vista previa del tamaño de letra (se guarda al enviar el formulario).
            document.querySelectorAll('[data-tamano-letra]').forEach((opcion) => {
                opcion.addEventListener('change', () => {
                    document.documentElement.style.fontSize = `${opcion.dataset.tamanoLetra}%`;
                });
            });

            // Pedir confirmación antes de enviar el cambio de contraseña.
            const form = document.getElementById('form-contrasena');
            const dialogo = document.getElementById('confirmar-contrasena');
            let confirmado = false;

            form.addEventListener('submit', (evento) => {
                if (confirmado) return;
                evento.preventDefault();
                dialogo.showModal();
            });
            document.getElementById('cancelar-contrasena').addEventListener('click', () => dialogo.close());
            document.getElementById('aceptar-contrasena').addEventListener('click', () => {
                confirmado = true;
                dialogo.close();
                form.requestSubmit();
            });
        })();
    </script>
@endpush
