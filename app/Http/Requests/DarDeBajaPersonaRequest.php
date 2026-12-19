<?php

namespace App\Http\Requests;

use App\Enums\EstatusCuenta;
use App\Repositories\PersonaRepository;
use Illuminate\Validation\Validator;

/**
 * Baja de una persona (solo administradores): ya no podrá iniciar sesión.
 * Nadie se da de baja a sí mismo y siempre debe quedar al menos un administrador activo.
 */
class DarDeBajaPersonaRequest extends AdministrarCuentaRequest
{
    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $personas = app(PersonaRepository::class);
                $persona = $personas->findOrFail((int) $this->route('persona'));

                if ($persona->is($this->user())) {
                    $validator->errors()->add('baja', 'No puedes darte de baja a ti mismo.');
                } elseif ($persona->estatusCuenta() !== EstatusCuenta::Activo) {
                    $validator->errors()->add('baja', 'Solo se puede dar de baja a una persona con la cuenta activa.');
                } elseif ($persona->esAdministrador() && $personas->totalAdministradores() <= 1) {
                    $validator->errors()->add('baja', 'Debe quedar al menos un administrador activo: asigna ese rol a otra persona antes.');
                }
            },
        ];
    }
}
