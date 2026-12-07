<?php

namespace App\Http\Requests;

use App\Repositories\PerfilRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Datos del perfil: nombre y correo con el que se inicia sesión.
 * Cambiar el correo pide la contraseña actual.
 */
class ActualizarPerfilRequest extends FormRequest
{
    /**
     * Los errores se muestran en la sección de datos de la página para editar el perfil.
     */
    protected $errorBag = 'perfil';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $limpiar = fn (string $campo) => preg_replace('/\s+/u', ' ', trim((string) $this->input($campo)));

        $this->merge([
            'nombre_usuario' => $limpiar('nombre_usuario'),
            'apaterno_usuario' => $limpiar('apaterno_usuario'),
            'amaterno_responsable' => $limpiar('amaterno_responsable') ?: null,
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
                Rule::unique('usuario', 'Correo_Usuario')->ignore($this->user()?->getAuthIdentifier(), 'Id_Usuario'),
            ],
            'contrasena_actual' => ['nullable', 'string'],
        ];
    }

    /**
     * El correo es el usuario para iniciar sesión: cambiarlo pide la contraseña actual.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $perfil = app(PerfilRepository::class);

                if ($validator->errors()->has('correo_usuario') || $this->input('correo_usuario') === mb_strtolower($perfil->correoActual())) {
                    return;
                }

                if (blank($this->input('contrasena_actual'))) {
                    $validator->errors()->add('contrasena_actual', 'Para cambiar tu correo escribe tu contraseña actual.');
                } elseif (! $perfil->verificarContrasena($this->input('contrasena_actual'))) {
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
            'nombre_usuario.required' => 'Escribe tu nombre.',
            'nombre_usuario.max' => 'El nombre no debe pasar de 100 caracteres.',
            'apaterno_usuario.required' => 'Escribe tu apellido paterno.',
            'correo_usuario.required' => 'Escribe tu correo electrónico.',
            'correo_usuario.email' => 'Escribe un correo electrónico válido.',
            'correo_usuario.unique' => 'Ese correo ya lo usa otra persona.',
        ];
    }

    /**
     * @return array{nombre_usuario: string, apaterno_usuario: string, amaterno_responsable: ?string, correo_usuario: string}
     */
    public function datos(): array
    {
        return $this->safe()->only(['nombre_usuario', 'apaterno_usuario', 'amaterno_responsable', 'correo_usuario']);
    }
}
