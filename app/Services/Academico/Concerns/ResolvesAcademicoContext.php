<?php

namespace App\Services\Academico\Concerns;

use App\Models\Materia;
use App\Models\PeriodoAcademico;
use App\Models\ProfesorSeccion;
use App\Models\Seccione;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait ResolvesAcademicoContext
{
    protected const ROLES_GESTORES = ['administrador', 'coordinador', 'secretaria'];

    protected function resolverPeriodo(mixed $valor): ?PeriodoAcademico
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_numeric($valor)) {
            return PeriodoAcademico::find((int) $valor);
        }

        return PeriodoAcademico::whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower(trim((string) $valor))])->first();
    }

    protected function resolverMateria(mixed $valor): ?Materia
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_numeric($valor)) {
            return Materia::find((int) $valor);
        }

        $txt = mb_strtolower(trim((string) $valor));

        return Materia::whereRaw('LOWER(TRIM(codigo)) = ?', [$txt])
            ->orWhereRaw('LOWER(TRIM(nombre)) = ?', [$txt])
            ->first();
    }

    protected function resolverSeccion(mixed $valor): ?Seccione
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_numeric($valor)) {
            $porId = Seccione::find((int) $valor);
            if ($porId) {
                return $porId;
            }
        }

        return Seccione::whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower(trim((string) $valor))])->first();
    }

    protected function buscarProfesorSeccion(
        ?int $userId,
        int $periodoId,
        int $materiaId,
        ?int $seccionId = null,
        ?int $carreraId = null
    ): ?ProfesorSeccion {
        $base = ProfesorSeccion::query()
            ->activos()
            ->where('id_periodo_academico', $periodoId)
            ->where('id_materia', $materiaId);

        if ($carreraId !== null) {
            $base->where('id_carrera', $carreraId);
        }

        if ($seccionId !== null) {
            $base->where('id_seccion', $seccionId);
        }

        if ($userId) {
            $propia = (clone $base)->where('id_usuario', $userId)->first();
            if ($propia) {
                return $propia;
            }
        }

        return $base->orderBy('id')->first();
    }

    protected function rolesUsuario(?int $userId): array
    {
        if (! $userId) {
            return [];
        }

        return DB::table('usuario_rol')
            ->join('roles', 'usuario_rol.id_rol', '=', 'roles.id')
            ->where('usuario_rol.id_usuarios', $userId)
            ->where('usuario_rol.estatus', true)
            ->where('roles.estatus', true)
            ->pluck('roles.nombre')
            ->map(fn ($r) => mb_strtolower(trim($r)))
            ->all();
    }

    protected function esGestor(array $roles): bool
    {
        return count(array_intersect($roles, self::ROLES_GESTORES)) > 0;
    }

    protected function obtenerNominaSeccion(int $idProfesorSeccion): Collection
    {
        return DB::table('inscripcion_materias')
            ->join('inscripciones', 'inscripcion_materias.id_inscripcion', '=', 'inscripciones.id')
            ->join('usuarios', 'inscripciones.id_usuario', '=', 'usuarios.id')
            ->where('inscripcion_materias.id_profesor_seccion', $idProfesorSeccion)
            ->where('inscripcion_materias.estatus', true)
            ->where('inscripciones.estatus', true)
            ->where('usuarios.estatus', true)
            ->orderBy('usuarios.apellidos')
            ->orderBy('usuarios.nombres')
            ->select(
                'inscripcion_materias.id as id_inscripcion_materia',
                'usuarios.id as id_usuario',
                'usuarios.nombres',
                'usuarios.apellidos',
                'usuarios.cedula'
            )
            ->get();
    }
}
