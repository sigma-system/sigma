<?php

namespace App\Http\Requests\Academico;


use Illuminate\Foundation\Http\FormRequest;

class StoreTipoMateriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'in:Teórica,Práctica,Laboratorio', 'unique:tipo_materia,nombre'],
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
