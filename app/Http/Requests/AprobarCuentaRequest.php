<?php

namespace App\Http\Requests;

use App\Enums\EstatusCuenta;
use App\Enums\RolUsuario;
use App\Repositories\PersonaRepository;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Aprobación de una cuenta creada desde «Crear cuenta»: el administrador elige su rol.
 */
class AprobarCuentaRequest extends AdministrarCuentaRequest
{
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
            'rol.required' => 'Elige el rol de la persona antes de aprobar su cuenta.',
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
                $persona = app(PersonaRepository::class)->findOrFail((int) $this->route('persona'));

                if ($persona->estatusCuenta() !== EstatusCuenta::PorAprobar) {
                    $validator->errors()->add('cuenta', 'Esta cuenta no está esperando aprobación.');
                }
            },
        ];
    }

    public function rol(): RolUsuario
    {
        return RolUsuario::from($this->validated('rol'));
    }
}
