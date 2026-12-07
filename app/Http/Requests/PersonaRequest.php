<?php

namespace App\Http\Requests;

use App\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PersonaRequest extends FormRequest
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
            'correo_usuario' => ['required', 'email', 'max:120', Rule::unique('usuario', 'Correo_Usuario')],
            'area_adscripcion' => ['nullable', 'string', 'max:120'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::enum(RolUsuario::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre_usuario.required' => 'Escribe el nombre de la persona.',
            'apaterno_usuario.required' => 'Escribe el apellido paterno.',
            'correo_usuario.required' => 'Escribe el correo institucional.',
            'correo_usuario.email' => 'Escribe un correo válido.',
            'correo_usuario.unique' => 'Ya hay una persona registrada con ese correo.',
            'roles.required' => 'Selecciona al menos un rol.',
            'roles.*.enum' => 'Uno de los roles seleccionados no es válido.',
        ];
    }
}
