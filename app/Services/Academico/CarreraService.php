<?php

namespace App\Services\Academico;

use App\Models\Carrera;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CarreraService extends BaseAcademicoService
{
    protected function modelo(): string
    {
        return Carrera::class;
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

    public function crear(array $datos): Carrera
    {
        return Carrera::create([
            'codigo' => $datos['codigo'],
            'nombre' => $datos['nombre'],
            'estatus' => $datos['estatus'] ?? true,
        ]);
    }

    public function resumenAcademico(int $idCarrera): array
    {
        $carrera = Carrera::findOrFail($idCarrera);

        $estadisticasPensum = DB::table('pensums as p')
            ->join('materias as m', 'p.id_materia', '=', 'm.id')
            ->where('p.id_carrera', $idCarrera)
            ->where('p.estatus', true)
            ->selectRaw('COUNT(DISTINCT p.id_semestre) as total_semestres')
            ->selectRaw('COUNT(p.id) as cantidad_materias')
            ->selectRaw('COALESCE(SUM(m.unidades_creditos), 0) as total_unidades_credito')
            ->first();

        $totalPrelaciones = DB::table('prelaciones')
            ->where('id_carrera', $idCarrera)
            ->where('estatus', true)
            ->count();

        return [
            'carrera' => [
                'codigo' => $carrera->codigo,
                'nombre' => $carrera->nombre,
                'estatus' => (bool) $carrera->estatus,
            ],
            'total_semestres' => (int) ($estadisticasPensum->total_semestres ?? 0),
            'cantidad_materias' => (int) ($estadisticasPensum->cantidad_materias ?? 0),
            'total_unidades_credito' => (int) ($estadisticasPensum->total_unidades_credito ?? 0),
            'total_prelaciones' => (int) $totalPrelaciones,
        ];
    }
}
