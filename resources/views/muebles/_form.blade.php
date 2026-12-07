{{--
    Formulario compartido para registrar y editar muebles.
    Variables: $areas, $usuarios, $estados, $maximoFacturas, $pesoMaximoMb, $extensiones y opcionalmente $mueble.
    Los botones para eliminar facturas apuntan a formularios que están fuera de este (atributo form).
--}}
@use('App\Enums\EstadoMueble')
@php
    $mueble ??= null;
    $estadoActual = EstadoMueble::tryFrom((string) $mueble?->Estado_Mueble);
    $facturas = $mueble?->facturas ?? collect();
    $facturasDisponibles = $maximoFacturas - $facturas->count();
@endphp

<div class="card space-y-6 p-6">
    <fieldset class="space-y-5">
        <legend class="text-lg font-bold">Datos del mueble</legend>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="codigo_mueble" class="form-label">Código de inventario</label>
                <input type="text" id="codigo_mueble" name="codigo_mueble" maxlength="60" required autofocus
                       value="{{ old('codigo_mueble', $mueble?->Codigo_Mueble) }}" placeholder="Ej. ITS-MOB-0100"
                       class="form-input @error('codigo_mueble') border-guinda @enderror"
                       @error('codigo_mueble') aria-invalid="true" aria-describedby="codigo-error" @enderror>
                @error('codigo_mueble') <p id="codigo-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="nombre_mueble" class="form-label">Nombre</label>
                <input type="text" id="nombre_mueble" name="nombre_mueble" maxlength="120" required
                       value="{{ old('nombre_mueble', $mueble?->Nombre_Mueble) }}" placeholder="Ej. Escritorio de madera"
                       class="form-input @error('nombre_mueble') border-guinda @enderror"
                       @error('nombre_mueble') aria-invalid="true" aria-describedby="nombre-error" @enderror>
                @error('nombre_mueble') <p id="nombre-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="categoria" class="form-label">Categoría</label>
                <input type="text" id="categoria" name="categoria" maxlength="80" required list="categorias"
                       value="{{ old('categoria', $mueble?->Categoria) }}" placeholder="Ej. Mobiliario"
                       class="form-input @error('categoria') border-guinda @enderror"
                       @error('categoria') aria-invalid="true" aria-describedby="categoria-error" @enderror>
                <datalist id="categorias">
                    <option value="Mobiliario">
                    <option value="Equipo de cómputo">
                    <option value="Audiovisual">
                    <option value="Equipo de laboratorio">
                </datalist>
                @error('categoria') <p id="categoria-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="marca_mueble" class="form-label">Marca <span class="font-normal text-slate-500">(opcional)</span></label>
                <input type="text" id="marca_mueble" name="marca_mueble" maxlength="80"
                       value="{{ old('marca_mueble', $mueble?->Marca_Mueble) }}"
                       class="form-input @error('marca_mueble') border-guinda @enderror">
                @error('marca_mueble') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="modelo_mueble" class="form-label">Modelo <span class="font-normal text-slate-500">(opcional)</span></label>
                <input type="text" id="modelo_mueble" name="modelo_mueble" maxlength="100"
                       value="{{ old('modelo_mueble', $mueble?->Modelo_Mueble) }}"
                       class="form-input @error('modelo_mueble') border-guinda @enderror">
                @error('modelo_mueble') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="id_area" class="form-label">Área</label>
                <select id="id_area" name="id_area" required
                        class="form-input @error('id_area') border-guinda @enderror"
                        @error('id_area') aria-invalid="true" aria-describedby="area-error" @enderror>
                    <option value="">Selecciona dónde está…</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id_area }}" @selected(old('id_area', $mueble?->Id_Area) == $area->id_area)>
                            {{ $area->nombre_area }}{{ $area->edificio ? ' · '.$area->edificio->nombre_edificio : '' }}
                        </option>
                    @endforeach
                </select>
                @error('id_area') <p id="area-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="id_usuario" class="form-label">Responsable <span class="font-normal text-slate-500">(opcional)</span></label>
                <select id="id_usuario" name="id_usuario" class="form-input @error('id_usuario') border-guinda @enderror">
                    <option value="">Sin responsable</option>
                    @foreach ($usuarios as $usuario)
                        <option value="{{ $usuario->id_usuario }}" @selected(old('id_usuario', $mueble?->Id_Usuario) == $usuario->id_usuario)>
                            {{ $usuario->nombre_completo }}
                        </option>
                    @endforeach
                </select>
                @error('id_usuario') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="descri_ubicacion" class="form-label">Ubicación exacta <span class="font-normal text-slate-500">(opcional)</span></label>
                <input type="text" id="descri_ubicacion" name="descri_ubicacion" maxlength="255"
                       value="{{ old('descri_ubicacion', $mueble?->Descri_ubicacion) }}" placeholder="Ej. Estante 3, junto a la ventana"
                       class="form-input @error('descri_ubicacion') border-guinda @enderror">
                @error('descri_ubicacion') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="descripcion_mueble" class="form-label">Descripción <span class="font-normal text-slate-500">(opcional)</span></label>
            <textarea id="descripcion_mueble" name="descripcion_mueble" rows="2" maxlength="255"
                      class="form-input @error('descripcion_mueble') border-guinda @enderror">{{ old('descripcion_mueble', $mueble?->Descripcion_Mueble) }}</textarea>
            @error('descripcion_mueble') <p class="form-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <fieldset>
                <legend class="form-label">Estado físico</legend>
                @if ($estadoActual?->loAsignaOtroModulo())
                    <span class="badge {{ $estadoActual->badgeClasses() }}">{{ $estadoActual->label() }}</span>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $estadoActual === EstadoMueble::Baja ? 'El mueble fue dado de baja; su estado ya no cambia.' : 'Cambiará cuando se apruebe o rechace su ingreso.' }}
                    </p>
                @else
                    <div class="flex flex-wrap gap-3">
                        @foreach ($estados as $opcion)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-sm transition duration-150 has-checked:border-institucional has-checked:bg-institucional/10 motion-reduce:transition-none">
                                <input type="radio" name="estado_mueble" value="{{ $opcion->value }}" class="accent-institucional"
                                       @checked(old('estado_mueble', $mueble?->Estado_Mueble ?? EstadoMueble::Bueno->value) === $opcion->value)>
                                {{ $opcion->label() }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Para dar de baja un mueble, registra un movimiento de baja.</p>
                @endif
                @error('estado_mueble') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </fieldset>

            <div>
                <label for="piezas" class="form-label">Piezas</label>
                <input type="number" id="piezas" name="piezas" min="0" max="100000" step="1" required
                       value="{{ old('piezas', $mueble?->inventario?->Cantidad_Inven ?? 1) }}"
                       class="form-input @error('piezas') border-guinda @enderror"
                       @error('piezas') aria-invalid="true" aria-describedby="piezas-error" @enderror>
                <p class="mt-1 text-xs text-slate-500">Se refleja en el inventario. Con 0 piezas aparece como «Agotado».</p>
                @error('piezas') <p id="piezas-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="space-y-4 border-t border-slate-100 pt-6">
        <legend class="text-lg font-bold">Facturas de compra</legend>
        <p class="text-sm text-slate-500">
            PDF o imagen, hasta {{ $maximoFacturas }} por mueble y {{ $pesoMaximoMb }} MB cada una.
        </p>

        @if ($facturas->isNotEmpty())
            <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                @foreach ($facturas as $factura)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                        <a href="{{ route('muebles.facturas.ver', [$mueble->Id_Mueble, $factura->Id_Factura]) }}" target="_blank" rel="noopener"
                           class="flex min-w-0 items-center gap-2 font-semibold text-institucional hover:underline">
                            <span class="badge {{ $factura->esPdf() ? 'bg-guinda/10 text-guinda ring-guinda' : 'bg-institucional/10 text-institucional ring-institucional' }}">{{ $factura->esPdf() ? 'PDF' : 'Imagen' }}</span>
                            <span class="truncate">{{ $factura->Nombre_Original }}</span>
                        </a>
                        <span class="flex items-center gap-3 text-xs text-slate-500">
                            {{ $factura->pesoLegible() }}
                            <button type="submit" form="eliminar-factura-{{ $factura->Id_Factura }}" class="font-semibold text-guinda hover:underline">Eliminar</button>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($facturasDisponibles > 0)
            <x-zona-facturas :disponibles="$facturasDisponibles" :etiqueta="$facturas->isEmpty() ? 'Subir facturas' : 'Subir otra factura'" />
        @else
            <p class="rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">Este mueble ya tiene {{ $maximoFacturas }} facturas. Elimina una para subir otra.</p>
            @error('facturas') <p class="form-error" role="alert">{{ $message }}</p> @enderror
        @endif
    </fieldset>
</div>

<div class="mt-6 flex justify-end gap-2">
    <a href="{{ $mueble ? route('muebles.show', $mueble->Id_Mueble) : route('muebles.index') }}" class="btn btn-secondary">Cancelar</a>
    <button type="submit" class="btn btn-primary">{{ $mueble ? 'Guardar cambios' : 'Registrar mueble' }}</button>
</div>
