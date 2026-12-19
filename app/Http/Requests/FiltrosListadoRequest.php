<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros de los listados de la API: búsqueda, estado, tipo, persona y página.
 * Impide que lleguen arreglos o textos enormes donde se espera un texto corto.
 */
class FiltrosListadoRequest extends FormRequest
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
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'string', 'max:30'],
            'tipo' => ['nullable', 'string', 'max:30'],
            'persona' => ['nullable', 'integer', 'min:1'],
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
            'buscar.max' => 'La búsqueda no debe pasar de 100 caracteres.',
            'estado.string' => 'El estado debe ser un texto.',
            'tipo.string' => 'El tipo debe ser un texto.',
            'persona.integer' => 'La persona debe indicarse con su número.',
            'page.integer' => 'La página debe ser un número.',
        ];
    }

    public function buscar(): ?string
    {
        return $this->validated('buscar');
    }

    public function estado(): string
    {
        return (string) $this->validated('estado');
    }

    public function tipo(): string
    {
        return (string) $this->validated('tipo');
    }
}
