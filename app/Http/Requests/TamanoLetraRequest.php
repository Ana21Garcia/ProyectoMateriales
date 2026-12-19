<?php

namespace App\Http\Requests;

use App\Enums\TamanoLetra;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tamaño de letra que la persona quiere ver en el sistema.
 */
class TamanoLetraRequest extends FormRequest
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
            'tamano_letra' => ['required', Rule::enum(TamanoLetra::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tamano_letra.required' => 'Elige un tamaño de letra.',
            'tamano_letra.enum' => 'El tamaño de letra elegido no es válido.',
        ];
    }

    public function tamano(): TamanoLetra
    {
        return TamanoLetra::from($this->validated('tamano_letra'));
    }
}
