{{--
    Zona para subir facturas (PDF o imagen) arrastrándolas o eligiéndolas.
    El comportamiento está en resources/js/zona-archivos.js y los límites en App\Models\FacturaMueble.

    Uso:
      <x-zona-facturas :disponibles="2" etiqueta="Subir facturas" />

    El formulario que la contenga necesita enctype="multipart/form-data".
--}}
@use('App\Models\FacturaMueble')
@props([
    'disponibles' => FacturaMueble::MAXIMO_POR_MUEBLE,
    'etiqueta' => 'Subir facturas',
])

@php
    $pesoMaximoMb = FacturaMueble::PESO_MAXIMO_KB / 1024;
    $extensiones = FacturaMueble::EXTENSIONES;
@endphp

<div {{ $attributes->merge(['class' => 'space-y-3']) }} data-zona-archivos data-maximo="{{ $disponibles }}"
     data-peso-maximo="{{ $pesoMaximoMb * 1024 * 1024 }}" data-extensiones="{{ implode(',', $extensiones) }}">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <label for="facturas" class="form-label mb-0">
            {{ $etiqueta }}
            <span class="font-normal text-slate-500">(opcional, <span data-lugares aria-live="polite">{{ $disponibles === 1 ? 'queda 1 lugar' : "quedan {$disponibles} lugares" }}</span>)</span>
        </label>
        <p class="text-xs text-slate-500">Tamaño máximo por archivo: {{ $pesoMaximoMb }} MB · Máximo de archivos: {{ $disponibles }}</p>
    </div>

    <input type="file" id="facturas" name="facturas[]" @if ($disponibles > 1) multiple @endif
           accept="application/pdf,image/*,{{ collect($extensiones)->map(fn ($extension) => '.'.$extension)->implode(',') }}"
           class="peer sr-only" aria-describedby="facturas-ayuda"
           @error('facturas') aria-invalid="true" @enderror @error('facturas.*') aria-invalid="true" @enderror>

    <label for="facturas" data-zona
           class="flex cursor-pointer flex-col items-center justify-center gap-3 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/60 px-6 py-8 text-center transition duration-200 ease-in-out hover:border-institucional hover:bg-institucional/5 peer-focus-visible:ring-2 peer-focus-visible:ring-institucional peer-focus-visible:ring-offset-2 data-[arrastrando=true]:scale-[1.01] data-[arrastrando=true]:border-institucional data-[arrastrando=true]:bg-institucional/10 data-[llena=true]:cursor-not-allowed data-[llena=true]:opacity-60 data-[llena=true]:hover:border-slate-300 data-[llena=true]:hover:bg-slate-50/60 motion-reduce:transition-none motion-reduce:data-[arrastrando=true]:scale-100">
        <span class="flex size-14 items-center justify-center rounded-full bg-white text-institucional shadow-sm ring-1 ring-slate-200">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-7" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 7v10"/><path d="m8 13 4 4 4-4"/></svg>
        </span>
        <span data-zona-texto class="text-sm font-semibold text-oscuro">Toca o haz clic aquí para elegir archivos o fotos, o arrástralos</span>
        <span id="facturas-ayuda" class="text-xs text-slate-500">PDF o imagen (JPG, PNG, WEBP, GIF, BMP, TIFF, HEIC o AVIF)</span>
    </label>

    <ul data-lista class="grid gap-2 sm:grid-cols-2" aria-label="Facturas por subir" hidden></ul>
    <p data-aviso class="form-error" role="alert" hidden></p>

    @error('facturas') <p class="form-error" role="alert">{{ $message }}</p> @enderror
    @foreach ($errors->get('facturas.*') as $mensajes)
        <p class="form-error" role="alert">{{ $mensajes[0] }}</p>
    @endforeach
</div>
