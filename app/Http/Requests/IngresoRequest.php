<?php

namespace App\Http\Requests;

use App\Models\FacturaMueble;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class IngresoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre_mueble' => ['required', 'string', 'max:120'],
            'codigo_mueble' => ['required', 'string', 'max:60', Rule::unique('mueble', 'Codigo_Mueble')],
            'categoria' => ['required', 'string', 'max:80'],
            'marca_mueble' => ['nullable', 'string', 'max:80'],
            'descripcion_mueble' => ['nullable', 'string', 'max:255'],
            'id_area' => ['required', 'integer', Rule::exists('area', 'Id_Area')->where('Estatus', 'Activo')],
            'id_usuario' => ['required', 'integer', Rule::exists('usuario', 'Id_Usuario')->where('Estatus', Usuario::ACTIVO)],
            'fecha_ingreso' => ['required', 'date', 'before_or_equal:today'],
            'precio' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'procedencia_ingreso' => ['nullable', 'string', 'max:120'],
            'factura_ingreso' => ['nullable', 'string', 'max:80'],
            'facturas' => ['nullable', 'array', 'max:'.FacturaMueble::MAXIMO_POR_MUEBLE],
            'facturas.*' => [File::types(FacturaMueble::EXTENSIONES)->max(FacturaMueble::PESO_MAXIMO_KB)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre_mueble.required' => 'Escribe el nombre del mueble (por ejemplo, Silla ergonómica).',
            'codigo_mueble.required' => 'Escribe el código de inventario del mueble.',
            'codigo_mueble.unique' => 'Ya hay un mueble registrado con ese código.',
            'categoria.required' => 'Escribe la categoría del mueble (por ejemplo, Mobiliario).',
            'id_area.required' => 'Selecciona el área donde quedará el mueble.',
            'id_area.exists' => 'El área seleccionada no existe o está inactiva.',
            'id_usuario.required' => 'Selecciona a la persona responsable del mueble.',
            'id_usuario.exists' => 'La persona seleccionada no existe o está inactiva.',
            'fecha_ingreso.required' => 'Indica la fecha de ingreso.',
            'fecha_ingreso.before_or_equal' => 'La fecha de ingreso no puede ser posterior a hoy.',
            'precio.numeric' => 'El precio debe ser un número.',
            'precio.min' => 'El precio no puede ser negativo.',
            'facturas.max' => 'Puedes subir como máximo '.FacturaMueble::MAXIMO_POR_MUEBLE.' archivos de la factura.',
            'facturas.*.mimes' => 'La factura debe ser un PDF o una imagen (JPG, PNG, WEBP, GIF, BMP, TIFF, HEIC o AVIF).',
            'facturas.*.max' => 'Cada archivo de la factura debe pesar como máximo '.(FacturaMueble::PESO_MAXIMO_KB / 1024).' MB.',
            'facturas.*.uploaded' => 'No se pudo subir la factura. Revisa que pese menos de '.(FacturaMueble::PESO_MAXIMO_KB / 1024).' MB.',
        ];
    }
}
