<?php

namespace App\Http\Requests\Academico;

use Illuminate\Foundation\Http\FormRequest;

class StorePeriodoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:50', 'unique:periodo_academicos,nombre'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_culminacion' => ['required', 'date', 'after:fecha_inicio'],
            'estatus' => ['nullable'],
        ];
    }
}
