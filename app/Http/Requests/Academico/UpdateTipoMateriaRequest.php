<?php

namespace App\Http\Requests\Academico;


use App\Http\Requests\Concerns\ResolvesRouteId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTipoMateriaRequest extends FormRequest
{
    use ResolvesRouteId;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tipoId = $this->resolverIdRuta('tipoMateria', 'tipo_materium', 'id');

        return [
            'nombre' => [
                'sometimes',
                'required',
                'string',
                'in:Teórica,Práctica,Laboratorio',
                Rule::unique('tipo_materia', 'nombre')->ignore($tipoId),
            ],
            'estatus' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del tipo de materia es obligatorio.',
            'nombre.string' => 'El nombre del tipo de materia debe ser una cadena de texto.',
            'nombre.in' => 'El tipo de materia debe ser Teórica, Práctica o Laboratorio.',
            'nombre.unique' => 'Este tipo de materia ya se encuentra registrado.',
            'estatus.boolean' => 'El estatus debe ser un valor booleano.',
        ];
    }
}
