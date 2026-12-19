<?php

namespace App\Http\Requests;

use App\Enums\EstadoIngreso;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Aprobación o rechazo de un ingreso pendiente.
 */
class CambiarEstadoIngresoRequest extends FormRequest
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
        throw new AuthorizationException('Solo un administrador puede aprobar o rechazar ingresos. El ingreso queda pendiente de autorización.');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in([EstadoIngreso::Aprobado->value, EstadoIngreso::Rechazado->value])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.required' => 'Indica si el ingreso se aprueba o se rechaza.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ];
    }

    public function estado(): EstadoIngreso
    {
        return EstadoIngreso::from($this->validated('estado'));
    }
}
