<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrelacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $preladoraCodigo = $this->materiaPreladora?->codigo;
        $preladoraNombre = $this->materiaPreladora?->nombre;
        $preladaCodigo = $this->materiaPrelada?->codigo;
        $preladaNombre = $this->materiaPrelada?->nombre;

        return [
            'carrera' => $this->whenLoaded('carrera', fn () => [
                'codigo' => $this->carrera?->codigo,
                'nombre' => $this->carrera?->nombre,
            ]),
            'relacion' => "{$preladoraCodigo} ({$preladoraNombre}) -> {$preladaCodigo} ({$preladaNombre})",
            'materia_preladora' => [
                'codigo' => $preladoraCodigo,
                'nombre' => $preladoraNombre,
            ],
            'materia_prelada' => [
                'codigo' => $preladaCodigo,
                'nombre' => $preladaNombre,
            ],
            'estatus' => (bool) $this->estatus,
        ];
    }
}
