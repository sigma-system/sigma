<?php

namespace App\Services\Academico;

use App\Models\Carrera;
use App\Models\Prelacione;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PrelacionService extends BaseAcademicoService
{
    protected function modelo(): string
    {
        return Prelacione::class;
    }

    protected function relaciones(): array
    {
        return ['carrera', 'materiaPrelada', 'materiaPreladora'];
    }

    protected function ordenarConsulta(Builder $query): Builder
    {
        return $query->orderBy('id_carrera')->orderBy('id');
    }

    public function listarActivas(?int $idCarrera = null): Collection
    {
        return $this->consultarPorEstatus(true, $idCarrera);
    }

    public function listarInhabilitadas(?int $idCarrera = null): Collection
    {
        return $this->consultarPorEstatus(false, $idCarrera);
    }

    public function crear(array $datos): Prelacione
    {
        $prelacion = Prelacione::updateOrCreate(
            [
                'id_carrera' => $datos['id_carrera'],
                'id_materia_prelada' => $datos['id_materia_prelada'],
                'id_materia_preladora' => $datos['id_materia_preladora'],
            ],
            [
                'estatus' => $datos['estatus'] ?? true,
            ]
        );

        return $prelacion->load($this->relaciones());
    }

    public function verPorCarrera(int $idCarrera): array
    {
        $carrera = Carrera::findOrFail($idCarrera);
        $registros = $this->consultarDetallePrelaciones($idCarrera);

        $prelaciones = $registros->map(function ($row): array {
            return [
                'relacion' => "{$row->preladora_codigo} ({$row->preladora_nombre}) -> {$row->prelada_codigo} ({$row->prelada_nombre})",
                'materia_preladora' => [
                    'codigo' => $row->preladora_codigo,
                    'nombre' => $row->preladora_nombre,
                    'semestre' => $row->preladora_semestre,
                ],
                'materia_prelada' => [
                    'codigo' => $row->prelada_codigo,
                    'nombre' => $row->prelada_nombre,
                    'semestre' => $row->prelada_semestre,
                ],
            ];
        })->values();

        return [
            'carrera' => [
                'codigo' => $carrera->codigo,
                'nombre' => $carrera->nombre,
            ],
            'total_prelaciones' => $prelaciones->count(),
            'prelaciones' => $prelaciones,
        ];
    }

    public function verificarRequisitosEstudiante(int $idUsuario, int $idCarrera, int $idMateria): bool
    {
        $preladorasIds = Prelacione::where('id_carrera', $idCarrera)
            ->where('id_materia_prelada', $idMateria)
            ->where('estatus', true)
            ->pluck('id_materia_preladora')
            ->unique()
            ->values();

        if ($preladorasIds->isEmpty()) {
            return true;
        }

        $query = DB::table('inscripcion_materias as im')
            ->join('inscripciones as i', 'im.id_inscripcion', '=', 'i.id')
            ->join('profesor_seccion as ps', 'im.id_profesor_seccion', '=', 'ps.id')
            ->join('periodo_academicos as pa', 'i.id_periodo_academico', '=', 'pa.id')
            ->where('i.id_usuario', $idUsuario)
            ->where('i.id_carrera', $idCarrera)
            ->where('i.estatus', true)
            ->where('im.estatus', true)
            ->whereIn('ps.id_materia', $preladorasIds->all());

        $this->aplicarFiltroAprobacion($query);

        return $query->distinct()->count('ps.id_materia') >= $preladorasIds->count();
    }

    protected function aplicarFiltroAprobacion(QueryBuilder $query): void
    {
        if (Schema::hasColumn('inscripcion_materias', 'aprobada')) {
            $query->where('im.aprobada', true);

            return;
        }

        if (Schema::hasColumn('inscripcion_materias', 'nota')) {
            $query->where('im.nota', '>=', 10);

            return;
        }

        $hoy = Carbon::today()->toDateString();
        $query->where(function ($sub) use ($hoy): void {
            $sub->whereDate('pa.fecha_culminacion', '<', $hoy)
                ->orWhere('pa.estatus', false);
        });
    }

    protected function consultarDetallePrelaciones(int $idCarrera)
    {
        return DB::table('prelaciones as pr')
            ->join('materias as m_preladora', 'pr.id_materia_preladora', '=', 'm_preladora.id')
            ->join('materias as m_prelada', 'pr.id_materia_prelada', '=', 'm_prelada.id')
            ->leftJoin('pensums as p_preladora', function ($join) use ($idCarrera): void {
                $join->on('p_preladora.id_materia', '=', 'm_preladora.id')
                    ->where('p_preladora.id_carrera', '=', $idCarrera)
                    ->where('p_preladora.estatus', '=', true);
            })
            ->leftJoin('semestres as s_preladora', 'p_preladora.id_semestre', '=', 's_preladora.id')
            ->leftJoin('pensums as p_prelada', function ($join) use ($idCarrera): void {
                $join->on('p_prelada.id_materia', '=', 'm_prelada.id')
                    ->where('p_prelada.id_carrera', '=', $idCarrera)
                    ->where('p_prelada.estatus', '=', true);
            })
            ->leftJoin('semestres as s_prelada', 'p_prelada.id_semestre', '=', 's_prelada.id')
            ->where('pr.id_carrera', $idCarrera)
            ->where('pr.estatus', true)
            ->orderBy('s_prelada.id')
            ->orderBy('m_prelada.codigo')
            ->orderBy('m_preladora.codigo')
            ->select(
                'm_preladora.codigo as preladora_codigo',
                'm_preladora.nombre as preladora_nombre',
                's_preladora.nombre as preladora_semestre',
                'm_prelada.codigo as prelada_codigo',
                'm_prelada.nombre as prelada_nombre',
                's_prelada.nombre as prelada_semestre'
            )
            ->get();
    }
}
