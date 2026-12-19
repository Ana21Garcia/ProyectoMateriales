@extends('layouts.invitado')

@section('title', 'Verifica tu correo')
@section('subtitle', 'Escribe el código de 6 números que te enviamos. Después, un administrador revisará y aprobará tu cuenta.')

@section('content')
    <form method="POST" action="{{ route('registro.verificar.store') }}" class="space-y-5" novalidate>
        @csrf

        <div>
            <label for="correo" class="form-label">Correo electrónico</label>
            <input id="correo" name="correo" type="email" value="{{ old('correo', $correo) }}"
                   class="form-input @error('correo') border-guinda @enderror"
                   autocomplete="email" required @unless (old('correo', $correo)) autofocus @endunless
                   @error('correo') aria-invalid="true" aria-describedby="correo-error" @enderror>
            @error('correo') <p id="correo-error" class="form-error" role="alert">{{ $message }}</p> @enderror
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

        <button type="submit" class="btn btn-primary w-full py-2.5">Verificar correo</button>
    </form>

    {{-- Reenvío: usa el correo escrito arriba. --}}
    <form method="POST" action="{{ route('registro.reenviar') }}" class="mt-4 text-center" id="form-reenviar">
        @csrf
        <input type="hidden" name="correo" value="{{ old('correo', $correo) }}" data-correo-reenvio>
        <button type="submit" class="text-sm font-semibold text-institucional transition duration-150 hover:text-oscuro hover:underline focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none motion-reduce:transition-none">
            Enviar otro código
        </button>
    </form>

    <a href="{{ route('login') }}" class="mt-6 block text-center text-sm text-slate-500 transition duration-150 hover:text-institucional hover:underline motion-reduce:transition-none">
        ← Volver a iniciar sesión
    </a>
@endsection

@push('scripts')
    <script>
        document.getElementById('form-reenviar').addEventListener('submit', () => {
            document.querySelector('[data-correo-reenvio]').value = document.getElementById('correo').value;
        });
    </script>
@endpush
