<?php

namespace App\Http\Requests\Academico;


use App\Http\Requests\Concerns\ResolvesRouteId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSemestreRequest extends FormRequest
{
    use ResolvesRouteId;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $semestreId = $this->resolverIdRuta('semestre', 'id');

        return [
            'nombre' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('semestres', 'nombre')->ignore($semestreId),
            ],
            'estatus' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del semestre es obligatorio.',
            'nombre.string' => 'El nombre del semestre debe ser una cadena de texto.',
            'nombre.max' => 'El nombre del semestre no puede exceder los 100 caracteres.',
            'nombre.unique' => 'Este semestre ya se encuentra registrado.',
            'estatus.boolean' => 'El estatus debe ser un valor booleano.',
        ];
    }
}
