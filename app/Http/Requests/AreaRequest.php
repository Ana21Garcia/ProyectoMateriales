<?php

namespace App\Http\Requests;

use App\Enums\Estatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Quita espacios de más para que "Salón  B9 " y "Salón B9" cuenten como el mismo nombre.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre_area' => preg_replace('/\s+/u', ' ', trim((string) $this->input('nombre_area'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre_area' => [
                'required', 'string', 'max:100',
                Rule::unique('area', 'Nombre_Area')
                    ->where('Id_Edificio', $this->integer('id_edificio'))
                    ->ignore($this->route('area'), 'Id_Area'),
            ],
            'descripcion_area' => ['nullable', 'string', 'max:255'],
            'id_edificio' => ['required', 'integer', Rule::exists('edificio', 'Id_Edificio')],
            'estatus' => ['required', Rule::enum(Estatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre_area.required' => 'Escribe el nombre del área (por ejemplo, Salón B9).',
            'nombre_area.max' => 'El nombre no debe pasar de 100 caracteres.',
            'nombre_area.unique' => 'Ya existe un área con ese nombre en el edificio seleccionado.',
            'descripcion_area.max' => 'La descripción no debe pasar de 255 caracteres.',
            'id_edificio.required' => 'Selecciona el edificio y la planta donde está el área.',
            'id_edificio.exists' => 'El edificio seleccionado no existe.',
            'estatus.required' => 'Selecciona el estatus del área.',
        ];
    }
}
