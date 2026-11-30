<?php

namespace App\Http\Requests;

use App\Rules\ContrasenaSegura;
use Illuminate\Foundation\Http\FormRequest;

class RestablecerContrasenaRequest extends FormRequest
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
            'codigo' => ['required', 'digits:6'],
            'correo' => ['required', 'string', 'email'],
            'contrasena' => ['required', 'string', 'max:72', new ContrasenaSegura, 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.required' => 'Escribe el código de 6 números que te llegó por correo.',
            'codigo.digits' => 'El código debe tener exactamente 6 números.',
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo electrónico válido.',
            'contrasena.required' => 'Escribe la nueva contraseña.',
            'contrasena.confirmed' => 'La confirmación no coincide con la nueva contraseña.',
            'contrasena.max' => 'La contraseña no debe pasar de 72 caracteres.',
        ];
    }
}
