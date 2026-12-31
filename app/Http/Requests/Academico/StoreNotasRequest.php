<?php

namespace App\Http\Requests\Academico;

use Illuminate\Foundation\Http\FormRequest;

class StoreNotasRequest extends FormRequest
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
            'seccion' => ['nullable'],
            'notas' => ['required', 'array'],
        ];
    }
}
