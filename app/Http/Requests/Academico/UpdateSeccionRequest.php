<?php

namespace App\Http\Requests\Academico;

use App\Http\Requests\Concerns\ResolvesRouteId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSeccionRequest extends FormRequest
{
    use ResolvesRouteId;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->resolverIdRuta('id', 'seccion');

        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('secciones', 'nombre')->ignore($id)],
            'estatus' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la sección es obligatorio.',
            'nombre.unique' => 'Ya existe otra sección registrada con ese nombre.',
        ];
    }
}
