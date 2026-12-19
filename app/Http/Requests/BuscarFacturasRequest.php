<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Búsqueda de facturas escaneadas: por nombre del archivo, mueble o número de factura.
 */
class BuscarFacturasRequest extends FormRequest
{
    public const TIPOS = ['pdf' => 'PDF', 'imagen' => 'Imagen'];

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
            'buscar' => ['nullable', 'string', 'max:150'],
            'tipo' => ['nullable', Rule::in(array_keys(self::TIPOS))],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'buscar.string' => 'La búsqueda debe ser un texto.',
            'buscar.max' => 'La búsqueda no debe pasar de 150 caracteres.',
            'tipo.in' => 'Elige PDF o Imagen.',
        ];
    }

    public function buscar(): ?string
    {
        return $this->validated('buscar');
    }

    public function tipo(): ?string
    {
        return $this->validated('tipo');
    }
}
