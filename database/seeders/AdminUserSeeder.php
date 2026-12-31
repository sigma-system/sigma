<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Usuario;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buscar el rol Administrador creado previamente en RolSeeder
        $rolAdmin = Role::where('nombre', 'Administrador')->first();

        if (!$rolAdmin) {
            throw new Exception("El rol 'Administrador' no existe. Ejecuta primero RolSeeder.");
        }

        // 2. Crear o verificar el usuario administrador en la tabla 'usuarios'
        $admin = Usuario::firstOrCreate(
            ['correo' => 'admin@sigma.com'],
            [
                'nombres'          => 'Administrador',
                'apellidos'        => 'Sistema SIGMA',
                'cedula'           => 'V-00000000',
                'genero'           => 'Masculino',
                'fecha_nacimiento' => '1990-01-01',
                'estado'           => 'Carabobo',
                'municipio'        => 'Guacara',
                'parroquia'        => 'Guacara',
                'telefono'         => '04120000000',
                'clave'            => Hash::make('123456'),
                'estatus'          => true,
            ]
        );

        // 3. Vincular el usuario con el rol en la tabla pivote 'usuario_rol'
        DB::table('usuario_rol')->updateOrInsert(
            [
                'id_usuarios' => $admin->id,
                'id_rol'      => $rolAdmin->id,
            ],
            [
                'estatus'    => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // 4. Crear permisos base
        $permisos = ['ver', 'crear', 'editar', 'eliminar'];
        $permisoIds = [];

        foreach ($permisos as $nombrePermiso) {
            DB::table('permisos')->updateOrInsert(
                ['nombre' => $nombrePermiso],
                [
                    'estatus'    => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $permisoIds[] = DB::table('permisos')
                ->where('nombre', $nombrePermiso)
                ->value('id');
        }

        // 5. Crear módulos base (coinciden con RUTAS_MODULOS en panel.js)
        $modulos = [
            ['nombre' => 'Usuarios',            'descripcion' => 'Gestión de cuentas de usuarios'],
            ['nombre' => 'Roles y Permisos',    'descripcion' => 'Administración de roles y accesos'],
            ['nombre' => 'Asistencias',         'descripcion' => 'Control y pase de lista'],
            ['nombre' => 'Notas',               'descripcion' => 'Registro y consulta de calificaciones'],
            ['nombre' => 'Reportes Asistencia', 'descripcion' => 'Reportes y estadísticas de asistencia'],
            ['nombre' => 'Períodos',            'descripcion' => 'Gestión de períodos académicos'],
            ['nombre' => 'Materias y Pensum',   'descripcion' => 'Gestión de carreras, materias, pensum, prelaciones y oferta de secciones'],
            ['nombre' => 'Inscripciones',       'descripcion' => 'Inscripción de materias, planilla y horarios'],
            ['nombre' => 'Horarios',            'descripcion' => 'Gestión y consulta de horarios semanales'],
        ];

        $moduloIds = [];

        foreach ($modulos as $mod) {
            DB::table('modulos')->updateOrInsert(
                ['nombre' => $mod['nombre']],
                [
                    'descripcion' => $mod['descripcion'],
                    'estatus'     => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]
            );

            $moduloIds[] = DB::table('modulos')
                ->where('nombre', $mod['nombre'])
                ->value('id');
        }

        // 6. Asignar todos los módulos y permisos al rol Administrador
        foreach ($moduloIds as $idModulo) {
            foreach ($permisoIds as $idPermiso) {
                DB::table('rol_permisos')->updateOrInsert(
                    [
                        'id_rol'     => $rolAdmin->id,
                        'id_modulo'  => $idModulo,
                        'id_permiso' => $idPermiso,
                    ],
                    [
                        'estatus'    => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}