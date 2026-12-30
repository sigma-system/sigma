<?php

namespace App\Http\Requests\Academico;


use App\Http\Requests\Concerns\ValidatesPensumUniqueness;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePensumRequest extends FormRequest
{
    use ValidatesPensumUniqueness;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_carrera' => ['required', 'integer', 'exists:carreras,id'],
            'id_semestre' => ['required', 'integer', 'exists:semestres,id'],
            'id_materia' => ['required', 'integer', 'exists:materias,id'],
            'estatus' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_carrera.required' => 'La carrera es obligatoria.',
            'id_carrera.integer' => 'La carrera seleccionada no es válida.',
            'id_carrera.exists' => 'La carrera seleccionada no existe.',
            'id_semestre.required' => 'El semestre es obligatorio.',
            'id_semestre.integer' => 'El semestre seleccionado no es válido.',
            'id_semestre.exists' => 'El semestre seleccionado no existe.',
            'id_materia.required' => 'La materia es obligatoria.',
            'id_materia.integer' => 'La materia seleccionada no es válida.',
            'id_materia.exists' => 'La materia seleccionada no existe.',
            'estatus.boolean' => 'El estatus debe ser un valor booleano.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->validarMateriasNoRegistradasEnPensum(
                $validator,
                'id_materia',
                $this->integer('id_carrera'),
                [$this->integer('id_materia')]
            );
        });
    }
}
