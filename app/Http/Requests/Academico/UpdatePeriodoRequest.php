<?php

namespace App\Http\Requests\Academico;

use App\Http\Requests\Concerns\ResolvesRouteId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePeriodoRequest extends FormRequest
{
    use ResolvesRouteId;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->resolverIdRuta('id', 'periodo');

        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('periodo_academicos', 'nombre')->ignore($id)],
            'fecha_inicio' => ['sometimes', 'required', 'date'],
            'fecha_culminacion' => ['sometimes', 'required', 'date', 'after:fecha_inicio'],
            'estatus' => ['nullable'],
        ];
    }
}
