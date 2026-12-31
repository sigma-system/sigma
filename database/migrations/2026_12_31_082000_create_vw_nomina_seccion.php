<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE OR REPLACE VIEW vw_nomina_seccion AS
        SELECT
            im.id                   AS id_inscripcion_materia,
            im.id_profesor_seccion,
            ps.id_periodo_academico,
            ps.id_materia,
            ps.id_seccion,
            ps.id_carrera,
            ps.id_usuario           AS id_profesor,
            u.id                    AS id_usuario,
            u.nombres,
            u.apellidos,
            u.cedula,
            u.correo
        FROM inscripcion_materias im
        JOIN inscripciones i
            ON i.id = im.id_inscripcion
        JOIN profesor_seccion ps
            ON ps.id = im.id_profesor_seccion
        JOIN usuarios u
            ON u.id = i.id_usuario
        WHERE im.estatus = true
            AND i.estatus = true
            AND ps.estatus = true
            AND u.estatus = true");
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_nomina_seccion');
    }
};
