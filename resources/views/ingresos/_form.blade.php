{{--
    Formulario para registrar un ingreso: da de alta el mueble y su entrada al inventario.
    Variables: $areas y $usuarios (catálogos activos).
--}}
<div class="card space-y-6 p-6">
    <fieldset class="space-y-5">
        <legend class="text-lg font-bold">Datos del mueble</legend>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="nombre_mueble" class="form-label">Nombre del mueble</label>
                <input type="text" id="nombre_mueble" name="nombre_mueble" maxlength="120" required autofocus
                       value="{{ old('nombre_mueble') }}" placeholder="Ej. Silla ergonómica"
                       class="form-input @error('nombre_mueble') border-guinda @enderror"
                       @error('nombre_mueble') aria-invalid="true" aria-describedby="nombre-error" @enderror>
                @error('nombre_mueble') <p id="nombre-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="codigo_mueble" class="form-label">Código de inventario</label>
                <input type="text" id="codigo_mueble" name="codigo_mueble" maxlength="60" required
                       value="{{ old('codigo_mueble') }}" placeholder="Ej. ITS-MOB-0100"
                       class="form-input @error('codigo_mueble') border-guinda @enderror"
                       @error('codigo_mueble') aria-invalid="true" aria-describedby="codigo-error" @enderror>
                @error('codigo_mueble') <p id="codigo-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="categoria" class="form-label">Categoría</label>
                <input type="text" id="categoria" name="categoria" maxlength="80" required list="categorias"
                       value="{{ old('categoria') }}" placeholder="Ej. Mobiliario"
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
                       value="{{ old('marca_mueble') }}" class="form-input @error('marca_mueble') border-guinda @enderror">
                @error('marca_mueble') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="id_area" class="form-label">Área donde quedará</label>
                <select id="id_area" name="id_area" required
                        class="form-input @error('id_area') border-guinda @enderror"
                        @error('id_area') aria-invalid="true" aria-describedby="area-error" @enderror>
                    <option value="">Selecciona un área…</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id_area }}" @selected(old('id_area') == $area->id_area)>
                            {{ $area->nombre_area }}{{ $area->edificio ? ' · '.$area->edificio->nombre_edificio : '' }}
                        </option>
                    @endforeach
                </select>
                @error('id_area') <p id="area-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="id_usuario" class="form-label">Responsable</label>
                <select id="id_usuario" name="id_usuario" required
                        class="form-input @error('id_usuario') border-guinda @enderror"
                        @error('id_usuario') aria-invalid="true" aria-describedby="usuario-error" @enderror>
                    <option value="">Selecciona a la persona…</option>
                    @foreach ($usuarios as $usuario)
                        <option value="{{ $usuario->id_usuario }}" @selected(old('id_usuario') == $usuario->id_usuario)>
                            {{ $usuario->nombre_completo }}
                        </option>
                    @endforeach
                </select>
                @error('id_usuario') <p id="usuario-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="descripcion_mueble" class="form-label">Descripción <span class="font-normal text-slate-500">(opcional)</span></label>
            <textarea id="descripcion_mueble" name="descripcion_mueble" rows="2" maxlength="255"
                      class="form-input @error('descripcion_mueble') border-guinda @enderror">{{ old('descripcion_mueble') }}</textarea>
            @error('descripcion_mueble') <p class="form-error" role="alert">{{ $message }}</p> @enderror
        </div>
    </fieldset>

    <fieldset class="space-y-5 border-t border-slate-100 pt-6">
        <legend class="text-lg font-bold">Datos del ingreso</legend>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="fecha_ingreso" class="form-label">Fecha de ingreso</label>
                <input type="date" id="fecha_ingreso" name="fecha_ingreso" required max="{{ now()->toDateString() }}"
                       value="{{ old('fecha_ingreso', now()->toDateString()) }}"
                       class="form-input @error('fecha_ingreso') border-guinda @enderror"
                       @error('fecha_ingreso') aria-invalid="true" aria-describedby="fecha-error" @enderror>
                @error('fecha_ingreso') <p id="fecha-error" class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="precio" class="form-label">Precio <span class="font-normal text-slate-500">(opcional)</span></label>
                <input type="number" id="precio" name="precio" step="0.01" min="0"
                       value="{{ old('precio') }}" placeholder="0.00"
                       class="form-input @error('precio') border-guinda @enderror">
                @error('precio') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="procedencia_ingreso" class="form-label">Procedencia <span class="font-normal text-slate-500">(opcional)</span></label>
                <input type="text" id="procedencia_ingreso" name="procedencia_ingreso" maxlength="120"
                       value="{{ old('procedencia_ingreso') }}" placeholder="Ej. Compra directa, donación"
                       class="form-input @error('procedencia_ingreso') border-guinda @enderror">
                @error('procedencia_ingreso') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="factura_ingreso" class="form-label">Número de factura <span class="font-normal text-slate-500">(opcional)</span></label>
                <input type="text" id="factura_ingreso" name="factura_ingreso" maxlength="80"
                       value="{{ old('factura_ingreso') }}" placeholder="Ej. A-10234"
                       class="form-input @error('factura_ingreso') border-guinda @enderror">
                @error('factura_ingreso') <p class="form-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <x-zona-facturas etiqueta="Archivo de la factura o recibo" />
        <p class="-mt-1 text-xs text-slate-500">Se guarda como factura de compra del mueble; también la verás en Muebles.</p>

        <p class="text-xs text-slate-500">El ingreso queda pendiente de aprobación. Al aprobarlo, el mueble queda en estado «Bueno» y se registra en Inventario › Existencias.</p>
    </fieldset>
</div>

<div class="mt-6 flex justify-end gap-2">
    <a href="{{ route('ingresos.index') }}" class="btn btn-secondary">Cancelar</a>
    <button type="submit" class="btn btn-primary">Registrar ingreso</button>
</div>
