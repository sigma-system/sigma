<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $asignacion = $this->usuario_rols->firstWhere('estatus', true)
            ?? $this->usuario_rols->first();
        $role = $asignacion?->role;

        return [
            'id' => $this->id,
            'cedula' => $this->cedula,
            'nombres' => $this->nombres,
            'apellidos' => $this->apellidos,
            'correo' => $this->correo,
            'rol' => $role ? mb_strtolower(trim($role->nombre)) : '',
            'rolNombre' => $role?->nombre ?? 'Sin rol',
            'id_rol' => $role?->id,
            'estatus' => $this->estatus ? 'Activo' : 'Inactivo',
        ];
    }
}
