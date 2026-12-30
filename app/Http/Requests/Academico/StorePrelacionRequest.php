<?php

namespace App\Http\Requests\Academico;


use App\Http\Requests\Concerns\ValidatesPrelacionCurricular;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePrelacionRequest extends FormRequest
{
    use ValidatesPrelacionCurricular;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_carrera' => ['required', 'integer', 'exists:carreras,id'],
            'id_materia_prelada' => ['required', 'integer', 'exists:materias,id'],
            'id_materia_preladora' => ['required', 'integer', 'exists:materias,id', 'different:id_materia_prelada'],
            'estatus' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_carrera.required' => 'La carrera es obligatoria.',
            'id_carrera.integer' => 'La carrera seleccionada no es válida.',
            'id_carrera.exists' => 'La carrera seleccionada no existe.',
            'id_materia_prelada.required' => 'La materia prelada es obligatoria.',
            'id_materia_prelada.integer' => 'La materia prelada seleccionada no es válida.',
            'id_materia_prelada.exists' => 'La materia prelada seleccionada no existe.',
            'id_materia_preladora.required' => 'La materia preladora es obligatoria.',
            'id_materia_preladora.integer' => 'La materia preladora seleccionada no es válida.',
            'id_materia_preladora.exists' => 'La materia preladora seleccionada no existe.',
            'id_materia_preladora.different' => 'Una materia no puede prelarse a sí misma.',
            'estatus.boolean' => 'El estatus debe ser un valor booleano.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->validarIntegridadPrelacion(
                $validator,
                $this->integer('id_carrera'),
                $this->integer('id_materia_prelada'),
                $this->integer('id_materia_preladora')
            );
        });
    }
}
