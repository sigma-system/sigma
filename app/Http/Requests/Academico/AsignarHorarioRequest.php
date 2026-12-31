<?php

namespace App\Http\Requests\Academico;

use Illuminate\Foundation\Http\FormRequest;

class AsignarHorarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_profesor_seccion' => ['required', 'integer', 'exists:profesor_seccion,id'],
            'bloques' => ['required', 'array', 'min:1'],
            'bloques.*.dia_semana' => ['required', 'string', 'in:Lunes,Martes,Miercoles,Miércoles,Jueves,Viernes,Sabado,Sábado'],
            'bloques.*.id_bloque_horario' => ['required', 'integer', 'exists:bloque_horario,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_profesor_seccion.required' => 'Selecciona la materia/sección ofertada.',
            'bloques.required' => 'Debes seleccionar al menos un bloque horario.',
            'bloques.*.dia_semana.in' => 'El día de la semana no es válido.',
        ];
    }
}
