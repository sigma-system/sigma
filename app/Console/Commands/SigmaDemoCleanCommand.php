<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SigmaDemoCleanCommand extends Command
{
    protected $signature = 'sigma:demo-clean {--force : Ejecutar sin pedir confirmación}';

    protected $description = 'Elimina únicamente los datos de prueba generados por StressTest1000Seeder (@demo.sigma.test)';

    private const DEMO_DOMAIN = '@demo.sigma.test';

    private const DEMO_PERIODOS = ['2026-I (Demo)', '2026-II (Demo)'];

    public function handle(): int
    {
        $demoUserIds = DB::table('usuarios')
            ->where('correo', 'like', '%'.self::DEMO_DOMAIN)
            ->pluck('id')
            ->all();

        $demoPeriodoIds = DB::table('periodo_academicos')
            ->whereIn('nombre', self::DEMO_PERIODOS)
            ->pluck('id')
            ->all();

        if (empty($demoUserIds) && empty($demoPeriodoIds)) {
            $this->info('No se encontraron datos demo (@demo.sigma.test) para limpiar.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm(
            'Se eliminarán '.count($demoUserIds).' usuario(s) demo y sus registros académicos asociados. ¿Continuar?'
        )) {
            $this->comment('Operación cancelada.');

            return self::SUCCESS;
        }

        $conteos = DB::transaction(function () use ($demoUserIds, $demoPeriodoIds) {
            $stats = [];

            $psIds = DB::table('profesor_seccion')
                ->where(function ($q) use ($demoUserIds, $demoPeriodoIds) {
                    if (! empty($demoPeriodoIds)) {
                        $q->whereIn('id_periodo_academico', $demoPeriodoIds);
                    }
                    if (! empty($demoUserIds)) {
                        $q->orWhereIn('id_usuario', $demoUserIds);
                    }
                })
                ->pluck('id')
                ->all();

            $inscrIds = DB::table('inscripciones')
                ->where(function ($q) use ($demoUserIds, $demoPeriodoIds) {
                    if (! empty($demoPeriodoIds)) {
                        $q->whereIn('id_periodo_academico', $demoPeriodoIds);
                    }
                    if (! empty($demoUserIds)) {
                        $q->orWhereIn('id_usuario', $demoUserIds);
                    }
                })
                ->pluck('id')
                ->all();

            $inscrMatIds = [];
            if (! empty($inscrIds) || ! empty($psIds)) {
                $inscrMatIds = DB::table('inscripcion_materias')
                    ->where(function ($q) use ($inscrIds, $psIds) {
                        if (! empty($inscrIds)) {
                            $q->whereIn('id_inscripcion', $inscrIds);
                        }
                        if (! empty($psIds)) {
                            $q->orWhereIn('id_profesor_seccion', $psIds);
                        }
                    })
                    ->pluck('id')
                    ->all();
            }

            $corteIds = ! empty($psIds)
                ? DB::table('cortes')->whereIn('id_profesor_seccion', $psIds)->pluck('id')->all()
                : [];

            $claseIds = ! empty($psIds)
                ? DB::table('clases')->whereIn('id_profesor_seccion', $psIds)->pluck('id')->all()
                : [];

            // Borrado en orden inverso de llaves foráneas
            if (! empty($inscrMatIds) || ! empty($corteIds)) {
                $stats['notas'] = DB::table('notas')
                    ->where(function ($q) use ($inscrMatIds, $corteIds) {
                        if (! empty($inscrMatIds)) {
                            $q->whereIn('id_inscripcion_materia', $inscrMatIds);
                        }
                        if (! empty($corteIds)) {
                            $q->orWhereIn('id_corte', $corteIds);
                        }
                    })
                    ->delete();
            }

            if (! empty($corteIds)) {
                $stats['cortes'] = DB::table('cortes')->whereIn('id', $corteIds)->delete();
            }

            if (! empty($claseIds) || ! empty($demoUserIds)) {
                $stats['asistencias'] = DB::table('asistencias')
                    ->where(function ($q) use ($claseIds, $demoUserIds) {
                        if (! empty($claseIds)) {
                            $q->whereIn('id_clase', $claseIds);
                        }
                        if (! empty($demoUserIds)) {
                            $q->orWhereIn('id_usuario', $demoUserIds);
                        }
                    })
                    ->delete();
            }

            if (! empty($claseIds)) {
                $stats['clases'] = DB::table('clases')->whereIn('id', $claseIds)->delete();
            }

            if (! empty($psIds)) {
                $stats['horarios'] = DB::table('horarios')->whereIn('id_profesor_seccion', $psIds)->delete();
            }

            if (! empty($inscrMatIds)) {
                $stats['inscripcion_materias'] = DB::table('inscripcion_materias')->whereIn('id', $inscrMatIds)->delete();
            }

            if (! empty($inscrIds)) {
                $stats['inscripciones'] = DB::table('inscripciones')->whereIn('id', $inscrIds)->delete();
            }

            if (! empty($psIds)) {
                $stats['profesor_seccion'] = DB::table('profesor_seccion')->whereIn('id', $psIds)->delete();
            }

            if (! empty($demoUserIds)) {
                $stats['tokens'] = DB::table('personal_access_tokens')
                    ->whereIn('tokenable_id', $demoUserIds)
                    ->delete();
                $stats['usuario_rol'] = DB::table('usuario_rol')->whereIn('id_usuarios', $demoUserIds)->delete();
                $stats['usuarios'] = DB::table('usuarios')->whereIn('id', $demoUserIds)->delete();
            }

            if (! empty($demoPeriodoIds)) {
                $stats['periodo_academicos'] = DB::table('periodo_academicos')->whereIn('id', $demoPeriodoIds)->delete();
            }

            return $stats;
        });

        $this->info('Limpieza completada correctamente (sin afectar cuentas reales ni catálogos base):');
        foreach ($conteos as $tabla => $cantidad) {
            $this->line(" - {$tabla}: {$cantidad} filas eliminadas");
        }

        return self::SUCCESS;
    }
}
