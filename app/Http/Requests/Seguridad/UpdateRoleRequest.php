<?php

namespace App\Http\Requests\Seguridad;

use App\Http\Requests\Concerns\ResolvesRouteId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    use ResolvesRouteId;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->resolverIdRuta('id', 'role');

        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('roles', 'nombre')->ignore($id)],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'estatus' => ['nullable'],
        ];
    }
}
