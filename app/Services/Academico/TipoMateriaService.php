<?php

namespace App\Services\Academico;

use App\Models\TipoMaterium;
use Illuminate\Database\Eloquent\Collection;

class TipoMateriaService extends BaseAcademicoService
{
    protected function modelo(): string
    {
        return TipoMaterium::class;
    }

    public function listarActivos(): Collection
    {
        return $this->consultarPorEstatus(true);
    }

    public function listarInhabilitados(): Collection
    {
        return $this->consultarPorEstatus(false);
    }

    public function crear(array $datos): TipoMaterium
    {
        return TipoMaterium::create([
            'nombre' => $datos['nombre'],
            'estatus' => $datos['estatus'] ?? true,
        ]);
    }
}
