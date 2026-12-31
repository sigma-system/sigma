<?php

namespace App\Services\Horarios;

use App\Models\Horario;
use App\Models\PeriodoAcademico;
use App\Models\ProfesorSeccion;
use App\Services\Seguridad\PeriodoService;
use App\Services\Seguridad\UsuarioService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HorarioService
{
    public function __construct(
        protected PeriodoService $periodoService,
        protected UsuarioService $usuarioservice
    ) {}

    public function normalizarDia(string $dia): string
    {
        return match (mb_strtolower(trim($dia))) {
            'lunes' => 'Lunes',
            'martes' => 'Martes',
            'miercoles', 'miércoles' => 'Miercoles',
            'jueves' => 'Jueves',
            'viernes' => 'Viernes',
            'sabado', 'sábado' => 'Sabado',
            default => trim($dia),
        };
    }

    public function buscarHorarioEstudiante(int $idEstudiante, int $idPeriodo): array
    {
        $periodoActivo = PeriodoAcademico::query()->activos()->where('id', $idPeriodo)->exists();
        if (! $periodoActivo) {
            return [];
        }

        return DB::table('vw_horario_estudiantes')
            ->where('id_usuario_estudiante', $idEstudiante)
            ->where('id_periodo_academico', $idPeriodo)
            ->get()
            ->toArray();
    }

    public function buscarHorarioProfesor(int $idProfesor, int $idPeriodo): array
    {
        $periodoActivo = PeriodoAcademico::query()->activos()->where('id', $idPeriodo)->exists();
        if (! $periodoActivo) {
            return [];
        }

        return DB::table('vw_horario_profesores')
            ->where('id_profesor', $idProfesor)
            ->where('id_periodo_academico', $idPeriodo)
            ->get()
            ->toArray();
    }

    public function listarFiltrado(array $filtros = []): array
    {
        $query = DB::table('horarios as h')
            ->join('profesor_seccion as ps', 'ps.id', '=', 'h.id_profesor_seccion')
            ->join('bloque_horario as bh', 'bh.id', '=', 'h.id_bloque_horario')
            ->join('materias as m', 'm.id', '=', 'ps.id_materia')
            ->join('secciones as s', 's.id', '=', 'ps.id_seccion')
            ->join('carreras as c', 'c.id', '=', 'ps.id_carrera')
            ->join('usuarios as up', 'up.id', '=', 'ps.id_usuario')
            ->where('h.estatus', true)
            ->where('ps.estatus', true)
            ->where('bh.estatus', true);

        if (! empty($filtros['id_periodo_academico'])) {
            $query->where('ps.id_periodo_academico', (int) $filtros['id_periodo_academico']);
        }
        if (! empty($filtros['id_carrera'])) {
            $query->where('ps.id_carrera', (int) $filtros['id_carrera']);
        }
        if (! empty($filtros['id_seccion'])) {
            $query->where('ps.id_seccion', (int) $filtros['id_seccion']);
        }
        if (! empty($filtros['id_profesor'])) {
            $query->where('ps.id_usuario', (int) $filtros['id_profesor']);
        }
        if (! empty($filtros['id_semestre'])) {
            $idSemestre = (int) $filtros['id_semestre'];
            $query->whereExists(function ($sub) use ($idSemestre) {
                $sub->select(DB::raw(1))
                    ->from('pensums')
                    ->whereColumn('pensums.id_carrera', 'ps.id_carrera')
                    ->whereColumn('pensums.id_materia', 'ps.id_materia')
                    ->where('pensums.id_semestre', $idSemestre)
                    ->where('pensums.estatus', true);
            });
        }

        return $query
            ->orderByRaw("CASE h.dia_semana WHEN 'Lunes' THEN 1 WHEN 'Martes' THEN 2 WHEN 'Miercoles' THEN 3 WHEN 'Jueves' THEN 4 WHEN 'Viernes' THEN 5 WHEN 'Sabado' THEN 6 ELSE 7 END ASC")
            ->orderBy('bh.hora_inicio', 'asc')
            ->get([
                'h.id as id_horario',
                'h.dia_semana',
                'h.id_bloque_horario',
                'bh.nombre as bloque_nombre',
                'bh.hora_inicio',
                'bh.hora_fin',
                'ps.id as id_profesor_seccion',
                'ps.id_periodo_academico',
                'ps.id_carrera',
                'c.nombre as carrera',
                'ps.id_materia',
                'm.codigo as codigo_materia',
                'm.nombre as materia',
                'm.unidades_creditos',
                'ps.id_seccion',
                's.nombre as seccion',
                'ps.id_usuario as id_profesor',
                DB::raw("CONCAT(up.nombres, ' ', up.apellidos) as profesor"),
            ])
            ->toArray();
    }

    public function verificarChoquesEstudiante(int $idEstudiante, int $idPeriodo, int $idProfesorSeccion): array
    {
        $bloquesNuevos = DB::table('horarios')
            ->where('id_profesor_seccion', $idProfesorSeccion)
            ->where('estatus', true)
            ->get(['dia_semana', 'id_bloque_horario']);

        $choques = [];

        foreach ($bloquesNuevos as $bloque) {
            $materiaEnConflicto = DB::table('vw_horario_estudiantes')
                ->where('id_usuario_estudiante', $idEstudiante)
                ->where('id_periodo_academico', $idPeriodo)
                ->where('dia_semana', $bloque->dia_semana)
                ->where('id_bloque_horario', $bloque->id_bloque_horario)
                ->first([
                    'materia',
                    'codigo_materia',
                    'seccion',
                    'dia_semana',
                    'hora_inicio',
                    'hora_fin',
                ]);

            if ($materiaEnConflicto) {
                $choques[] = $materiaEnConflicto;
            }
        }

        return $choques;
    }

    public function obtenerChoqueProfesor(
        int $idProfesor,
        int $idPeriodo,
        string $diaSemana,
        int $idBloqueHorario,
        ?int $excludeHorarioId = null
    ): ?object {
        $diaNorm = $this->normalizarDia($diaSemana);

        return DB::table('horarios as h')
            ->join('profesor_seccion as ps', 'ps.id', '=', 'h.id_profesor_seccion')
            ->join('materias as m', 'm.id', '=', 'ps.id_materia')
            ->join('secciones as s', 's.id', '=', 'ps.id_seccion')
            ->join('bloque_horario as bh', 'bh.id', '=', 'h.id_bloque_horario')
            ->where('ps.id_usuario', $idProfesor)
            ->where('ps.id_periodo_academico', $idPeriodo)
            ->where('h.dia_semana', $diaNorm)
            ->where('h.id_bloque_horario', $idBloqueHorario)
            ->where('h.estatus', true)
            ->where('ps.estatus', true)
            ->when($excludeHorarioId !== null, fn ($q) => $q->where('h.id', '!=', $excludeHorarioId))
            ->first([
                'm.nombre as materia',
                'm.codigo as codigo_materia',
                's.nombre as seccion',
                'h.dia_semana',
                'bh.hora_inicio',
                'bh.hora_fin',
            ]);
    }

    public function obtenerChoqueSeccion(
        int $idCarrera,
        int $idSeccion,
        int $idPeriodo,
        string $diaSemana,
        int $idBloqueHorario,
        ?int $excludeHorarioId = null
    ): ?object {
        $diaNorm = $this->normalizarDia($diaSemana);

        return DB::table('horarios as h')
            ->join('profesor_seccion as ps', 'ps.id', '=', 'h.id_profesor_seccion')
            ->join('materias as m', 'm.id', '=', 'ps.id_materia')
            ->join('secciones as s', 's.id', '=', 'ps.id_seccion')
            ->join('bloque_horario as bh', 'bh.id', '=', 'h.id_bloque_horario')
            ->where('ps.id_carrera', $idCarrera)
            ->where('ps.id_seccion', $idSeccion)
            ->where('ps.id_periodo_academico', $idPeriodo)
            ->where('h.dia_semana', $diaNorm)
            ->where('h.id_bloque_horario', $idBloqueHorario)
            ->where('h.estatus', true)
            ->where('ps.estatus', true)
            ->when($excludeHorarioId !== null, fn ($q) => $q->where('h.id', '!=', $excludeHorarioId))
            ->first([
                'm.nombre as materia',
                'm.codigo as codigo_materia',
                's.nombre as seccion',
                'h.dia_semana',
                'bh.hora_inicio',
                'bh.hora_fin',
            ]);
    }

    public function asignarBloques(int $idProfesorSeccion, array $bloques): void
    {
        $oferta = ProfesorSeccion::query()->activos()->find($idProfesorSeccion);
        if (! $oferta) {
            throw ValidationException::withMessages([
                'id_profesor_seccion' => 'La asignación profesor-sección no existe o está inactiva.',
            ]);
        }

        $bloquesValidados = [];

        foreach ($bloques as $bloque) {
            $diaSemana = $this->normalizarDia($bloque['dia_semana']);
            $idBloqueHorario = (int) $bloque['id_bloque_horario'];
            $llaveUnica = "{$diaSemana}-{$idBloqueHorario}";

            if (isset($bloquesValidados[$llaveUnica])) {
                throw ValidationException::withMessages([
                    'bloques' => "El bloque del día {$diaSemana} está duplicado en la solicitud.",
                ]);
            }

            $this->validarSinChoques($oferta, $diaSemana, $idBloqueHorario);

            $bloquesValidados[$llaveUnica] = [
                'dia_semana' => $diaSemana,
                'id_bloque_horario' => $idBloqueHorario,
            ];
        }

        DB::transaction(function () use ($idProfesorSeccion, $bloquesValidados) {
            foreach ($bloquesValidados as $bloque) {
                Horario::updateOrCreate(
                    [
                        'id_profesor_seccion' => $idProfesorSeccion,
                        'dia_semana' => $bloque['dia_semana'],
                        'id_bloque_horario' => $bloque['id_bloque_horario'],
                    ],
                    ['estatus' => true]
                );
            }
        });
    }

    public function actualizarBloque(int $idHorario, array $datos): Horario
    {
        $horario = Horario::query()->where('estatus', true)->findOrFail($idHorario);
        $idOferta = (int) ($datos['id_profesor_seccion'] ?? $horario->id_profesor_seccion);
        $oferta = ProfesorSeccion::query()->activos()->find($idOferta);

        if (! $oferta) {
            throw ValidationException::withMessages([
                'id_profesor_seccion' => 'La asignación profesor-sección no existe o está inactiva.',
            ]);
        }

        $diaSemana = $this->normalizarDia($datos['dia_semana']);
        $idBloqueHorario = (int) $datos['id_bloque_horario'];

        $this->validarSinChoques($oferta, $diaSemana, $idBloqueHorario, $horario->id);

        $horario->update([
            'id_profesor_seccion' => $oferta->id,
            'dia_semana' => $diaSemana,
            'id_bloque_horario' => $idBloqueHorario,
        ]);

        return $horario->refresh();
    }

    public function eliminarBloque(int $idHorario): bool
    {
        $filasAfectadas = DB::table('horarios')
            ->where('id', $idHorario)
            ->where('estatus', true)
            ->update([
                'estatus' => false,
                'updated_at' => now(),
            ]);

        return $filasAfectadas > 0;
    }

    public function obtenerHorarioSeccion(int $idProfesorSeccion): array
    {
        return DB::table('vw_horario_profesores')
            ->where('id_profesor_seccion', $idProfesorSeccion)
            ->get()
            ->toArray();
    }

    public function obtenerBloquesDisponiblesDiurno(): array
    {
        return DB::table('bloque_horario')
            ->where('estatus', true)
            ->orderBy('hora_inicio', 'asc')
            ->get(['id', 'nombre', 'hora_inicio', 'hora_fin', 'turno'])
            ->toArray();
    }

    private function validarSinChoques(
        ProfesorSeccion $oferta,
        string $diaSemana,
        int $idBloqueHorario,
        ?int $excludeHorarioId = null
    ): void {
        $choqueProf = $this->obtenerChoqueProfesor(
            $oferta->id_usuario,
            $oferta->id_periodo_academico,
            $diaSemana,
            $idBloqueHorario,
            $excludeHorarioId
        );

        if ($choqueProf) {
            throw ValidationException::withMessages([
                'bloques' => "Choque de profesor: ya dicta {$choqueProf->materia} (Sección {$choqueProf->seccion}) los {$choqueProf->dia_semana} de {$choqueProf->hora_inicio} a {$choqueProf->hora_fin}.",
            ]);
        }

        $choqueSec = $this->obtenerChoqueSeccion(
            $oferta->id_carrera,
            $oferta->id_seccion,
            $oferta->id_periodo_academico,
            $diaSemana,
            $idBloqueHorario,
            $excludeHorarioId
        );

        if ($choqueSec) {
            throw ValidationException::withMessages([
                'bloques' => "Choque de sección: la sección {$choqueSec->seccion} ya tiene {$choqueSec->materia} los {$choqueSec->dia_semana} de {$choqueSec->hora_inicio} a {$choqueSec->hora_fin}.",
            ]);
        }
    }
}
