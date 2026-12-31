<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class RoleResource extends JsonResource
{
    private ?Collection $modulos;

    private array $actions;

    public function __construct($resource, ?Collection $modulos = null, array $actions = [])
    {
        parent::__construct($resource);
        $this->modulos = $modulos;
        $this->actions = $actions;
    }

    public function toArray(Request $request): array
    {
        $matriz = [];

        if ($this->modulos !== null) {
            foreach ($this->modulos as $modulo) {
                $modNombre = trim($modulo->nombre);
                $matriz[$modNombre] = [];
                foreach ($this->actions as $accion) {
                    $matriz[$modNombre][$accion] = false;
                }
            }

            foreach ($this->rol_permisos as $rp) {
                if (! $rp->modulo || ! $rp->permiso) {
                    continue;
                }
                $modNombre = trim($rp->modulo->nombre);
                $actKey = mb_strtolower(trim($rp->permiso->nombre));
                if (array_key_exists($modNombre, $matriz)) {
                    $matriz[$modNombre][$actKey] = (bool) $rp->estatus;
                }
            }
        }

        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'estatus' => $this->estatus ? 'Activo' : 'Inactivo',
            'isSystem' => mb_strtolower(trim($this->nombre)) === 'administrador',
            'usuariosCount' => (int) ($this->usuarios_activos_count ?? 0),
            'permisos' => $matriz,
        ];
    }
}
