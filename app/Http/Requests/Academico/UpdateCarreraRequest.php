<?php

namespace App\Http\Requests\Academico;


use App\Http\Requests\Concerns\ResolvesRouteId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCarreraRequest extends FormRequest
{
    use ResolvesRouteId;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $carreraId = $this->resolverIdRuta('carrera', 'id');

        return [
            'codigo' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9\-]+$/',
                Rule::unique('carreras', 'codigo')->ignore($carreraId),
            ],
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'estatus' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.required' => 'El código de la carrera es obligatorio.',
            'codigo.string' => 'El código de la carrera debe ser una cadena de texto.',
            'codigo.max' => 'El código de la carrera no puede exceder los 30 caracteres.',
            'codigo.regex' => 'El código de la carrera solo puede contener letras mayúsculas, números y guiones.',
            'codigo.unique' => 'Error: ya se había registrado una carrera con este código.',
            'nombre.required' => 'El nombre de la carrera es obligatorio.',
            'nombre.string' => 'El nombre de la carrera debe ser una cadena de texto.',
            'nombre.max' => 'El nombre de la carrera no puede exceder los 255 caracteres.',
            'estatus.boolean' => 'El estatus debe ser un valor booleano.',
        ];
    }
}
