<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeccionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'nombre' => $this->nombre,
            'estatus' => $this->estatus ? 'Activo' : 'Inactivo',
            'activo' => (bool) $this->estatus,
            'ofertasCount' => (int) ($this->ofertas_activas_count ?? 0),
        ];
    }
}
