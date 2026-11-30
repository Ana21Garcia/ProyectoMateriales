<?php

namespace App\Http\Requests;

use App\Repositories\PerfilRepository;
use App\Rules\ContrasenaSegura;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CambiarContrasenaRequest extends FormRequest
{
    /**
     * Los errores se muestran en la sección de contraseña de la página de ajustes.
     */
    protected $errorBag = 'contrasena';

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
            'contrasena_actual' => ['required', 'string'],
            'contrasena' => ['required', 'string', 'max:72', new ContrasenaSegura, 'confirmed', 'different:contrasena_actual'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (filled($this->input('contrasena_actual'))
                    && ! app(PerfilRepository::class)->verificarContrasena($this->input('contrasena_actual'))) {
                    $validator->errors()->add('contrasena_actual', 'La contraseña actual no es correcta.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contrasena_actual.required' => 'Escribe tu contraseña actual.',
            'contrasena.required' => 'Escribe la nueva contraseña.',
            'contrasena.confirmed' => 'La confirmación no coincide con la nueva contraseña.',
            'contrasena.different' => 'La nueva contraseña debe ser distinta a la actual.',
            'contrasena.max' => 'La contraseña no debe pasar de 72 caracteres.',
        ];
    }
}
