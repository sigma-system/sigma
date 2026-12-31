<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MateriaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'unidades_creditos' => (int) $this->unidades_creditos,
            'id_tipo_materia' => (int) $this->id_tipo_materia,
            'tipo' => $this->whenLoaded('tipo_materium', fn () => $this->tipo_materium?->nombre),
            'estatus' => (bool) $this->estatus,
        ];
    }
}
