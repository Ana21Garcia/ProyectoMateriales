<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Registros elegidos con las casillas del listado para un reporte general.
 */
class ReporteSeleccionRequest extends FormRequest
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
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'distinct'],
            'formato' => ['nullable', 'in:pdf,xlsx'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.required' => 'Selecciona al menos un registro para generar el reporte.',
            'ids.min' => 'Selecciona al menos un registro para generar el reporte.',
            'ids.max' => 'El reporte admite hasta 500 registros a la vez.',
        ];
    }

    /**
     * Formato pedido: "pdf" (predeterminado) o "xlsx" (Excel).
     */
    public function formato(): string
    {
        return $this->validated('formato') ?? 'pdf';
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_map('intval', $this->validated('ids'));
    }
}
