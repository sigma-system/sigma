<?php

namespace App\Services\Academico;

use App\Models\Materia;
use App\Models\TipoMaterium;
use Illuminate\Database\Eloquent\Collection;

class MateriaService extends BaseAcademicoService
{
    protected function modelo(): string
    {
        return Materia::class;
    }

    protected function relaciones(): array
    {
        return ['tipo_materium'];
    }

    protected function columnaOrden(): string
    {
        return 'codigo';
    }

    public function listarActivas(): Collection
    {
        return $this->consultarPorEstatus(true);
    }

    public function listarInhabilitadas(): Collection
    {
        return $this->consultarPorEstatus(false);
    }

    public function crear(array $datos): Materia
    {
        $materia = Materia::create([
            'codigo' => $datos['codigo'],
            'nombre' => $datos['nombre'],
            'unidades_creditos' => $datos['unidades_creditos'],
            'id_tipo_materia' => $datos['id_tipo_materia'],
            'estatus' => $datos['estatus'] ?? true,
        ]);

        return $materia->load($this->relaciones());
    }

    public function tiposMateria(): Collection
    {
        return TipoMaterium::where('estatus', true)
            ->orderBy('id')
            ->get();
    }

    public function buscarPorCodigo(string $codigo): ?Materia
    {
        $codigoNormalizado = strtoupper(trim($codigo));

        return Materia::with($this->relaciones())
            ->whereRaw('UPPER(codigo) = ?', [$codigoNormalizado])
            ->first();
    }
}
