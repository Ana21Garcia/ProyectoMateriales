<?php

namespace App\Http\Requests;

use App\Enums\EstatusCuenta;
use App\Rules\ContrasenaSegura;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Solicitud de cuenta desde «Crear cuenta» (con cualquier correo electrónico).
 *
 * Si el correo ya pidió una cuenta y nunca lo verificó, se puede volver a solicitar
 * (se actualizan sus datos y se envía un código nuevo).
 */
class RegistrarCuentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'correo_usuario' => mb_strtolower(trim((string) $this->input('correo_usuario'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre_usuario' => ['required', 'string', 'max:100'],
            'apaterno_usuario' => ['required', 'string', 'max:80'],
            'amaterno_responsable' => ['nullable', 'string', 'max:80'],
            'correo_usuario' => [
                'required', 'email', 'max:120',
                Rule::unique('usuario', 'Correo_Usuario')->where(
                    fn (Builder $consulta) => $consulta->where(
                        fn (Builder $estatus) => $estatus->whereNull('Estatus')->orWhere('Estatus', '!=', EstatusCuenta::PorVerificar->value)
                    )
                ),
            ],
            'area_adscripcion' => ['nullable', 'string', 'max:120'],
            'contrasena' => ['required', 'string', 'max:72', new ContrasenaSegura, 'confirmed'],
            'acepto_terminos' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre_usuario.required' => 'Escribe tu nombre.',
            'apaterno_usuario.required' => 'Escribe tu apellido paterno.',
            'correo_usuario.required' => 'Escribe tu correo electrónico.',
            'correo_usuario.email' => 'Escribe un correo válido.',
            'correo_usuario.unique' => 'Ya hay una cuenta con ese correo. Inicia sesión o usa «¿Olvidaste tu contraseña?».',
            'contrasena.required' => 'Crea una contraseña.',
            'contrasena.confirmed' => 'La confirmación no coincide con la contraseña.',
            'contrasena.max' => 'La contraseña no debe pasar de 72 caracteres.',
            'acepto_terminos.accepted' => 'Para crear tu cuenta debes aceptar los Términos y condiciones y el Aviso de privacidad.',
        ];
    }
}
