<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PensumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'id_carrera' => (int) $this->id_carrera,
            'id_semestre' => (int) $this->id_semestre,
            'id_materia' => (int) $this->id_materia,
            'carrera' => $this->whenLoaded('carrera', fn () => [
                'codigo' => $this->carrera?->codigo,
                'nombre' => $this->carrera?->nombre,
            ]),
            'semestre' => $this->whenLoaded('semestre', fn () => $this->semestre?->nombre),
            'materia' => $this->whenLoaded('materia', fn () => [
                'codigo' => $this->materia?->codigo,
                'nombre' => $this->materia?->nombre,
                'unidades_creditos' => (int) $this->materia?->unidades_creditos,
                'tipo' => $this->materia?->tipo_materium?->nombre,
            ]),
            'estatus' => (bool) $this->estatus,
        ];
    }
}
