<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StressTest1000Seeder extends Seeder
{
    private const DEMO_DOMAIN = '@demo.sigma.test';

    private const DEMO_PASSWORD_PLAIN = 'Sigma2026*';

    private const PERIODO_HISTORICO = '2026-I (Demo)';

    private const PERIODO_ACTIVO = '2026-II (Demo)';

    public function run(): void
    {
        $inicio = microtime(true);
        mt_srand(20261231);

        // 1. Verificar que no existan ya datos de prueba
        $yaExisten = DB::table('usuarios')
            ->where('correo', 'like', '%'.self::DEMO_DOMAIN)
            ->exists();

        if ($yaExisten) {
            $this->command?->warn('Ya existen usuarios @demo.sigma.test. Ejecuta primero: php artisan sigma:demo-clean');

            return;
        }

        // 2. Garantizar catálogos base (idempotente)
        if (DB::table('roles')->count() < 4 || DB::table('modulos')->count() < 8) {
            $this->call([
                RolSeeder::class,
                AdminUserSeeder::class,
                RolPermisosSeeder::class,
            ]);
        }

        if (DB::table('estado_asistencia')->count() < 3) {
            $this->call(EstadoAsistenciaSeeder::class);
        }

        if (DB::table('bloque_horario')->count() === 0) {
            $this->call(BloqueHorarioSeeder::class);
        }

        if (DB::table('carreras')->count() === 0 || DB::table('pensums')->count() === 0) {
            $this->call(PensumSeeder::class);
        }

        $rolesMap = DB::table('roles')
            ->pluck('id', 'nombre')
            ->mapWithKeys(fn ($id, $nombre) => [mb_strtolower(trim($nombre)) => (int) $id]);

        $estadosMap = DB::table('estado_asistencia')
            ->pluck('id', 'nombre')
            ->mapWithKeys(fn ($id, $nombre) => [mb_strtolower(trim($nombre)) => (int) $id]);

        foreach (['administrador', 'coordinador', 'profesor', 'estudiante'] as $rolReq) {
            if (! isset($rolesMap[$rolReq])) {
                $this->command?->error("Falta el rol base '{$rolReq}'. Ejecuta RolSeeder primero.");

                return;
            }
        }

        foreach (['presente', 'ausente', 'justificado'] as $estReq) {
            if (! isset($estadosMap[$estReq])) {
                $this->command?->error("Falta el estado_asistencia '{$estReq}'. Ejecuta EstadoAsistenciaSeeder primero.");

                return;
            }
        }

        // Hash calculado UNA sola vez para máximo rendimiento en PostgreSQL/Neon
        $passwordHash = Hash::make(self::DEMO_PASSWORD_PLAIN);
        $now = now();

        $resumen = DB::transaction(function () use ($rolesMap, $estadosMap, $passwordHash, $now) {
            // 3. Crear 1.000 usuarios demo (2 Admin + 8 Coord + 40 Prof + 950 Est)
            $nombresM = ['Carlos', 'Luis', 'José', 'Miguel', 'Andrés', 'Daniel', 'David', 'Gabriel', 'Alejandro', 'Diego'];
            $nombresF = ['María', 'Ana', 'Sofía', 'Valeria', 'Camila', 'Daniela', 'Gabriela', 'Andrea', 'Lucía', 'Paula'];
            $apellidos = ['Pérez', 'González', 'Rodríguez', 'Martínez', 'Hernández', 'López', 'García', 'Ramírez', 'Torres', 'Flores'];

            $usuariosRows = [];
            $metaCuentas = []; // [correo => [rolesIds...]]
            $idx = 1;

            $crearCuenta = function (string $correo, string $prefijoNombre, array $rolesAsignados) use (
                &$usuariosRows,
                &$metaCuentas,
                &$idx,
                $nombresM,
                $nombresF,
                $apellidos,
                $passwordHash,
                $now
            ) {
                $esFem = ($idx % 2 === 0);
                $nombre = $esFem ? $nombresF[$idx % count($nombresF)] : $nombresM[$idx % count($nombresM)];
                $apellido = $apellidos[$idx % count($apellidos)];
                $cedula = 'V-'.str_pad((string) (90000000 + $idx), 8, '0', STR_PAD_LEFT);

                $usuariosRows[] = [
                    'nombres' => "{$prefijoNombre} {$nombre}",
                    'apellidos' => $apellido,
                    'cedula' => $cedula,
                    'genero' => $esFem ? 'Femenino' : 'Masculino',
                    'fecha_nacimiento' => $prefijoNombre === 'Est.' ? '2004-05-15' : '1985-03-20',
                    'estado' => 'Carabobo',
                    'municipio' => 'Guacara',
                    'parroquia' => 'Guacara',
                    'telefono' => '0414'.str_pad((string) (1000000 + $idx), 7, '0', STR_PAD_LEFT),
                    'correo' => $correo,
                    'clave' => $passwordHash,
                    'estatus' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $metaCuentas[$correo] = $rolesAsignados;
                $idx++;
            };

            // 2 Administradores
            for ($i = 1; $i <= 2; $i++) {
                $crearCuenta("admin.demo{$i}".self::DEMO_DOMAIN, 'Admin', [$rolesMap['administrador']]);
            }

            // 8 Coordinadores (los 8 reciben también rol Profesor -> prueba multi-rol!)
            for ($i = 1; $i <= 8; $i++) {
                $roles = [$rolesMap['coordinador'], $rolesMap['profesor']];
                $crearCuenta("coord.demo{$i}".self::DEMO_DOMAIN, 'Coord.', $roles);
            }

            // 40 Profesores (los 2 primeros reciben también rol Coordinador -> 10 usuarios multi-rol en total)
            for ($i = 1; $i <= 40; $i++) {
                $roles = $i <= 2
                    ? [$rolesMap['profesor'], $rolesMap['coordinador']]
                    : [$rolesMap['profesor']];
                $crearCuenta("prof.demo{$i}".self::DEMO_DOMAIN, 'Prof.', $roles);
            }

            // 950 Estudiantes
            for ($i = 1; $i <= 950; $i++) {
                $crearCuenta("est.demo{$i}".self::DEMO_DOMAIN, 'Est.', [$rolesMap['estudiante']]);
            }

            foreach (array_chunk($usuariosRows, 250) as $chunk) {
                DB::table('usuarios')->insert($chunk);
            }

            // Obtener IDs insertados en una sola consulta
            $userIdsPorCorreo = DB::table('usuarios')
                ->where('correo', 'like', '%'.self::DEMO_DOMAIN)
                ->pluck('id', 'correo');

            $usuarioRolRows = [];
            $profesorIds = [];
            $estudianteIds = [];

            foreach ($metaCuentas as $correo => $rolesIds) {
                $uid = (int) ($userIdsPorCorreo[$correo] ?? 0);
                if (! $uid) {
                    continue;
                }
                foreach ($rolesIds as $rid) {
                    $usuarioRolRows[] = [
                        'id_usuarios' => $uid,
                        'id_rol' => $rid,
                        'estatus' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (str_starts_with($correo, 'prof.demo')) {
                    $profesorIds[] = $uid;
                } elseif (str_starts_with($correo, 'est.demo')) {
                    $estudianteIds[] = $uid;
                }
            }

            foreach (array_chunk($usuarioRolRows, 500) as $chunk) {
                DB::table('usuario_rol')->insert($chunk);
            }

            // 4. Períodos académicos (1 histórico inactivo + 1 activo actual)
            DB::table('periodo_academicos')->updateOrInsert(
                ['nombre' => self::PERIODO_HISTORICO],
                [
                    'fecha_inicio' => '2026-01-15',
                    'fecha_culminacion' => '2026-06-15',
                    'estatus' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
            DB::table('periodo_academicos')->updateOrInsert(
                ['nombre' => self::PERIODO_ACTIVO],
                [
                    'fecha_inicio' => '2026-09-01',
                    'fecha_culminacion' => '2027-02-15',
                    'estatus' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
            $periodoActivoId = (int) DB::table('periodo_academicos')
                ->where('nombre', self::PERIODO_ACTIVO)
                ->value('id');

            // 5. Secciones base (A, B, C, D)
            $seccionIds = [];
            foreach (['A', 'B', 'C', 'D'] as $secNombre) {
                DB::table('secciones')->updateOrInsert(
                    ['nombre' => $secNombre],
                    ['estatus' => true, 'created_at' => $now, 'updated_at' => $now]
                );
                $seccionIds[] = (int) DB::table('secciones')->where('nombre', $secNombre)->value('id');
            }

            // 6. Seleccionar hasta 3 carreras y 4 semestres reales con pensum
            $carreraIds = DB::table('carreras')
                ->where('estatus', true)
                ->orderBy('id')
                ->limit(3)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $semestreIds = DB::table('semestres')
                ->where('estatus', true)
                ->orderBy('id')
                ->limit(4)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            // 7. Oferta académica (profesor_seccion): hasta 4 materias x 2 secciones por carrera/semestre
            $ofertaRows = [];
            $gruposOferta = []; // [ "carreraId-semestreId-seccionId" => [id_materia...] ]
            $profCursor = 0;

            foreach ($carreraIds as $idCarrera) {
                foreach ($semestreIds as $idSemestre) {
                    $materiasIds = DB::table('pensums')
                        ->where('id_carrera', $idCarrera)
                        ->where('id_semestre', $idSemestre)
                        ->where('estatus', true)
                        ->orderBy('id_materia')
                        ->limit(4)
                        ->pluck('id_materia')
                        ->map(fn ($id) => (int) $id)
                        ->all();

                    if (empty($materiasIds)) {
                        continue;
                    }

                    // 2 secciones (A, B) por carrera/semestre
                    foreach (array_slice($seccionIds, 0, 2) as $idSeccion) {
                        $gruposOferta["{$idCarrera}-{$idSemestre}-{$idSeccion}"] = [
                            'id_carrera' => $idCarrera,
                            'id_semestre' => $idSemestre,
                            'id_seccion' => $idSeccion,
                            'materias' => $materiasIds,
                        ];

                        foreach ($materiasIds as $idMateria) {
                            $idProf = $profesorIds[$profCursor % count($profesorIds)];
                            $profCursor++;

                            $ofertaRows[] = [
                                'id_usuario' => $idProf,
                                'id_seccion' => $idSeccion,
                                'id_materia' => $idMateria,
                                'id_carrera' => $idCarrera,
                                'id_periodo_academico' => $periodoActivoId,
                                'estatus' => true,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }
            }

            foreach (array_chunk($ofertaRows, 250) as $chunk) {
                DB::table('profesor_seccion')->insertOrIgnore($chunk);
            }

            $ofertasDB = DB::table('profesor_seccion')
                ->where('id_periodo_academico', $periodoActivoId)
                ->where('estatus', true)
                ->get();

            $psPorClave = [];
            foreach ($ofertasDB as $ps) {
                $clave = "{$ps->id_carrera}-{$ps->id_materia}-{$ps->id_seccion}";
                $psPorClave[$clave] = $ps;
            }

            // 8. Horarios sin choques de profesor ni de sección (ENUM sin tildes!)
            $bloqueIds = DB::table('bloque_horario')
                ->where('estatus', true)
                ->orderBy('hora_inicio')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $dias = ['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes', 'Sabado'];
            $ocupadoProf = [];
            $ocupadoSec = [];
            $horariosRows = [];

            foreach ($ofertasDB as $ps) {
                $asignados = 0;
                foreach ($dias as $dia) {
                    if ($asignados >= 2) {
                        break;
                    }
                    foreach ($bloqueIds as $idBloque) {
                        $kProf = "{$ps->id_usuario}-{$dia}-{$idBloque}";
                        $kSec = "{$ps->id_carrera}-{$ps->id_seccion}-{$dia}-{$idBloque}";
                        if (isset($ocupadoProf[$kProf]) || isset($ocupadoSec[$kSec])) {
                            continue;
                        }
                        $ocupadoProf[$kProf] = true;
                        $ocupadoSec[$kSec] = true;
                        $horariosRows[] = [
                            'id_profesor_seccion' => $ps->id,
                            'id_bloque_horario' => $idBloque,
                            'dia_semana' => $dia,
                            'estatus' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                        $asignados++;
                        break;
                    }
                }
            }

            foreach (array_chunk($horariosRows, 250) as $chunk) {
                DB::table('horarios')->insertOrIgnore($chunk);
            }

            // 9. Inscripciones para los 950 estudiantes (3–4 materias c/u en el período activo)
            $gruposLista = array_values($gruposOferta);
            $inscripcionesRows = [];
            $planPorEstudiante = [];

            foreach ($estudianteIds as $i => $idEst) {
                $grupo = $gruposLista[$i % count($gruposLista)];
                $inscripcionesRows[] = [
                    'id_usuario' => $idEst,
                    'id_carrera' => $grupo['id_carrera'],
                    'id_semestre' => $grupo['id_semestre'],
                    'id_seccion' => $grupo['id_seccion'],
                    'id_periodo_academico' => $periodoActivoId,
                    'estatus' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $planPorEstudiante[$idEst] = $grupo;
            }

            foreach (array_chunk($inscripcionesRows, 250) as $chunk) {
                DB::table('inscripciones')->insert($chunk);
            }

            $inscripcionesDB = DB::table('inscripciones')
                ->where('id_periodo_academico', $periodoActivoId)
                ->whereIn('id_usuario', $estudianteIds)
                ->get(['id', 'id_usuario']);

            $inscrMatRows = [];
            foreach ($inscripcionesDB as $insc) {
                $grupo = $planPorEstudiante[$insc->id_usuario] ?? null;
                if (! $grupo) {
                    continue;
                }
                foreach ($grupo['materias'] as $idMateria) {
                    $ps = $psPorClave["{$grupo['id_carrera']}-{$idMateria}-{$grupo['id_seccion']}"] ?? null;
                    if (! $ps) {
                        continue;
                    }
                    $inscrMatRows[] = [
                        'id_inscripcion' => $insc->id,
                        'id_profesor_seccion' => $ps->id,
                        'estatus' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($inscrMatRows, 500) as $chunk) {
                DB::table('inscripcion_materias')->insert($chunk);
            }

            // 10. Asistencias (6 clases x primeras 12 ofertas -> mezcla realista + >25% ausencias)
            $ofertasMuestra = $ofertasDB->take(12);
            $clasesRows = [];
            $fechasClase = ['2026-09-07', '2026-09-14', '2026-09-21', '2026-09-28', '2026-10-05', '2026-10-12'];

            foreach ($ofertasMuestra as $ps) {
                foreach ($fechasClase as $num => $fecha) {
                    $clasesRows[] = [
                        'id_profesor_seccion' => $ps->id,
                        'fecha' => $fecha,
                        'hora_inicio' => '07:00:00',
                        'hora_fin' => '08:30:00',
                        'tema_visto' => 'Clase demo #'.($num + 1),
                        'estado_clase' => 'impartida',
                        'estatus' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($clasesRows, 250) as $chunk) {
                DB::table('clases')->insert($chunk);
            }

            $idsOfertasMuestra = $ofertasMuestra->pluck('id')->all();
            $clasesDB = DB::table('clases')
                ->whereIn('id_profesor_seccion', $idsOfertasMuestra)
                ->get(['id', 'id_profesor_seccion'])
                ->groupBy('id_profesor_seccion');

            $nominaMuestra = DB::table('inscripcion_materias as im')
                ->join('inscripciones as i', 'i.id', '=', 'im.id_inscripcion')
                ->whereIn('im.id_profesor_seccion', $idsOfertasMuestra)
                ->where('im.estatus', true)
                ->get(['im.id as id_inscripcion_materia', 'im.id_profesor_seccion', 'i.id_usuario']);

            $asistenciasRows = [];
            foreach ($nominaMuestra as $n) {
                $clasesPs = $clasesDB->get($n->id_profesor_seccion) ?? collect();
                $riesgoAlto = ($n->id_usuario % 5 === 0); // 20% con alto índice de ausencias (>25%)
                foreach ($clasesPs as $clase) {
                    $rand = mt_rand(1, 100);
                    if ($riesgoAlto) {
                        $estadoId = $rand <= 55
                            ? $estadosMap['ausente']
                            : ($rand <= 85 ? $estadosMap['presente'] : $estadosMap['justificado']);
                    } else {
                        $estadoId = $rand <= 78
                            ? $estadosMap['presente']
                            : ($rand <= 90 ? $estadosMap['ausente'] : $estadosMap['justificado']);
                    }
                    $asistenciasRows[] = [
                        'id_clase' => $clase->id,
                        'id_usuario' => $n->id_usuario,
                        'id_estado_asistencia' => $estadoId,
                        'observacion' => null,
                        'estatus' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($asistenciasRows, 500) as $chunk) {
                DB::table('asistencias')->insert($chunk);
            }

            // 11. Cortes (4 x 25%) y Notas (0..20, aprobados y reprobados) para las 12 ofertas muestra
            $cortesRows = [];
            foreach ($idsOfertasMuestra as $idPs) {
                for ($num = 1; $num <= 4; $num++) {
                    $cortesRows[] = [
                        'id_profesor_seccion' => $idPs,
                        'numero_corte' => $num,
                        'nombre' => "Corte {$num}",
                        'porcentaje' => 25.00,
                        'estatus' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($cortesRows, 250) as $chunk) {
                DB::table('cortes')->insert($chunk);
            }

            $cortesDB = DB::table('cortes')
                ->whereIn('id_profesor_seccion', $idsOfertasMuestra)
                ->get(['id', 'id_profesor_seccion'])
                ->groupBy('id_profesor_seccion');

            $notasRows = [];
            foreach ($nominaMuestra as $n) {
                $cortesPs = $cortesDB->get($n->id_profesor_seccion) ?? collect();
                $esReprobado = ($n->id_usuario % 6 === 0);
                foreach ($cortesPs as $corte) {
                    $valor = $esReprobado
                        ? mt_rand(40, 95) / 10
                        : mt_rand(105, 198) / 10;
                    $notasRows[] = [
                        'id_inscripcion_materia' => $n->id_inscripcion_materia,
                        'id_corte' => $corte->id,
                        'valor' => $valor,
                        'observacion' => null,
                        'estatus' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($notasRows, 500) as $chunk) {
                DB::table('notas')->insert($chunk);
            }

            return [
                'usuarios' => count($usuariosRows),
                'usuario_rol' => count($usuarioRolRows),
                'ofertas' => count($ofertasDB),
                'horarios' => count($horariosRows),
                'inscripciones' => count($inscripcionesRows),
                'inscripcion_materias' => count($inscrMatRows),
                'clases' => count($clasesRows),
                'asistencias' => count($asistenciasRows),
                'cortes' => count($cortesRows),
                'notas' => count($notasRows),
            ];
        });

        $segundos = round(microtime(true) - $inicio, 2);

        $this->command?->info("StressTest1000Seeder completado en {$segundos}s:");
        foreach ($resumen as $tabla => $cantidad) {
            $this->command?->line(" - {$tabla}: {$cantidad} filas");
        }
        $this->command?->info('Contraseña común para todas las cuentas demo: '.self::DEMO_PASSWORD_PLAIN);
    }
}
