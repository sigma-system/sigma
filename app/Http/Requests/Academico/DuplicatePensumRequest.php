<?php

namespace App\Http\Requests\Academico;


use App\Models\Pensum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DuplicatePensumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_carrera_origen' => ['required', 'integer', 'exists:carreras,id'],
            'id_carrera_destino' => ['required', 'integer', 'exists:carreras,id', 'different:id_carrera_origen'],
            'reemplazar' => ['sometimes', 'boolean'],
            'clonar_prelaciones' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_carrera_origen.required' => 'La carrera de origen es obligatoria.',
            'id_carrera_origen.integer' => 'La carrera de origen seleccionada no es válida.',
            'id_carrera_origen.exists' => 'La carrera de origen seleccionada no existe.',
            'id_carrera_destino.required' => 'La carrera de destino es obligatoria.',
            'id_carrera_destino.integer' => 'La carrera de destino seleccionada no es válida.',
            'id_carrera_destino.exists' => 'La carrera de destino seleccionada no existe.',
            'id_carrera_destino.different' => 'La carrera de destino debe ser distinta a la carrera de origen.',
            'reemplazar.boolean' => 'El indicador de reemplazo debe ser un valor booleano.',
            'clonar_prelaciones.boolean' => 'El indicador de clonación de prelaciones debe ser un valor booleano.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $tieneOrigen = Pensum::where('id_carrera', $this->integer('id_carrera_origen'))
                ->where('estatus', true)
                ->exists();

            if (! $tieneOrigen) {
                $validator->errors()->add(
                    'id_carrera_origen',
                    'La carrera de origen no posee materias activas en su pensum para clonar.'
                );
            }
        });
    }
}
