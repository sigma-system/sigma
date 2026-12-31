<?php

namespace App\Http\Requests\Academico;

use Illuminate\Foundation\Http\FormRequest;

class StoreOfertaLoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_periodo_academico' => ['required', 'integer', 'exists:periodo_academicos,id'],
            'id_carrera' => ['required', 'integer', 'exists:carreras,id'],
            'id_seccion' => ['required', 'integer', 'exists:secciones,id'],
            'id_semestre' => ['nullable', 'integer', 'exists:semestres,id'],
            'id_usuario' => ['nullable', 'integer', 'exists:usuarios,id'],
            'asignaciones' => ['required', 'array', 'min:1'],
            'asignaciones.*.id_materia' => ['required', 'integer', 'exists:materias,id'],
            'asignaciones.*.id_usuario' => ['nullable', 'integer', 'exists:usuarios,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_periodo_academico.required' => 'Selecciona un período académico.',
            'id_carrera.required' => 'Selecciona una carrera.',
            'id_seccion.required' => 'Selecciona una sección.',
            'asignaciones.required' => 'Debes seleccionar al menos una materia.',
            'asignaciones.min' => 'Debes seleccionar al menos una materia.',
        ];
    }
}
