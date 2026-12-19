<?php

namespace App\Http\Requests;

use App\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta de una persona. Solo el administrador elige su rol; si la registra
 * un resguardante, la persona queda como resguardante.
 */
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
            'rol' => $this->puedeElegirRol()
                ? ['required', Rule::enum(RolUsuario::class)]
                : ['prohibited'],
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
            'rol.required' => 'Selecciona el rol de la persona.',
            'rol.enum' => 'El rol seleccionado no es válido.',
            'rol.prohibited' => 'Solo un administrador puede elegir el rol. La persona se registrará como resguardante.',
        ];
    }

    /**
     * Rol con el que se registra la persona.
     */
    public function rol(): RolUsuario
    {
        return $this->puedeElegirRol()
            ? RolUsuario::from($this->validated('rol'))
            : RolUsuario::Resguardante;
    }

    private function puedeElegirRol(): bool
    {
        return (bool) $this->user()?->can('administrar-roles');
    }
}
