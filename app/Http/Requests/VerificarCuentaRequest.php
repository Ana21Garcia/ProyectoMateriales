<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Código de 6 dígitos que llegó al correo de la cuenta nueva.
 */
class VerificarCuentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'correo' => mb_strtolower(trim((string) $this->input('correo'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'correo' => ['required', 'email', 'max:120'],
            'codigo' => ['required', 'digits:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'correo.required' => 'Escribe el correo con el que creaste tu cuenta.',
            'correo.email' => 'Escribe un correo válido.',
            'codigo.required' => 'Escribe el código de 6 números que te llegó por correo.',
            'codigo.digits' => 'El código debe tener exactamente 6 números.',
        ];
    }
}
