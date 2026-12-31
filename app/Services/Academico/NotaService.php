<?php

namespace App\Services\Academico;

use App\Models\Corte;
use App\Models\Nota;
use App\Models\PeriodoAcademico;
use App\Models\ProfesorSeccion;
use App\Services\Academico\Concerns\ResolvesAcademicoContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NotaService
{
    use ResolvesAcademicoContext;

    private const MIN_APROBATORIA = 10.0;

    private const TOTAL_CORTES = 4;

    public function obtenerNotas(?int $userId, array $params): array
    {
        $periodo = $this->resolverPeriodo($params['periodo'] ?? null);
        $carreraId = isset($params['carrera_id']) && is_numeric($params['carrera_id']) ? (int) $params['carrera_id'] : null;
        $materia = $this->resolverMateria($params['materia_id'] ?? null);
        $seccion = $this->resolverSeccion($params['seccion'] ?? null);

        if (! $periodo || ! $materia) {
            return ['estudiantes' => [], 'notas' => (object) [], 'canEdit' => false];
        }

        $ps = $this->buscarProfesorSeccion($userId, $periodo->id, $materia->id, $seccion?->id, $carreraId);
        if (! $ps) {
            return [
                'estudiantes' => [],
                'notas' => (object) [],
                'canEdit' => false,
                'message' => 'No existe una asignación docente activa para esa materia en el periodo seleccionado.',
            ];
        }

        $cortes = $this->asegurarCortes($ps->id);
        $corteNumPorId = $cortes->pluck('numero_corte', 'id');
        $nomina = $this->obtenerNominaSeccion($ps->id);

        $estudiantes = $nomina->map(fn ($row) => [
            'id' => (int) $row->id_usuario,
            'nombre' => trim("{$row->nombres} {$row->apellidos}"),
            'cedula' => $row->cedula,
        ])->values();

        $usuarioPorInscrMat = $nomina->pluck('id_usuario', 'id_inscripcion_materia');
        $idsInscrMat = $nomina->pluck('id_inscripcion_materia')->all();

        $notasPorUsuario = [];
        foreach ($estudiantes as $est) {
            $notasPorUsuario[$est['id']] = [null, null, null, null];
        }

        if (! empty($idsInscrMat)) {
            $registros = Nota::query()
                ->activos()
                ->whereIn('id_inscripcion_materia', $idsInscrMat)
                ->whereIn('id_corte', $cortes->pluck('id')->all())
                ->get();

            foreach ($registros as $nota) {
                $idUser = (int) ($usuarioPorInscrMat[$nota->id_inscripcion_materia] ?? 0);
                $numCorte = (int) ($corteNumPorId[$nota->id_corte] ?? 0);
                if ($idUser > 0 && $numCorte >= 1 && $numCorte <= self::TOTAL_CORTES) {
                    $notasPorUsuario[$idUser][$numCorte - 1] = round((float) $nota->valor, 2);
                }
            }
        }

        return [
            'estudiantes' => $estudiantes,
            'notas' => (object) $notasPorUsuario,
            'canEdit' => $this->puedeEditar($userId, $ps),
            'id_profesor_seccion' => $ps->id,
        ];
    }

    public function guardarNotas(?int $userId, array $validated): int
    {
        $periodo = $this->resolverPeriodo($validated['periodo']);
        $carreraId = isset($validated['carrera_id']) && is_numeric($validated['carrera_id']) ? (int) $validated['carrera_id'] : null;
        $materia = $this->resolverMateria($validated['materia_id']);
        $seccion = $this->resolverSeccion($validated['seccion'] ?? null);

        if (! $periodo || ! $materia) {
            throw ValidationException::withMessages(['periodo' => 'Periodo o materia no válidos.']);
        }

        $ps = $this->buscarProfesorSeccion($userId, $periodo->id, $materia->id, $seccion?->id, $carreraId);
        if (! $ps) {
            throw ValidationException::withMessages([
                'materia_id' => 'No existe una asignación docente activa para esa materia en el periodo seleccionado.',
            ]);
        }

        if (! $this->puedeEditar($userId, $ps)) {
            abort(403, 'No tienes permisos para modificar calificaciones en esta sección.');
        }

        return DB::transaction(function () use ($ps, $validated) {
            $cortesPorNum = $this->asegurarCortes($ps->id)->keyBy('numero_corte');
            $inscrMatPorUsuario = $this->obtenerNominaSeccion($ps->id)
                ->pluck('id_inscripcion_materia', 'id_usuario');

            $total = 0;
            foreach ($validated['notas'] as $usuarioId => $valoresCortes) {
                $idInscrMat = $inscrMatPorUsuario[(int) $usuarioId] ?? null;
                if (! $idInscrMat || ! is_array($valoresCortes)) {
                    continue;
                }

                for ($numCorte = 1; $numCorte <= self::TOTAL_CORTES; $numCorte++) {
                    $valorRaw = $valoresCortes[$numCorte - 1] ?? null;
                    if ($valorRaw === null || $valorRaw === '') {
                        continue;
                    }

                    $corte = $cortesPorNum->get($numCorte);
                    if (! $corte) {
                        continue;
                    }

                    Nota::updateOrCreate(
                        ['id_inscripcion_materia' => (int) $idInscrMat, 'id_corte' => $corte->id],
                        ['valor' => round(max(0.0, min(20.0, (float) $valorRaw)), 2), 'estatus' => true]
                    );
                    $total++;
                }
            }

            return $total;
        });
    }

    public function boletin(?int $userId, mixed $periodoParam): array
    {
        if (! $userId) {
            return ['rows' => [], 'promedio' => 0.0];
        }

        $periodo = $this->resolverPeriodo($periodoParam)
            ?? PeriodoAcademico::query()->activos()->orderByDesc('id')->first();

        if (! $periodo) {
            return ['rows' => [], 'promedio' => 0.0];
        }

        $inscripciones = DB::table('inscripcion_materias')
            ->join('inscripciones', 'inscripcion_materias.id_inscripcion', '=', 'inscripciones.id')
            ->join('profesor_seccion', 'inscripcion_materias.id_profesor_seccion', '=', 'profesor_seccion.id')
            ->join('materias', 'profesor_seccion.id_materia', '=', 'materias.id')
            ->join('carreras', 'profesor_seccion.id_carrera', '=', 'carreras.id')
            ->where('inscripciones.id_usuario', $userId)
            ->where('inscripciones.id_periodo_academico', $periodo->id)
            ->where('inscripcion_materias.estatus', true)
            ->where('inscripciones.estatus', true)
            ->orderBy('carreras.nombre')
            ->orderBy('materias.nombre')
            ->select(
                'inscripcion_materias.id as id_inscripcion_materia',
                'profesor_seccion.id as id_profesor_seccion',
                'materias.nombre as materia',
                'carreras.nombre as carrera'
            )
            ->get();

        $idsInscrMat = $inscripciones->pluck('id_inscripcion_materia')->all();
        $idsPs = $inscripciones->pluck('id_profesor_seccion')->unique()->all();

        $cortesPorPs = Corte::query()
            ->activos()
            ->whereIn('id_profesor_seccion', $idsPs)
            ->get()
            ->groupBy('id_profesor_seccion');

        $notasPorInscrMat = empty($idsInscrMat)
            ? collect()
            : Nota::query()->activos()->whereIn('id_inscripcion_materia', $idsInscrMat)->get()->groupBy('id_inscripcion_materia');

        $rows = [];
        $sumaPromedios = 0.0;

        foreach ($inscripciones as $row) {
            $cortesPs = ($cortesPorPs->get($row->id_profesor_seccion) ?? collect())->keyBy('numero_corte');
            $notasMat = ($notasPorInscrMat->get($row->id_inscripcion_materia) ?? collect())->keyBy('id_corte');

            $valores = [null, null, null, null];
            $definitiva = 0.0;

            for ($num = 1; $num <= self::TOTAL_CORTES; $num++) {
                $corte = $cortesPs->get($num);
                $nota = $corte ? $notasMat->get($corte->id) : null;
                $porcentaje = $corte ? (float) $corte->porcentaje : 25.0;

                if ($nota !== null) {
                    $val = round((float) $nota->valor, 2);
                    $valores[$num - 1] = $val;
                    $definitiva += $val * ($porcentaje / 100.0);
                }
            }

            $definitiva = round($definitiva, 2);
            $sumaPromedios += $definitiva;

            $rows[] = [
                'materia' => $row->materia,
                'carrera' => $row->carrera,
                'cortes' => $valores,
                'definitiva' => $definitiva,
                'aprobada' => $definitiva >= self::MIN_APROBATORIA,
            ];
        }

        return [
            'rows' => $rows,
            'promedio' => count($rows) > 0 ? round($sumaPromedios / count($rows), 2) : 0.0,
        ];
    }

    private function asegurarCortes(int $idProfesorSeccion)
    {
        for ($num = 1; $num <= self::TOTAL_CORTES; $num++) {
            Corte::firstOrCreate(
                ['id_profesor_seccion' => $idProfesorSeccion, 'numero_corte' => $num],
                ['nombre' => "Corte {$num}", 'porcentaje' => 25.00, 'estatus' => true]
            );
        }

        return Corte::query()
            ->activos()
            ->where('id_profesor_seccion', $idProfesorSeccion)
            ->orderBy('numero_corte')
            ->get();
    }

    private function puedeEditar(?int $userId, ProfesorSeccion $ps): bool
    {
        if (! $userId) {
            return false;
        }

        $roles = $this->rolesUsuario($userId);

        return $this->esGestor($roles)
            || (in_array('profesor', $roles, true) && (int) $ps->id_usuario === $userId);
    }
}
