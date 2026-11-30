{{--
    Formulario compartido para crear y editar áreas.
    Variables: $edificios, $estatus y opcionalmente $area.
--}}
@php($area ??= null)

<div class="card space-y-5 p-6">
    <div>
        <label for="nombre_area" class="form-label">Nombre del área</label>
        <input type="text" id="nombre_area" name="nombre_area" maxlength="100" required autofocus
               value="{{ old('nombre_area', $area?->nombre_area) }}"
               class="form-input @error('nombre_area') border-guinda @enderror"
               placeholder="Ej. Salón B9"
               @error('nombre_area') aria-invalid="true" aria-describedby="nombre-error" @enderror>
        @error('nombre_area') <p id="nombre-error" class="form-error" role="alert">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="id_edificio" class="form-label">Edificio y planta</label>
        <select id="id_edificio" name="id_edificio" required
                class="form-input @error('id_edificio') border-guinda @enderror"
                @error('id_edificio') aria-invalid="true" aria-describedby="edificio-error" @enderror>
            <option value="">Selecciona dónde está el área…</option>
            @foreach ($edificios as $edificio)
                <option value="{{ $edificio->id_edificio }}" @selected(old('id_edificio', $area?->id_edificio) == $edificio->id_edificio)>
                    {{ $edificio->nombre_edificio }} · Planta {{ $edificio->planta ?? 'sin definir' }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-slate-500">Ejemplo: el Salón B9 está en el Edificio B, Planta Baja.</p>
        @error('id_edificio') <p id="edificio-error" class="form-error" role="alert">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="descripcion_area" class="form-label">Descripción <span class="font-normal text-slate-500">(opcional)</span></label>
        <textarea id="descripcion_area" name="descripcion_area" rows="3" maxlength="255"
                  class="form-input @error('descripcion_area') border-guinda @enderror"
                  placeholder="Ej. Salón de clases con 30 lugares">{{ old('descripcion_area', $area?->descripcion_area) }}</textarea>
        @error('descripcion_area') <p class="form-error" role="alert">{{ $message }}</p> @enderror
    </div>

    <fieldset>
        <legend class="form-label">Estatus</legend>
        <div class="flex flex-wrap gap-3">
            @foreach ($estatus as $opcion)
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-sm transition duration-150 has-checked:border-institucional has-checked:bg-institucional/10 motion-reduce:transition-none">
                    <input type="radio" name="estatus" value="{{ $opcion->value }}" class="accent-institucional"
                           @checked(old('estatus', $area?->estatus?->value ?? 'Activo') === $opcion->value)>
                    {{ $opcion->label() }}
                </label>
            @endforeach
        </div>
        <p class="mt-1 text-xs text-slate-500">Solo las áreas activas aparecen al registrar movimientos y resguardos.</p>
        @error('estatus') <p class="form-error" role="alert">{{ $message }}</p> @enderror
    </fieldset>
</div>

<div class="mt-6 flex justify-end gap-2">
    <a href="{{ route('areas.index') }}" class="btn btn-secondary">Cancelar</a>
    <button type="submit" class="btn btn-primary">{{ $area ? 'Guardar cambios' : 'Agregar área' }}</button>
</div>
