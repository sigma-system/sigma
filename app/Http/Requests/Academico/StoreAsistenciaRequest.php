<?php

namespace App\Http\Requests\Academico;

use Illuminate\Foundation\Http\FormRequest;

class StoreAsistenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'periodo' => ['required'],
            'carrera_id' => ['nullable'],
            'materia_id' => ['required'],
            'seccion' => ['required'],
            'fecha' => ['required', 'date'],
            'observacion' => ['nullable', 'string', 'max:255'],
            'estados' => ['required', 'array'],
        ];
    }
}
