<?php

namespace App\Services\Academico;

use App\Models\Asistencia;
use App\Models\Clase;
use App\Models\EstadoAsistencium;
use App\Models\Materia;
use App\Models\PeriodoAcademico;
use App\Models\Seccione;
use App\Services\Academico\Concerns\ResolvesAcademicoContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AsistenciaService
{
    use ResolvesAcademicoContext;

    private const LIMITE_INASISTENCIAS = 25;

    private const ESTADOS_BASE = ['presente', 'ausente', 'justificado'];

    public function filtros(?int $userId = null, array $params = []): array
    {
        $periodos = PeriodoAcademico::query()
            ->activos()
            ->orderByDesc('id')
            ->get(['id', 'nombre', 'fecha_inicio', 'fecha_culminacion']);

        if ($periodos->isEmpty()) {
            return [
                'periodoActivo' => null,
                'periodos' => [],
                'carreras' => [],
                'materias' => [],
                'secciones' => [],
            ];
        }

        $periodo = $this->resolverPeriodo($params['periodo'] ?? null) ?? $periodos->first();
        $roles = $this->rolesUsuario($userId);
        $filtrarPorProfesor = ! $this->esGestor($roles) && in_array('profesor', $roles, true) && $userId;

        $baseOferta = fn () => DB::table('profesor_seccion')
            ->where('profesor_seccion.id_periodo_academico', $periodo->id)
            ->where('profesor_seccion.estatus', true)
            ->when($filtrarPorProfesor, fn ($q) => $q->where('profesor_seccion.id_usuario', $userId));

        $carreras = $baseOferta()
            ->join('carreras', 'profesor_seccion.id_carrera', '=', 'carreras.id')
            ->where('carreras.estatus', true)
            ->distinct()
            ->orderBy('carreras.nombre')
            ->get(['carreras.id', 'carreras.nombre']);

        $carreraId = isset($params['carrera_id']) && is_numeric($params['carrera_id'])
            ? (int) $params['carrera_id']
            : null;

        $materias = collect();
        if ($carreraId !== null) {
            $materias = $baseOferta()
                ->join('materias', 'profesor_seccion.id_materia', '=', 'materias.id')
                ->where('profesor_seccion.id_carrera', $carreraId)
                ->where('materias.estatus', true)
                ->distinct()
                ->orderBy('materias.nombre')
                ->get(['materias.id', 'materias.codigo', 'materias.nombre']);
        }

        $materia = $this->resolverMateria($params['materia_id'] ?? null);
        $secciones = collect();
        if ($carreraId !== null && $materia !== null) {
            $secciones = $baseOferta()
                ->join('secciones', 'profesor_seccion.id_seccion', '=', 'secciones.id')
                ->where('profesor_seccion.id_carrera', $carreraId)
                ->where('profesor_seccion.id_materia', $materia->id)
                ->where('secciones.estatus', true)
                ->distinct()
                ->orderBy('secciones.nombre')
                ->get(['secciones.id', 'secciones.nombre']);
        }

        return [
            'periodoActivo' => $periodos->first()->nombre,
            'periodos' => $periodos,
            'carreras' => $carreras,
            'materias' => $materias,
            'secciones' => $secciones,
        ];
    }

    public function obtenerAsistencia(?int $userId, array $params): array
    {
        $periodo = $this->resolverPeriodo($params['periodo'] ?? null);
        $carreraId = isset($params['carrera_id']) && is_numeric($params['carrera_id']) ? (int) $params['carrera_id'] : null;
        $materia = $this->resolverMateria($params['materia_id'] ?? null);
        $seccion = $this->resolverSeccion($params['seccion'] ?? null);
        $fecha = trim((string) ($params['fecha'] ?? ''));

        if (! $periodo || ! $materia || ! $seccion || $fecha === '') {
            return ['estudiantes' => [], 'record' => null];
        }

        $ps = $this->buscarProfesorSeccion($userId, $periodo->id, $materia->id, $seccion->id, $carreraId);
        if (! $ps) {
            return [
                'estudiantes' => [],
                'record' => null,
                'message' => 'No existe una asignación docente activa para esa combinación de periodo, materia y sección.',
            ];
        }

        $estudiantes = $this->obtenerNominaSeccion($ps->id)
            ->map(fn ($u) => [
                'id' => (int) $u->id_usuario,
                'nombre' => trim("{$u->nombres} {$u->apellidos}"),
                'cedula' => $u->cedula,
            ])
            ->values();

        $clase = Clase::query()
            ->where('id_profesor_seccion', $ps->id)
            ->whereDate('fecha', $fecha)
            ->first();

        $estados = [];
        $observacion = '';

        if ($clase) {
            $observacion = (string) ($clase->tema_visto ?? '');
            $registros = DB::table('asistencias')
                ->join('estado_asistencia', 'asistencias.id_estado_asistencia', '=', 'estado_asistencia.id')
                ->where('asistencias.id_clase', $clase->id)
                ->where('asistencias.estatus', true)
                ->select('asistencias.id_usuario', 'asistencias.observacion', 'estado_asistencia.nombre as estado')
                ->get();

            foreach ($registros as $reg) {
                $estados[(int) $reg->id_usuario] = mb_strtolower(trim($reg->estado));
                if ($observacion === '' && ! empty($reg->observacion)) {
                    $observacion = (string) $reg->observacion;
                }
            }
        }

        return [
            'estudiantes' => $estudiantes,
            'record' => [
                'id_clase' => $clase?->id,
                'estados' => (object) $estados,
                'observacion' => $observacion,
            ],
        ];
    }

    public function guardarAsistencia(?int $userId, array $validated): array
    {
        $periodo = $this->resolverPeriodo($validated['periodo']);
        $carreraId = isset($validated['carrera_id']) && is_numeric($validated['carrera_id']) ? (int) $validated['carrera_id'] : null;
        $materia = $this->resolverMateria($validated['materia_id']);
        $seccion = $this->resolverSeccion($validated['seccion']);

        if (! $periodo || ! $materia || ! $seccion) {
            throw ValidationException::withMessages([
                'periodo' => 'Periodo, materia o sección no válidos.',
            ]);
        }

        $ps = $this->buscarProfesorSeccion($userId, $periodo->id, $materia->id, $seccion->id, $carreraId);
        if (! $ps) {
            throw ValidationException::withMessages([
                'seccion' => 'No existe una asignación docente activa para esa materia y sección en el periodo seleccionado.',
            ]);
        }

        $estadosMap = $this->asegurarEstadosAsistencia();
        $observacion = trim((string) ($validated['observacion'] ?? ''));

        return DB::transaction(function () use ($ps, $validated, $estadosMap, $observacion) {
            $clase = Clase::firstOrCreate(
                ['id_profesor_seccion' => $ps->id, 'fecha' => $validated['fecha']],
                [
                    'tema_visto' => $observacion !== '' ? $observacion : null,
                    'estado_clase' => 'impartida',
                    'estatus' => true,
                ]
            );

            if (! $clase->wasRecentlyCreated && $observacion !== '') {
                $clase->update(['tema_visto' => $observacion]);
            }

            $guardados = 0;
            foreach ($validated['estados'] as $usuarioId => $estadoNombre) {
                $clave = mb_strtolower(trim((string) $estadoNombre));
                if (! isset($estadosMap[$clave])) {
                    continue;
                }

                Asistencia::updateOrCreate(
                    ['id_clase' => $clase->id, 'id_usuario' => (int) $usuarioId],
                    [
                        'id_estado_asistencia' => $estadosMap[$clave],
                        'observacion' => $observacion !== '' ? $observacion : null,
                        'estatus' => true,
                    ]
                );
                $guardados++;
            }

            return [
                'id_clase' => $clase->id,
                'total_guardados' => $guardados,
            ];
        });
    }

    public function reporte(?int $userId, mixed $periodoParam, mixed $carreraParam = null): array
    {
        $periodo = ($periodoParam !== null && $periodoParam !== '')
            ? $this->resolverPeriodo($periodoParam)
            : PeriodoAcademico::query()->activos()->orderByDesc('id')->first();

        if (! $periodo) {
            return [
                'rows' => [],
                'limiteInasistencias' => self::LIMITE_INASISTENCIAS,
                'excede' => [],
            ];
        }

        $carreraId = ($carreraParam !== null && $carreraParam !== '' && is_numeric($carreraParam))
            ? (int) $carreraParam
            : null;

        $roles = $this->rolesUsuario($userId);
        $esGestor = $this->esGestor($roles);
        $esProfesor = in_array('profesor', $roles, true);
        $esEstudiante = in_array('estudiante', $roles, true);

        $query = DB::table('profesor_seccion')
            ->join('materias', 'profesor_seccion.id_materia', '=', 'materias.id')
            ->join('carreras', 'profesor_seccion.id_carrera', '=', 'carreras.id')
            ->leftJoin('clases', function ($join) {
                $join->on('clases.id_profesor_seccion', '=', 'profesor_seccion.id')
                    ->where('clases.estatus', true)
                    ->where('clases.estado_clase', 'impartida');
            })
            ->leftJoin('asistencias', function ($join) use ($userId, $esGestor, $esProfesor, $esEstudiante) {
                $join->on('asistencias.id_clase', '=', 'clases.id')
                    ->where('asistencias.estatus', true);
                if (! $esGestor && ! $esProfesor && $esEstudiante && $userId) {
                    $join->where('asistencias.id_usuario', $userId);
                }
            })
            ->leftJoin('estado_asistencia', 'asistencias.id_estado_asistencia', '=', 'estado_asistencia.id')
            ->where('profesor_seccion.id_periodo_academico', $periodo->id)
            ->where('profesor_seccion.estatus', true);

        if ($carreraId !== null) {
            $query->where('profesor_seccion.id_carrera', $carreraId);
        }

        if (! $esGestor && $esProfesor && $userId) {
            $query->where('profesor_seccion.id_usuario', $userId);
        } elseif (! $esGestor && ! $esProfesor && $esEstudiante && $userId) {
            $query->whereExists(function ($sub) use ($userId) {
                $sub->select(DB::raw(1))
                    ->from('inscripcion_materias')
                    ->join('inscripciones', 'inscripcion_materias.id_inscripcion', '=', 'inscripciones.id')
                    ->whereColumn('inscripcion_materias.id_profesor_seccion', 'profesor_seccion.id')
                    ->where('inscripciones.id_usuario', $userId)
                    ->where('inscripcion_materias.estatus', true)
                    ->where('inscripciones.estatus', true);
            });
        }

        $filas = $query
            ->groupBy('materias.id', 'materias.nombre', 'carreras.id', 'carreras.nombre')
            ->orderBy('carreras.nombre')
            ->orderBy('materias.nombre')
            ->select(
                'materias.nombre as materia',
                'carreras.nombre as carrera',
                DB::raw('COUNT(DISTINCT clases.id) as clases'),
                DB::raw("SUM(CASE WHEN LOWER(estado_asistencia.nombre) IN ('presente', 'justificado') THEN 1 ELSE 0 END) as asistencias"),
                DB::raw("SUM(CASE WHEN LOWER(estado_asistencia.nombre) = 'ausente' THEN 1 ELSE 0 END) as inasistencias")
            )
            ->get();

        $excede = [];
        $rows = $filas->map(function ($fila) use (&$excede) {
            $asistencias = (int) $fila->asistencias;
            $inasistencias = (int) $fila->inasistencias;
            $totalEvaluado = $asistencias + $inasistencias;
            $clases = max((int) $fila->clases, $totalEvaluado);

            $pctAsistencia = $totalEvaluado > 0 ? (int) round(($asistencias / $totalEvaluado) * 100) : 100;
            $pctInasistencia = $totalEvaluado > 0 ? ($inasistencias / $totalEvaluado) * 100 : 0;
            $superaLimite = $pctInasistencia > self::LIMITE_INASISTENCIAS;

            if ($superaLimite) {
                $excede[] = $fila->materia;
            }

            return [
                'materia' => $fila->materia,
                'carrera' => $fila->carrera,
                'clases' => $clases,
                'asistencias' => $asistencias,
                'inasistencias' => $inasistencias,
                'pctAsistencia' => $pctAsistencia,
                'superaLimite' => $superaLimite,
            ];
        })->values();

        return [
            'rows' => $rows,
            'limiteInasistencias' => self::LIMITE_INASISTENCIAS,
            'excede' => $excede,
        ];
    }

    private function asegurarEstadosAsistencia(): array
    {
        $map = [];
        foreach (self::ESTADOS_BASE as $nombre) {
            $estado = EstadoAsistencium::firstOrCreate(['nombre' => $nombre], ['estatus' => true]);
            $map[$nombre] = $estado->id;
        }

        EstadoAsistencium::query()->activos()->get()->each(function (EstadoAsistencium $e) use (&$map) {
            $map[mb_strtolower(trim($e->nombre))] = $e->id;
        });

        return $map;
    }
}
