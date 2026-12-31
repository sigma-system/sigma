<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolPermisosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. Garantizar los 4 roles base (idempotente)
        $rolesBase = [
            'Administrador' => 'Acceso total al sistema, configuración general y gestión de usuarios.',
            'Coordinador' => 'Gestión académica, oferta de secciones, asignación de horarios e inscripciones.',
            'Profesor' => 'Consulta de carga horaria semanal, secciones asignadas y gestión de notas.',
            'Estudiante' => 'Consulta de horario personal, inscripción de materias y historial académico.',
        ];

        $roleIds = [];
        foreach ($rolesBase as $nombre => $descripcion) {
            DB::table('roles')->updateOrInsert(
                ['nombre' => $nombre],
                [
                    'descripcion' => $descripcion,
                    'estatus' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $roleIds[$nombre] = DB::table('roles')->where('nombre', $nombre)->value('id');
        }

        // 2. Garantizar los 4 permisos base (idempotente)
        $permisosBase = ['ver', 'crear', 'editar', 'eliminar'];
        $permisoIds = [];
        foreach ($permisosBase as $permiso) {
            DB::table('permisos')->updateOrInsert(
                ['nombre' => $permiso],
                [
                    'estatus' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $permisoIds[$permiso] = DB::table('permisos')->where('nombre', $permiso)->value('id');
        }

        // 3. Garantizar los 8 módulos base (idempotente)
        $modulosBase = [
            'Usuarios' => 'Gestión de cuentas de usuarios',
            'Roles y Permisos' => 'Administración de roles y accesos',
            'Períodos' => 'Gestión de períodos académicos',
            'Materias y Pensum' => 'Gestión de carreras, materias, pensum, prelaciones y oferta de secciones',
            'Inscripciones' => 'Inscripción de materias, planilla y horarios',
            'Horarios' => 'Gestión y consulta de horarios semanales',
            'Asistencias' => 'Control y pase de lista',
            'Notas' => 'Registro y consulta de calificaciones',
            'Reportes Asistencia' => 'Reportes y estadísticas de asistencia',
        ];

        $moduloIds = [];
        foreach ($modulosBase as $nombre => $descripcion) {
            DB::table('modulos')->updateOrInsert(
                ['nombre' => $nombre],
                [
                    'descripcion' => $descripcion,
                    'estatus' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $moduloIds[$nombre] = DB::table('modulos')->where('nombre', $nombre)->value('id');
        }

        // 4. Matriz exacta de permisos por rol (no elimina permisos adicionales existentes)
        $matriz = [
            'Administrador' => [
                'Usuarios' => ['ver', 'crear', 'editar', 'eliminar'],
                'Roles y Permisos' => ['ver', 'crear', 'editar', 'eliminar'],
                'Períodos' => ['ver', 'crear', 'editar', 'eliminar'],
                'Materias y Pensum' => ['ver', 'crear', 'editar', 'eliminar'],
                'Inscripciones' => ['ver', 'crear', 'editar', 'eliminar'],
                'Horarios' => ['ver', 'crear', 'editar', 'eliminar'],
                'Asistencias' => ['ver', 'crear', 'editar', 'eliminar'],
                'Notas' => ['ver', 'crear', 'editar', 'eliminar'],
                'Reportes Asistencia' => ['ver', 'crear', 'editar', 'eliminar'],
            ],
            'Coordinador' => [
                'Períodos' => ['ver'],
                'Materias y Pensum' => ['ver', 'crear', 'editar', 'eliminar'],
                'Inscripciones' => ['ver', 'crear', 'editar', 'eliminar'],
                'Horarios' => ['ver', 'crear', 'editar', 'eliminar'],
                'Asistencias' => ['ver', 'crear', 'editar'],
                'Notas' => ['ver', 'crear', 'editar'],
                'Reportes Asistencia' => ['ver'],
            ],
            'Profesor' => [
                'Horarios' => ['ver'],
                'Asistencias' => ['ver', 'crear', 'editar'],
                'Notas' => ['ver', 'crear', 'editar'],
                'Reportes Asistencia' => ['ver'],
            ],
            'Estudiante' => [
                'Inscripciones' => ['ver', 'crear'],
                'Horarios' => ['ver'],
                'Notas' => ['ver'],
                'Reportes Asistencia' => ['ver'],
            ],
        ];

        foreach ($matriz as $rolNombre => $modulosPermisos) {
            $idRol = $roleIds[$rolNombre] ?? null;
            if (! $idRol) {
                continue;
            }

            foreach ($modulosPermisos as $moduloNombre => $acciones) {
                $idModulo = $moduloIds[$moduloNombre] ?? null;
                if (! $idModulo) {
                    continue;
                }

                foreach ($acciones as $accion) {
                    $idPermiso = $permisoIds[$accion] ?? null;
                    if (! $idPermiso) {
                        continue;
                    }

                    DB::table('rol_permisos')->updateOrInsert(
                        [
                            'id_rol' => $idRol,
                            'id_modulo' => $idModulo,
                            'id_permiso' => $idPermiso,
                        ],
                        [
                            'estatus' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }
        }
    }
}
