<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Acciones sobre la cuenta de otra persona (aprobar, rechazar, dar de baja o reactivar):
 * solo las hace un administrador. Las reglas de cada caso están en PersonaRepository.
 */
class AdministrarCuentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('administrar-roles');
    }

    protected function failedAuthorization(): never
    {
        throw new AuthorizationException('Solo un administrador puede aprobar, rechazar o dar de baja cuentas.');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
