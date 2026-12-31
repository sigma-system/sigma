<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodoResource extends JsonResource
{
    private ?int $periodoActualId;

    public function __construct($resource, ?int $periodoActualId = null)
    {
        parent::__construct($resource);
        $this->periodoActualId = $periodoActualId;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'fecha_inicio' => $this->fecha_inicio?->format('Y-m-d'),
            'fecha_culminacion' => $this->fecha_culminacion?->format('Y-m-d'),
            'estatus' => $this->estatus ? 'Activo' : 'Inactivo',
            'esActual' => $this->periodoActualId !== null && (int) $this->id === $this->periodoActualId,
        ];
    }
}
