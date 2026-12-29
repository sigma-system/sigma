<?php

namespace App\Services\Academico;

use App\Models\Semestre;
use Illuminate\Database\Eloquent\Collection;

class SemestreService extends BaseAcademicoService
{
    protected function modelo(): string
    {
        return Semestre::class;
    }

    public function listarActivos(): Collection
    {
        return $this->consultarPorEstatus(true);
    }

    public function listarInhabilitados(): Collection
    {
        return $this->consultarPorEstatus(false);
    }

    public function crear(array $datos): Semestre
    {
        return Semestre::create([
            'nombre' => $datos['nombre'],
            'estatus' => $datos['estatus'] ?? true,
        ]);
    }
}
