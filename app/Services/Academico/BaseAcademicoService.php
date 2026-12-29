<?php

namespace App\Services\Academico;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

abstract class BaseAcademicoService
{
    abstract protected function modelo(): string;

    protected function relaciones(): array
    {
        return [];
    }

    protected function columnaOrden(): string
    {
        return 'id';
    }

    protected function ordenarConsulta(Builder $query): Builder
    {
        return $query->orderBy($this->columnaOrden());
    }

    public function obtener(int $id): Model
    {
        $clase = $this->modelo();

        return $clase::with($this->relaciones())->findOrFail($id);
    }

    public function actualizar(int $id, array $datos): Model
    {
        $clase = $this->modelo();
        $registro = $clase::findOrFail($id);
        $registro->update($datos);

        return $registro->fresh($this->relaciones());
    }

    public function desactivar(int $id): Model
    {
        $clase = $this->modelo();
        $registro = $clase::findOrFail($id);
        $registro->estatus = false;
        $registro->save();

        return $registro->load($this->relaciones());
    }

    protected function consultarPorEstatus(bool $estatus, ?int $idCarrera = null): Collection
    {
        $clase = $this->modelo();

        $query = $clase::with($this->relaciones())
            ->where('estatus', $estatus)
            ->when($idCarrera !== null, fn (Builder $q) => $q->where('id_carrera', $idCarrera));

        return $this->ordenarConsulta($query)->get();
    }
}
