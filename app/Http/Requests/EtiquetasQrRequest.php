<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Muebles elegidos con las casillas del listado para imprimir sus etiquetas QR.
 */
class EtiquetasQrRequest extends FormRequest
{
    /**
     * Etiquetas por impresión: suficientes para varias hojas sin volver lenta la página.
     */
    public const MAXIMO = 200;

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
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAXIMO],
            'ids.*' => ['integer', 'min:1', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.required' => 'Selecciona al menos un mueble para imprimir su etiqueta.',
            'ids.min' => 'Selecciona al menos un mueble para imprimir su etiqueta.',
            'ids.max' => 'Puedes imprimir hasta '.self::MAXIMO.' etiquetas a la vez.',
            'ids.*.integer' => 'Uno de los muebles elegidos no es válido.',
        ];
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_map('intval', $this->validated('ids'));
    }
}
