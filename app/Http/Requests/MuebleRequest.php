<?php

namespace App\Http\Requests;

use App\Enums\EstadoMueble;
use App\Models\FacturaMueble;
use App\Models\Mueble;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class MuebleRequest extends FormRequest
{
    private ?Mueble $muebleActual = null;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'codigo_mueble' => mb_strtoupper(trim((string) $this->input('codigo_mueble'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $mueble = $this->mueble();
        $facturasDisponibles = FacturaMueble::MAXIMO_POR_MUEBLE - ($mueble?->facturas()->count() ?? 0);
        $estadoBloqueado = EstadoMueble::tryFrom((string) $mueble?->Estado_Mueble)?->loAsignaOtroModulo() ?? false;

        return [
            'codigo_mueble' => ['required', 'string', 'max:60', Rule::unique('mueble', 'Codigo_Mueble')->ignore($mueble?->Id_Mueble, 'Id_Mueble')],
            'nombre_mueble' => ['required', 'string', 'max:120'],
            'categoria' => ['required', 'string', 'max:80'],
            'marca_mueble' => ['nullable', 'string', 'max:80'],
            'modelo_mueble' => ['nullable', 'string', 'max:100'],
            'descripcion_mueble' => ['nullable', 'string', 'max:255'],
            'descri_ubicacion' => ['nullable', 'string', 'max:255'],
            'id_area' => ['required', 'integer', Rule::exists('area', 'Id_Area')->where('Estatus', 'Activo')],
            'id_usuario' => ['nullable', 'integer', Rule::exists('usuario', 'Id_Usuario')->where('Estatus', Usuario::ACTIVO)],
            'estado_mueble' => [
                Rule::requiredIf(! $estadoBloqueado),
                'nullable',
                Rule::in(array_map(fn (EstadoMueble $estado) => $estado->value, EstadoMueble::seleccionables())),
            ],
            'piezas' => ['required', 'integer', 'min:0', 'max:100000'],
            'facturas' => ['nullable', 'array', 'max:'.max(0, $facturasDisponibles)],
            'facturas.*' => [File::types(FacturaMueble::EXTENSIONES)->max(FacturaMueble::PESO_MAXIMO_KB)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maximo = FacturaMueble::MAXIMO_POR_MUEBLE;
        $pesoMb = FacturaMueble::PESO_MAXIMO_KB / 1024;

        return [
            'codigo_mueble.required' => 'Escribe el código de inventario (por ejemplo, ITS-MOB-0100).',
            'codigo_mueble.unique' => 'Ya hay un mueble registrado con ese código.',
            'nombre_mueble.required' => 'Escribe el nombre del mueble.',
            'categoria.required' => 'Escribe la categoría del mueble.',
            'id_area.required' => 'Selecciona el área donde se encuentra.',
            'id_area.exists' => 'El área seleccionada no existe o está inactiva.',
            'id_usuario.exists' => 'La persona seleccionada no existe o está inactiva.',
            'estado_mueble.required' => 'Selecciona el estado físico del mueble.',
            'estado_mueble.in' => 'El estado seleccionado no es válido.',
            'piezas.required' => 'Indica cuántas piezas hay.',
            'piezas.integer' => 'Las piezas deben ser un número entero.',
            'piezas.min' => 'Las piezas no pueden ser negativas.',
            'facturas.max' => "Cada mueble puede tener como máximo {$maximo} facturas. Elimina una antes de subir otra.",
            'facturas.*.mimes' => 'La factura debe ser un PDF o una imagen (JPG, PNG, WEBP, GIF, BMP, TIFF, HEIC o AVIF).',
            'facturas.*.max' => "Cada factura debe pesar como máximo {$pesoMb} MB.",
            'facturas.*.uploaded' => "No se pudo subir la factura. Revisa que pese menos de {$pesoMb} MB.",
        ];
    }

    private function mueble(): ?Mueble
    {
        if ($this->route('mueble') && ! $this->muebleActual) {
            $this->muebleActual = Mueble::query()->find($this->route('mueble'));
        }

        return $this->muebleActual;
    }
}
