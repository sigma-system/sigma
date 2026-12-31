<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $rolesActivos = $this->usuario_rols
            ->where('estatus', true)
            ->map(fn ($ur) => $ur->role)
            ->filter()
            ->values();

        $primerRol = $rolesActivos->first()
            ?? $this->usuario_rols->first()?->role;

        return [
            'id' => $this->id,
            'cedula' => $this->cedula,
            'nombres' => $this->nombres,
            'apellidos' => $this->apellidos,
            'correo' => $this->correo,
            'roles' => $rolesActivos->map(fn ($r) => [
                'id' => (int) $r->id,
                'nombre' => $r->nombre,
            ])->values()->all(),
            'rolesIds' => $rolesActivos->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'rol' => $primerRol ? mb_strtolower(trim($primerRol->nombre)) : '',
            'rolNombre' => $primerRol?->nombre ?? 'Sin rol',
            'id_rol' => $primerRol?->id,
            'estatus' => $this->estatus ? 'Activo' : 'Inactivo',
        ];
    }
}
