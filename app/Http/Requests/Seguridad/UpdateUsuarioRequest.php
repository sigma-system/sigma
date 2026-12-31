<?php

namespace App\Http\Requests\Seguridad;

use App\Http\Requests\Concerns\ResolvesRouteId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUsuarioRequest extends FormRequest
{
    use ResolvesRouteId;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->resolverIdRuta('id', 'usuario');

        return [
            'cedula' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('usuarios', 'cedula')->ignore($id)],
            'nombres' => ['sometimes', 'required', 'string', 'max:100'],
            'apellidos' => ['nullable', 'string', 'max:100'],
            'correo' => ['sometimes', 'required', 'email', 'max:100', Rule::unique('usuarios', 'correo')->ignore($id)],
            'clave' => ['nullable', 'string', 'min:8'],
            'roles' => ['sometimes', 'required', 'array', 'min:1'],
            'roles.*' => ['integer', 'exists:roles,id'],
            'estatus' => ['nullable'],
            'genero' => ['nullable', Rule::in(['Masculino', 'Femenino'])],
            'fecha_nacimiento' => ['nullable', 'date'],
            'estado' => ['nullable', 'string', 'max:100'],
            'municipio' => ['nullable', 'string', 'max:100'],
            'parroquia' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:30'],
        ];
    }
}
