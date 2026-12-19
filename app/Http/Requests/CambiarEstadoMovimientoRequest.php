<?php

namespace App\Http\Requests;

use App\Enums\EstadoMovimiento;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación de un movimiento en curso: completarlo, rechazarlo o dar de baja el mueble.
 */
class CambiarEstadoMovimientoRequest extends FormRequest
{
    /**
     * Solo un administrador valida; el resguardante espera su autorización.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('validar');
    }

    protected function failedAuthorization(): never
    {
        throw new AuthorizationException('Solo un administrador puede validar movimientos. El movimiento queda pendiente de autorización.');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'estado_mov' => ['required', Rule::enum(EstadoMovimiento::class)->except([EstadoMovimiento::EnCurso])],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'estado_mov' => 'estado',
            'observaciones' => 'observaciones',
        ];
    }

    public function estado(): EstadoMovimiento
    {
        return EstadoMovimiento::from($this->validated('estado_mov'));
    }
}
