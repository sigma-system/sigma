<?php

namespace App\Http\Requests\Academico;


use Illuminate\Foundation\Http\FormRequest;

class StoreSemestreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100', 'unique:semestres,nombre'],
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
