<?php

namespace App\Http\Requests\Academico;


use App\Http\Requests\Concerns\ResolvesRouteId;
use App\Http\Requests\Concerns\ValidatesPrelacionCurricular;
use App\Models\Prelacione;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePrelacionRequest extends FormRequest
{
    use ResolvesRouteId;
    use ValidatesPrelacionCurricular;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_carrera' => ['sometimes', 'required', 'integer', 'exists:carreras,id'],
            'id_materia_prelada' => ['sometimes', 'required', 'integer', 'exists:materias,id'],
            'id_materia_preladora' => ['sometimes', 'required', 'integer', 'exists:materias,id'],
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
            'estatus.boolean' => 'El estatus debe ser un valor booleano.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $prelacionId = $this->resolverIdRuta('prelacion', 'prelacione', 'id');
            $prelacion = Prelacione::find($prelacionId);

            if (! $prelacion) {
                return;
            }

            $idCarrera = $this->filled('id_carrera') ? $this->integer('id_carrera') : $prelacion->id_carrera;
            $idPrelada = $this->filled('id_materia_prelada') ? $this->integer('id_materia_prelada') : $prelacion->id_materia_prelada;
            $idPreladora = $this->filled('id_materia_preladora') ? $this->integer('id_materia_preladora') : $prelacion->id_materia_preladora;

            $this->validarIntegridadPrelacion(
                $validator,
                $idCarrera,
                $idPrelada,
                $idPreladora,
                $prelacion->id
            );
        });
    }
}
