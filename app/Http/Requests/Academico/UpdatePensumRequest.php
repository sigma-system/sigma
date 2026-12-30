<?php

namespace App\Http\Requests\Academico;


use App\Http\Requests\Concerns\ResolvesRouteId;
use App\Http\Requests\Concerns\ValidatesPensumUniqueness;
use App\Models\Pensum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePensumRequest extends FormRequest
{
    use ResolvesRouteId;
    use ValidatesPensumUniqueness;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_carrera' => ['sometimes', 'required', 'integer', 'exists:carreras,id'],
            'id_semestre' => ['sometimes', 'required', 'integer', 'exists:semestres,id'],
            'id_materia' => ['sometimes', 'required', 'integer', 'exists:materias,id'],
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

            $pensumId = $this->resolverIdRuta('pensum', 'id');
            $pensum = Pensum::find($pensumId);

            if (! $pensum) {
                return;
            }

            $idCarrera = $this->filled('id_carrera') ? $this->integer('id_carrera') : $pensum->id_carrera;
            $idMateria = $this->filled('id_materia') ? $this->integer('id_materia') : $pensum->id_materia;

            $this->validarMateriasNoRegistradasEnPensum(
                $validator,
                'id_materia',
                $idCarrera,
                [$idMateria],
                $pensum->id
            );
        });
    }
}
