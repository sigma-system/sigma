<?php

namespace App\Services\Gestion;

use Illuminate\Support\Facades\DB;

class OfertaAcademicaService
{
    /**
     * Obtiene los datos clave de una asignación profesor-sección activa,
     * o retorna null si no existe o está inactiva.
     */
    public function obtenerOfertaActiva(int $idProfesorSeccion): ?object
    {
        return DB::table('profesor_seccion as ps')
            ->join('secciones as s', 'ps.id_seccion', '=', 's.id')
            ->where('ps.id', $idProfesorSeccion)
            ->where('ps.estatus', 1)
            ->select([
                'ps.id',
                'ps.id_profesor',
                'ps.id_seccion',
                'ps.id_periodo',
                's.id_materia',
                'ps.estatus',
            ])
            ->first();
    }

    /**
     * Verifica si la asignación profesor-sección existe y está activa.
     */
    public function verificarOfertaActiva(int $idProfesorSeccion): bool
    {
        return DB::table('profesor_seccion')
            ->where('id', $idProfesorSeccion)
            ->where('estatus', 1)
            ->exists();
    }
}
