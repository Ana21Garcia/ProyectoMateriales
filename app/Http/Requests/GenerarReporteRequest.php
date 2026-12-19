<?php

namespace App\Http\Requests;

use App\Enums\ModuloReporte;
use App\Enums\TipoMovimiento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Parámetros del generador de reportes: módulo, periodo, filtros y columnas.
 * Al guardar el reporte también se pide un nombre.
 */
class GenerarReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Limpia espacios del nombre para que "No. 1643 " y "No. 1643" cuenten como el mismo.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('nombre')) {
            $this->merge(['nombre' => preg_replace('/\s+/u', ' ', trim((string) $this->input('nombre')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $modulo = ModuloReporte::tryFrom((string) $this->input('modulo'));

        return [
            'modulo' => ['required', Rule::enum(ModuloReporte::class)],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'estado' => ['nullable', 'string'],
            'tipo' => ['nullable', Rule::enum(TipoMovimiento::class)],
            'persona' => ['nullable', 'integer', Rule::exists('usuario', 'Id_Usuario')],
            'columnas' => ['required', 'array', 'min:1'],
            'columnas.*' => ['string', Rule::in(array_keys($modulo?->columnas() ?? []))],
            'nombre' => $this->routeIs('reportes.guardar', 'api.v1.reportes.guardar')
                ? ['required', 'string', 'max:100', Rule::unique('reporte_guardado', 'Nombre_Reporte')->where('Id_Usuario', $this->user()?->getAuthIdentifier())]
                : ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * El estado debe pertenecer al módulo elegido.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $modulo = ModuloReporte::tryFrom((string) $this->input('modulo'));

                if ($modulo && filled($this->input('estado')) && ! $modulo->estadoDesde($this->input('estado'))) {
                    $validator->errors()->add('estado', 'El estado elegido no corresponde al módulo.');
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
            'modulo.required' => 'Elige si el reporte es de movimientos o de resguardos.',
            'fecha_inicio.date' => 'La fecha de inicio no es válida.',
            'fecha_fin.date' => 'La fecha de fin no es válida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la de inicio.',
            'persona.exists' => 'La persona elegida no existe.',
            'columnas.required' => 'Marca al menos una columna para el reporte.',
            'columnas.min' => 'Marca al menos una columna para el reporte.',
            'columnas.*.in' => 'Una de las columnas elegidas no existe.',
            'nombre.required' => 'Escribe un nombre para guardar el reporte.',
            'nombre.max' => 'El nombre no debe pasar de 100 caracteres.',
            'nombre.unique' => 'Ya tienes un reporte guardado con ese nombre. Usa otro nombre para no confundirlos.',
        ];
    }

    /**
     * @return array{modulo: string, fecha_inicio: ?string, fecha_fin: ?string, estado: ?string, tipo: ?string, persona: ?int, columnas: list<string>, nombre: ?string}
     */
    public function parametros(): array
    {
        $datos = $this->validated();

        return [
            'modulo' => $datos['modulo'],
            'fecha_inicio' => $datos['fecha_inicio'] ?? null,
            'fecha_fin' => $datos['fecha_fin'] ?? null,
            'estado' => $datos['estado'] ?? null,
            'tipo' => $datos['modulo'] === ModuloReporte::Movimientos->value ? ($datos['tipo'] ?? null) : null,
            'persona' => $datos['modulo'] === ModuloReporte::Resguardos->value && filled($datos['persona'] ?? null) ? (int) $datos['persona'] : null,
            'columnas' => array_values($datos['columnas']),
            'nombre' => isset($datos['nombre']) ? trim($datos['nombre']) : null,
        ];
    }
}
