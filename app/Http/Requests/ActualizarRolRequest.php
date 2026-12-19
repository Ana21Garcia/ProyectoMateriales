<?php

namespace App\Http\Requests;

use App\Enums\RolUsuario;
use App\Repositories\PersonaRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Cambio de rol de una persona (solo administradores). Siempre debe quedar al menos un administrador.
 */
class ActualizarRolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('administrar-roles');
    }

    protected function failedAuthorization(): never
    {
        throw new AuthorizationException('Solo un administrador puede cambiar los roles de las personas.');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rol' => ['required', Rule::enum(RolUsuario::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rol.required' => 'Selecciona el rol de la persona.',
            'rol.enum' => 'El rol seleccionado no es válido.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->rol() === RolUsuario::Administrador) {
                    return;
                }

                $personas = app(PersonaRepository::class);
                $persona = $personas->findOrFail((int) $this->route('persona'));

                if ($persona->esAdministrador() && $personas->totalAdministradores() <= 1) {
                    $validator->errors()->add('rol', 'Debe quedar al menos un administrador: asigna ese rol a otra persona antes de cambiar este.');
                }
            },
        ];
    }

    public function rol(): RolUsuario
    {
        return RolUsuario::from($this->input('rol'));
    }
}
