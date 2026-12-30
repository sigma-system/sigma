<?php

namespace App\Http\Requests\Academico;


use App\Http\Requests\Concerns\ResolvesRouteId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMateriaRequest extends FormRequest
{
    use ResolvesRouteId;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $materiaId = $this->resolverIdRuta('materia', 'id');

        return [
            'codigo' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9\-]+$/',
                Rule::unique('materias', 'codigo')->ignore($materiaId),
            ],
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'unidades_creditos' => ['sometimes', 'required', 'integer', 'min:1', 'max:20'],
            'id_tipo_materia' => ['sometimes', 'required', 'integer', 'exists:tipo_materia,id'],
            'estatus' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.required' => 'El código de la materia es obligatorio.',
            'codigo.string' => 'El código de la materia debe ser una cadena de texto.',
            'codigo.max' => 'El código de la materia no puede exceder los 30 caracteres.',
            'codigo.regex' => 'El código de la materia solo puede contener letras mayúsculas, números y guiones.',
            'codigo.unique' => 'Error: ya se había registrado una materia con este código.',
            'nombre.required' => 'El nombre de la materia es obligatorio.',
            'nombre.string' => 'El nombre de la materia debe ser una cadena de texto.',
            'nombre.max' => 'El nombre de la materia no puede exceder los 255 caracteres.',
            'unidades_creditos.required' => 'Las unidades de crédito son obligatorias.',
            'unidades_creditos.integer' => 'Las unidades de crédito deben ser un número entero.',
            'unidades_creditos.min' => 'Las unidades de crédito deben ser al menos 1.',
            'unidades_creditos.max' => 'Las unidades de crédito no pueden exceder 20.',
            'id_tipo_materia.required' => 'El tipo de materia es obligatorio.',
            'id_tipo_materia.integer' => 'El tipo de materia seleccionado no es válido.',
            'id_tipo_materia.exists' => 'El tipo de materia seleccionado no existe.',
            'estatus.boolean' => 'El estatus debe ser un valor booleano.',
        ];
    }
}
