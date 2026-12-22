{{--
    Categoría del mueble como menú desplegable normal (funciona igual en teléfonos y computadoras).
    «Otra categoría…» muestra un campo para escribir una nueva. El valor que se envía es el del
    campo «categoria»; el menú solo ayuda a llenarlo (resources/js/app.js, [data-campo-categoria]).

    Uso:
      <x-campo-categoria :categorias="$categorias" :valor="old('categoria', $mueble?->Categoria)" />
--}}
@props([
    'categorias' => [],
    'valor' => null,
])

@php
    $valor = trim((string) $valor);
    $esConocida = $valor === '' || collect($categorias)->contains(fn (string $categoria) => mb_strtolower($categoria) === mb_strtolower($valor));
    $seleccionada = $esConocida ? collect($categorias)->first(fn (string $categoria) => mb_strtolower($categoria) === mb_strtolower($valor)) : '__otra';
@endphp

<div data-campo-categoria>
    <label for="categoria-opcion" class="form-label">Categoría</label>
    <select id="categoria-opcion" data-opcion
            class="form-input @error('categoria') border-guinda @enderror"
            @error('categoria') aria-invalid="true" aria-describedby="categoria-error" @enderror>
        <option value="" @selected($valor === '')>Elige una categoría</option>
        @foreach ($categorias as $categoria)
            <option value="{{ $categoria }}" @selected($seleccionada === $categoria)>{{ $categoria }}</option>
        @endforeach
        <option value="__otra" @selected($seleccionada === '__otra')>Otra categoría…</option>
    </select>

    {{-- Sin JavaScript este campo se ve siempre y se escribe la categoría a mano. --}}
    <div data-otra class="mt-2">
        <label for="categoria" class="sr-only">Escribe la categoría</label>
        <input type="text" id="categoria" name="categoria" maxlength="80" required
               value="{{ $valor }}" placeholder="Escribe la categoría, por ejemplo Herramienta"
               class="form-input @error('categoria') border-guinda @enderror"
               @error('categoria') aria-invalid="true" aria-describedby="categoria-error" @enderror>
    </div>

    @error('categoria') <p id="categoria-error" class="form-error" role="alert">{{ $message }}</p> @enderror
</div>
