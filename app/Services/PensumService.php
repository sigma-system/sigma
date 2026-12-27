<?php

namespace App\Services;

use App\Models\Carrera;
use App\Models\Pensum;
use App\Models\Prelacione;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;

class PensumService extends BaseAcademicoService
{
    protected function modelo(): string
    {
        return Pensum::class;
    }

    protected function relaciones(): array
    {
        return ['carrera', 'semestre', 'materia.tipo_materium'];
    }

    protected function ordenarConsulta(Builder $query): Builder
    {
        return $query->orderBy('id_carrera')->orderBy('id_semestre');
    }

    public function listarActivos(?int $idCarrera = null): Collection
    {
        return $this->consultarPorEstatus(true, $idCarrera);
    }

    public function listarInhabilitados(?int $idCarrera = null): Collection
    {
        return $this->consultarPorEstatus(false, $idCarrera);
    }

    public function crear(array $datos): Pensum
    {
        $pensum = Pensum::updateOrCreate(
            [
                'id_carrera' => $datos['id_carrera'],
                'id_materia' => $datos['id_materia'],
            ],
            [
                'id_semestre' => $datos['id_semestre'],
                'estatus' => $datos['estatus'] ?? true,
            ]
        );

        return $pensum->load($this->relaciones());
    }

    public function desasignar(int $idPensum): int
    {
        $pensum = Pensum::findOrFail($idPensum);
        $idCarrera = $pensum->id_carrera;
        $pensum->delete();

        return $idCarrera;
    }

    public function verPorCarrera(int $idCarrera): array
    {
        $carrera = Carrera::findOrFail($idCarrera);
        $registros = $this->obtenerRegistrosPorCarrera($idCarrera);
        $prelaciones = $this->obtenerPrelacionesAgrupadas($idCarrera);

        return [
            'carrera' => [
                'codigo' => $carrera->codigo,
                'nombre' => $carrera->nombre,
                'estatus' => (bool) $carrera->estatus,
            ],
            'total_unidades_credito' => (int) $registros->sum('unidades_creditos'),
            'total_materias' => $registros->count(),
            'semestres' => $this->agruparPorSemestre($registros, $prelaciones),
        ];
    }

    public function verPorCarreraLegacy(int $idCarrera): array
    {
        $resultado = $this->verPorCarrera($idCarrera);

        $pensumLegacy = collect($resultado['semestres'])->map(function (array $semestre): array {
            return [
                'semestre' => $semestre['semestre'],
                'total_uc' => $semestre['total_unidades_credito'],
                'materias' => collect($semestre['materias'])->map(function (array $materia): array {
                    return [
                        'codigo' => $materia['codigo'],
                        'nombre' => $materia['nombre'],
                        'uc' => $materia['unidades_creditos'],
                        'tipo' => $materia['tipo'],
                        'prelaciones' => collect($materia['prelaciones'])
                            ->map(fn (array $req): string => "{$req['codigo']} ({$req['nombre']})")
                            ->values(),
                    ];
                })->values(),
            ];
        })->values();

        return [
            'status' => 'ok',
            'carrera' => $resultado['carrera'],
            'pensum' => $pensumLegacy,
        ];
    }

    public function asignarLoteMaterias(array $datos): Collection
    {
        return DB::transaction(function () use ($datos): Collection {
            $creados = new Collection;
            $estatus = $datos['estatus'] ?? true;

            foreach ($datos['materias'] as $idMateria) {
                $pensum = Pensum::updateOrCreate(
                    [
                        'id_carrera' => $datos['id_carrera'],
                        'id_materia' => $idMateria,
                    ],
                    [
                        'id_semestre' => $datos['id_semestre'],
                        'estatus' => $estatus,
                    ]
                );

                $creados->push($pensum->load($this->relaciones()));
            }

            return $creados;
        });
    }

    public function clonarPensum(array $datos): array
    {
        $idOrigen = (int) $datos['id_carrera_origen'];
        $idDestino = (int) $datos['id_carrera_destino'];
        $reemplazar = (bool) ($datos['reemplazar'] ?? false);
        $clonarPrelaciones = (bool) ($datos['clonar_prelaciones'] ?? true);

        return DB::transaction(function () use ($idOrigen, $idDestino, $reemplazar, $clonarPrelaciones): array {
            if ($reemplazar) {
                Pensum::where('id_carrera', $idDestino)->update(['estatus' => false]);
                Prelacione::where('id_carrera', $idDestino)->update(['estatus' => false]);
            }

            [$copiadas, $omitidas] = $this->copiarMateriasEntreCarreras($idOrigen, $idDestino, $reemplazar);
            $prelacionesCopiadas = $clonarPrelaciones
                ? $this->copiarPrelacionesCompatibles($idOrigen, $idDestino, $reemplazar)
                : 0;

            return [
                'carrera_origen' => Carrera::where('id', $idOrigen)->value('codigo'),
                'carrera_destino' => Carrera::where('id', $idDestino)->value('codigo'),
                'materias_copiadas' => $copiadas,
                'materias_omitidas' => $omitidas,
                'prelaciones_copiadas' => $prelacionesCopiadas,
            ];
        });
    }

    protected function obtenerRegistrosPorCarrera(int $idCarrera): BaseCollection
    {
        return DB::table('pensums as p')
            ->join('semestres as s', 'p.id_semestre', '=', 's.id')
            ->join('materias as m', 'p.id_materia', '=', 'm.id')
            ->join('tipo_materia as tm', 'm.id_tipo_materia', '=', 'tm.id')
            ->where('p.id_carrera', $idCarrera)
            ->where('p.estatus', true)
            ->orderBy('s.id')
            ->orderBy('m.codigo')
            ->select(
                's.id as orden_semestre',
                's.nombre as semestre',
                'm.id as id_materia_interna',
                'm.codigo',
                'm.nombre as materia',
                'm.unidades_creditos as unidades_creditos',
                'tm.nombre as tipo'
            )
            ->get();
    }

    protected function obtenerPrelacionesAgrupadas(int $idCarrera): BaseCollection
    {
        return DB::table('prelaciones as pr')
            ->join('materias as m_req', 'pr.id_materia_preladora', '=', 'm_req.id')
            ->where('pr.id_carrera', $idCarrera)
            ->where('pr.estatus', true)
            ->select('pr.id_materia_prelada', 'm_req.codigo', 'm_req.nombre')
            ->get()
            ->groupBy('id_materia_prelada');
    }

    protected function agruparPorSemestre(BaseCollection $registros, BaseCollection $prelaciones): BaseCollection
    {
        return $registros->groupBy('orden_semestre')->map(function (BaseCollection $materias) use ($prelaciones): array {
            $primero = $materias->first();

            return [
                'semestre' => $primero->semestre,
                'total_unidades_credito' => (int) $materias->sum('unidades_creditos'),
                'cantidad_materias' => $materias->count(),
                'materias' => $materias->map(fn ($m): array => $this->formatearMateria($m, $prelaciones))->values(),
            ];
        })->values();
    }

    protected function formatearMateria(object $materia, BaseCollection $prelaciones): array
    {
        $reqs = $prelaciones->get($materia->id_materia_interna, collect())->map(function ($req): array {
            return [
                'codigo' => $req->codigo,
                'nombre' => $req->nombre,
            ];
        })->values();

        return [
            'codigo' => $materia->codigo,
            'nombre' => $materia->materia,
            'unidades_creditos' => (int) $materia->unidades_creditos,
            'tipo' => $materia->tipo,
            'prelaciones' => $reqs,
        ];
    }

    protected function copiarMateriasEntreCarreras(int $idOrigen, int $idDestino, bool $reemplazar): array
    {
        $origenItems = Pensum::where('id_carrera', $idOrigen)
            ->where('estatus', true)
            ->get();

        $copiadas = 0;
        $omitidas = 0;

        foreach ($origenItems as $item) {
            $existente = Pensum::where('id_carrera', $idDestino)
                ->where('id_materia', $item->id_materia)
                ->first();

            if ($existente && $existente->estatus && ! $reemplazar) {
                $omitidas++;

                continue;
            }

            Pensum::updateOrCreate(
                [
                    'id_carrera' => $idDestino,
                    'id_materia' => $item->id_materia,
                ],
                [
                    'id_semestre' => $item->id_semestre,
                    'estatus' => true,
                ]
            );

            $copiadas++;
        }

        return [$copiadas, $omitidas];
    }

    protected function copiarPrelacionesCompatibles(int $idOrigen, int $idDestino, bool $reemplazar): int
    {
        $materiasDestino = Pensum::where('id_carrera', $idDestino)
            ->where('estatus', true)
            ->pluck('id_materia')
            ->all();

        $prelacionesOrigen = Prelacione::where('id_carrera', $idOrigen)
            ->where('estatus', true)
            ->whereIn('id_materia_prelada', $materiasDestino)
            ->whereIn('id_materia_preladora', $materiasDestino)
            ->get();

        $copiadas = 0;

        foreach ($prelacionesOrigen as $prelacion) {
            $existente = Prelacione::where('id_carrera', $idDestino)
                ->where('id_materia_prelada', $prelacion->id_materia_prelada)
                ->where('id_materia_preladora', $prelacion->id_materia_preladora)
                ->first();

            if ($existente && $existente->estatus && ! $reemplazar) {
                continue;
            }

            Prelacione::updateOrCreate(
                [
                    'id_carrera' => $idDestino,
                    'id_materia_prelada' => $prelacion->id_materia_prelada,
                    'id_materia_preladora' => $prelacion->id_materia_preladora,
                ],
                [
                    'estatus' => true,
                ]
            );

            $copiadas++;
        }

        return $copiadas;
    }
}
