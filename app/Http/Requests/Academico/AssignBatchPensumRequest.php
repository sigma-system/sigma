<?php

namespace App\Http\Requests\Academico;

use App\Http\Requests\Concerns\ValidatesPensumUniqueness;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AssignBatchPensumRequest extends FormRequest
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
            'materias' => ['required', 'array', 'min:1'],
            'materias.*' => ['required', 'integer', 'distinct', 'exists:materias,id'],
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
            'materias.required' => 'Debes seleccionar al menos una materia de la lista.',
            'materias.array' => 'La lista de materias debe ser un arreglo válido.',
            'materias.min' => 'Debes seleccionar al menos una materia de la lista.',
            'materias.*.required' => 'Cada elemento de la lista de materias es obligatorio.',
            'materias.*.integer' => 'Cada materia debe ser un identificador numérico válido.',
            'materias.*.distinct' => 'La lista contiene materias repetidas.',
            'materias.*.exists' => 'Una o más materias seleccionadas no existen.',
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
                'materias',
                $this->integer('id_carrera'),
                array_map('intval', $this->input('materias', []))
            );
        });
    }
}
