<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarreraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'estatus' => (bool) $this->estatus,
        ];
    }
}
