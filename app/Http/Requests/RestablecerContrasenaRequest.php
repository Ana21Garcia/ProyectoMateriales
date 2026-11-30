<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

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
            'token' => ['required', 'string'],
            'correo' => ['required', 'string', 'email'],
            'contrasena' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => 'El enlace de recuperación no es válido. Solicita uno nuevo.',
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo electrónico válido.',
            'contrasena.required' => 'Escribe la nueva contraseña.',
            'contrasena.confirmed' => 'La confirmación no coincide con la nueva contraseña.',
            'contrasena.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'contrasena.letters' => 'La nueva contraseña debe incluir al menos una letra.',
            'contrasena.numbers' => 'La nueva contraseña debe incluir al menos un número.',
        ];
    }
}
