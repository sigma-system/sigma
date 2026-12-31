<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE OR REPLACE VIEW vw_reporte_asistencia AS
        SELECT
            ps.id_periodo_academico,
            ps.id                   AS id_profesor_seccion,
            ps.id_usuario           AS id_profesor,
            m.id                    AS id_materia,
            m.nombre                AS materia,
            c.id                    AS id_clase,
            c.fecha,
            a.id_usuario            AS id_estudiante,
            LOWER(TRIM(ea.nombre))  AS estado_asistencia
        FROM profesor_seccion ps
        JOIN materias m
            ON m.id = ps.id_materia
        LEFT JOIN clases c
            ON c.id_profesor_seccion = ps.id
            AND c.estatus = true
            AND c.estado_clase = 'impartida'
        LEFT JOIN asistencias a
            ON a.id_clase = c.id
            AND a.estatus = true
        LEFT JOIN estado_asistencia ea
            ON ea.id = a.id_estado_asistencia
        WHERE ps.estatus = true");
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_reporte_asistencia');
    }
};
