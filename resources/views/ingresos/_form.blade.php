<div class="card space-y-5 p-6">
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label class="form-label">Código del Mueble</label>
            <input type="text" name="Codigo_Mueble" class="form-input" required>
        </div>
        <div>
            <label class="form-label">Nombre del Mueble</label>
            <input type="text" name="Nombre_Mueble" class="form-input" required>
        </div>
        <div>
            <label class="form-label">Categoría</label>
            <input type="text" name="Categoria" class="form-input" required>
        </div>
        <div>
            <label class="form-label">Precio</label>
            <input type="number" step="0.01" name="Precio" class="form-input">
        </div>
        <div>
            <label class="form-label">Responsable</label>
            <select name="Id_Usuario" class="form-input" required>
                <option value="">Selecciona...</option>
                @foreach($usuarios as $u)
                    <option value="{{ $u->Id_Usuario }}">{{ $u->Nombre_Usuario }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Fecha de Ingreso</label>
            <input type="date" name="Fech_Ingreso" class="form-input" required value="{{ date('Y-m-d') }}">
        </div>
    </div>
    
    <div class="flex justify-end gap-2 mt-4">
        <a href="{{ route('ingresos.index') }}" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">Guardar Ingreso</button>
    </div>
</div>