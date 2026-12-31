<?php

namespace App\Http\Requests\Academico;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHorarioBloqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_profesor_seccion' => ['sometimes', 'required', 'integer', 'exists:profesor_seccion,id'],
            'dia_semana' => ['required', 'string', 'in:Lunes,Martes,Miercoles,Miércoles,Jueves,Viernes,Sabado,Sábado'],
            'id_bloque_horario' => ['required', 'integer', 'exists:bloque_horario,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'dia_semana.in' => 'El día de la semana no es válido.',
            'id_bloque_horario.required' => 'Selecciona el bloque de hora.',
        ];
    }
}
