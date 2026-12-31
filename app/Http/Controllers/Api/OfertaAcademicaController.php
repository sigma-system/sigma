<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\StoreOfertaLoteRequest;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\PeriodoAcademico;
use App\Models\ProfesorSeccion;
use App\Models\Seccione;
use App\Models\Semestre;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OfertaAcademicaController extends Controller
{
    public function periodoActivo()
    {
        $hoy = Carbon::today()->toDateString();

        $periodo = PeriodoAcademico::where('estatus', 1)
            ->orderByDesc('id')
            ->first();

        if (! $periodo) {
            return response()->json([
                'status'  => 'error',
                'mensaje' => 'No existe un período académico activo.',
                'datos'   => null,
            ], 404);
        }

        $habilitadoPorFecha = $periodo->fecha_inicio->toDateString() <= $hoy
            && $periodo->fecha_culminacion->toDateString() >= $hoy;

        return response()->json([
            'status'               => 'ok',
            'habilitado_inscripcion' => $habilitadoPorFecha,
            'datos'                => $periodo,
        ], 200);
    }

    public function oferta(Request $request)
    {
        $datos = $request->validate([
            'id_carrera'           => 'required|integer|exists:carreras,id',
            'id_periodo_academico' => 'nullable|integer|exists:periodo_academicos,id',
            'id_semestre'          => 'nullable|integer|exists:semestres,id',
            'id_seccion'           => 'nullable|integer|exists:secciones,id',
        ]);

        $periodoId = $datos['id_periodo_academico'] ?? PeriodoAcademico::where('estatus', 1)
            ->orderByDesc('id')
            ->value('id');

        if (! $periodoId) {
            return response()->json([
                'status'  => 'error',
                'mensaje' => 'No hay un período académico activo para consultar la oferta.',
                'datos'   => [],
            ], 404);
        }

        $query = ProfesorSeccion::with([
            'usuario',
            'materia',
            'seccione',
            'carrera',
            'periodo_academico',
            'horarios' => function ($q) {
                $q->where('estatus', 1)
                    ->orderBy('dia_semana')
                    ->orderBy('id_bloque_horario');
            },
        ])
            ->where('id_carrera', $datos['id_carrera'])
            ->where('id_periodo_academico', $periodoId)
            ->where('estatus', 1);

        if (! empty($datos['id_semestre'])) {
            $semestreId = (int) $datos['id_semestre'];
            $carreraId = (int) $datos['id_carrera'];
            $query->whereExists(function ($sub) use ($semestreId, $carreraId) {
                $sub->select(DB::raw(1))
                    ->from('pensums')
                    ->whereColumn('pensums.id_materia', 'profesor_seccion.id_materia')
                    ->where('pensums.id_carrera', $carreraId)
                    ->where('pensums.id_semestre', $semestreId)
                    ->where('pensums.estatus', true);
            });
        }

        if (! empty($datos['id_seccion'])) {
            $query->where('id_seccion', (int) $datos['id_seccion']);
        }

        return response()->json([
            'status' => 'ok',
            'datos'  => $query->get(),
        ], 200);
    }

    public function catalogos(): JsonResponse
    {
        $profesores = DB::table('usuario_rol')
            ->join('roles', 'usuario_rol.id_rol', '=', 'roles.id')
            ->join('usuarios', 'usuario_rol.id_usuarios', '=', 'usuarios.id')
            ->where('usuario_rol.estatus', true)
            ->where('roles.estatus', true)
            ->where('usuarios.estatus', true)
            ->whereRaw('LOWER(TRIM(roles.nombre)) = ?', ['profesor'])
            ->orderBy('usuarios.apellidos')
            ->orderBy('usuarios.nombres')
            ->select('usuarios.id', 'usuarios.nombres', 'usuarios.apellidos', 'usuarios.cedula')
            ->distinct()
            ->get()
            ->map(fn ($u) => [
                'id' => (int) $u->id,
                'nombre' => trim("{$u->nombres} {$u->apellidos}"),
                'cedula' => $u->cedula,
            ])
            ->values();

        $estudiantes = DB::table('usuario_rol')
            ->join('roles', 'usuario_rol.id_rol', '=', 'roles.id')
            ->join('usuarios', 'usuario_rol.id_usuarios', '=', 'usuarios.id')
            ->where('usuario_rol.estatus', true)
            ->where('roles.estatus', true)
            ->where('usuarios.estatus', true)
            ->whereRaw('LOWER(TRIM(roles.nombre)) = ?', ['estudiante'])
            ->orderBy('usuarios.apellidos')
            ->orderBy('usuarios.nombres')
            ->select('usuarios.id', 'usuarios.nombres', 'usuarios.apellidos', 'usuarios.cedula')
            ->distinct()
            ->get()
            ->map(fn ($u) => [
                'id' => (int) $u->id,
                'nombre' => trim("{$u->nombres} {$u->apellidos}"),
                'cedula' => $u->cedula,
            ])
            ->values();

        return response()->json([
            'status' => 'ok',
            'periodos' => PeriodoAcademico::query()->activos()->orderByDesc('id')->get(['id', 'nombre']),
            'carreras' => Carrera::query()->activos()->orderBy('nombre')->get(['id', 'codigo', 'nombre']),
            'semestres' => Semestre::query()->activos()->orderBy('id')->get(['id', 'nombre']),
            'materias' => Materia::query()->activos()->orderBy('nombre')->get(['id', 'codigo', 'nombre']),
            'secciones' => Seccione::query()->activos()->orderBy('nombre')->get(['id', 'nombre']),
            'profesores' => $profesores,
            'estudiantes' => $estudiantes,
        ], 200);
    }

    public function listarOfertaSecciones(Request $request): JsonResponse
    {
        $query = ProfesorSeccion::with([
            'usuario:id,nombres,apellidos,cedula',
            'materia:id,codigo,nombre,unidades_creditos',
            'seccione:id,nombre',
            'carrera:id,codigo,nombre',
            'periodo_academico:id,nombre',
        ])->orderByDesc('id');

        if ($request->filled('id_periodo_academico')) {
            $query->where('id_periodo_academico', $request->integer('id_periodo_academico'));
        }
        if ($request->filled('id_carrera')) {
            $query->where('id_carrera', $request->integer('id_carrera'));
        }
        if ($request->filled('id_semestre')) {
            $semestreId = $request->integer('id_semestre');
            $query->whereExists(function ($sub) use ($semestreId) {
                $sub->select(DB::raw(1))
                    ->from('pensums')
                    ->whereColumn('pensums.id_carrera', 'profesor_seccion.id_carrera')
                    ->whereColumn('pensums.id_materia', 'profesor_seccion.id_materia')
                    ->where('pensums.id_semestre', $semestreId)
                    ->where('pensums.estatus', true);
            });
        }

        $pensumSemestres = DB::table('pensums')
            ->join('semestres', 'pensums.id_semestre', '=', 'semestres.id')
            ->where('pensums.estatus', true)
            ->select('pensums.id_carrera', 'pensums.id_materia', 'pensums.id_semestre', 'semestres.nombre as semestre')
            ->get()
            ->keyBy(fn ($r) => "{$r->id_carrera}-{$r->id_materia}");

        $items = $query->get()->map(function (ProfesorSeccion $ps) use ($pensumSemestres) {
            $pen = $pensumSemestres->get("{$ps->id_carrera}-{$ps->id_materia}");

            return [
                'id' => (int) $ps->id,
                'id_periodo_academico' => (int) $ps->id_periodo_academico,
                'periodo' => $ps->periodo_academico?->nombre ?? '—',
                'id_carrera' => (int) $ps->id_carrera,
                'carrera' => $ps->carrera?->nombre ?? '—',
                'id_semestre' => $pen ? (int) $pen->id_semestre : null,
                'semestre' => $pen?->semestre ?? '—',
                'id_materia' => (int) $ps->id_materia,
                'materia' => $ps->materia?->nombre ?? '—',
                'codigo_materia' => $ps->materia?->codigo ?? '',
                'unidades_creditos' => (int) ($ps->materia?->unidades_creditos ?? 0),
                'id_seccion' => (int) $ps->id_seccion,
                'seccion' => $ps->seccione?->nombre ?? '—',
                'id_usuario' => (int) $ps->id_usuario,
                'profesor' => $ps->usuario ? trim("{$ps->usuario->nombres} {$ps->usuario->apellidos}") : '—',
                'estatus' => (bool) $ps->estatus,
            ];
        })->values();

        return response()->json([
            'status' => 'ok',
            'datos' => $items,
        ], 200);
    }

    public function materiasElegibles(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'periodo_id' => ['required', 'integer', 'exists:periodo_academicos,id'],
            'carrera_id' => ['required', 'integer', 'exists:carreras,id'],
            'semestre_id' => ['required', 'integer', 'exists:semestres,id'],
            'seccion_id' => ['required', 'integer', 'exists:secciones,id'],
        ]);

        $materiasPensum = DB::table('pensums')
            ->join('materias', 'pensums.id_materia', '=', 'materias.id')
            ->where('pensums.id_carrera', (int) $validated['carrera_id'])
            ->where('pensums.id_semestre', (int) $validated['semestre_id'])
            ->where('pensums.estatus', true)
            ->where('materias.estatus', true)
            ->orderBy('materias.nombre')
            ->select('materias.id as id_materia', 'materias.codigo', 'materias.nombre', 'materias.unidades_creditos')
            ->get();

        $ofertasExistentes = ProfesorSeccion::with('usuario:id,nombres,apellidos')
            ->where('id_periodo_academico', (int) $validated['periodo_id'])
            ->where('id_carrera', (int) $validated['carrera_id'])
            ->where('id_seccion', (int) $validated['seccion_id'])
            ->where('estatus', true)
            ->get()
            ->keyBy('id_materia');

        $datos = $materiasPensum->map(function ($m) use ($ofertasExistentes) {
            $oferta = $ofertasExistentes->get($m->id_materia);

            return [
                'id_materia' => (int) $m->id_materia,
                'codigo' => $m->codigo,
                'nombre' => $m->nombre,
                'unidades_creditos' => (int) $m->unidades_creditos,
                'yaAsignada' => $oferta !== null,
                'id_profesor_seccion' => $oferta ? (int) $oferta->id : null,
                'id_usuario' => $oferta ? (int) $oferta->id_usuario : null,
                'profesor' => $oferta?->usuario
                    ? trim("{$oferta->usuario->nombres} {$oferta->usuario->apellidos}")
                    : null,
            ];
        })->values();

        return response()->json([
            'status' => 'ok',
            'datos' => $datos,
        ], 200);
    }

    public function asignarLote(StoreOfertaLoteRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $defaultProfesorId = ! empty($validated['id_usuario']) ? (int) $validated['id_usuario'] : null;

        $resultado = DB::transaction(function () use ($validated, $defaultProfesorId) {
            $creadas = 0;
            $omitidas = 0;
            $reactivadas = 0;

            foreach ($validated['asignaciones'] as $item) {
                $idMateria = (int) $item['id_materia'];
                $idProfesor = ! empty($item['id_usuario']) ? (int) $item['id_usuario'] : $defaultProfesorId;

                if (! $idProfesor) {
                    throw ValidationException::withMessages([
                        'id_usuario' => 'Selecciona un profesor general o asigna uno a cada materia marcada.',
                    ]);
                }

                $existente = ProfesorSeccion::query()
                    ->where('id_periodo_academico', (int) $validated['id_periodo_academico'])
                    ->where('id_carrera', (int) $validated['id_carrera'])
                    ->where('id_materia', $idMateria)
                    ->where('id_seccion', (int) $validated['id_seccion'])
                    ->first();

                if ($existente) {
                    if ($existente->estatus) {
                        $omitidas++;
                    } else {
                        $existente->update([
                            'id_usuario' => $idProfesor,
                            'estatus' => true,
                        ]);
                        $reactivadas++;
                    }
                } else {
                    ProfesorSeccion::create([
                        'id_periodo_academico' => (int) $validated['id_periodo_academico'],
                        'id_carrera' => (int) $validated['id_carrera'],
                        'id_materia' => $idMateria,
                        'id_seccion' => (int) $validated['id_seccion'],
                        'id_usuario' => $idProfesor,
                        'estatus' => true,
                    ]);
                    $creadas++;
                }
            }

            return [
                'creadas' => $creadas,
                'omitidas' => $omitidas,
                'reactivadas' => $reactivadas,
            ];
        });

        $totalAsignadas = $resultado['creadas'] + $resultado['reactivadas'];
        $mensaje = "{$totalAsignadas} materia(s) asignada(s) a la sección"
            .($resultado['omitidas'] > 0 ? " ({$resultado['omitidas']} omitida(s) por ya estar asignada(s))." : '.');

        return response()->json([
            'status' => 'ok',
            'message' => $mensaje,
            'creadas' => $resultado['creadas'],
            'reactivadas' => $resultado['reactivadas'],
            'omitidas' => $resultado['omitidas'],
        ], 201);
    }

    public function guardarOfertaSeccion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_periodo_academico' => ['required', 'integer', 'exists:periodo_academicos,id'],
            'id_carrera' => ['required', 'integer', 'exists:carreras,id'],
            'id_materia' => ['required', 'integer', 'exists:materias,id'],
            'id_seccion' => ['required', 'integer', 'exists:secciones,id'],
            'id_usuario' => ['required', 'integer', 'exists:usuarios,id'],
        ]);

        $existente = ProfesorSeccion::query()
            ->where('id_periodo_academico', $validated['id_periodo_academico'])
            ->where('id_carrera', $validated['id_carrera'])
            ->where('id_materia', $validated['id_materia'])
            ->where('id_seccion', $validated['id_seccion'])
            ->first();

        if ($existente) {
            if ($existente->estatus && (int) $existente->id_usuario === (int) $validated['id_usuario']) {
                throw ValidationException::withMessages([
                    'id_seccion' => 'Ya existe una oferta activa con esa combinación de período, carrera, materia y sección.',
                ]);
            }

            $existente->update([
                'id_usuario' => $validated['id_usuario'],
                'estatus' => true,
            ]);
            $oferta = $existente;
        } else {
            $oferta = ProfesorSeccion::create([
                'id_periodo_academico' => $validated['id_periodo_academico'],
                'id_carrera' => $validated['id_carrera'],
                'id_materia' => $validated['id_materia'],
                'id_seccion' => $validated['id_seccion'],
                'id_usuario' => $validated['id_usuario'],
                'estatus' => true,
            ]);
        }

        return response()->json([
            'status' => 'ok',
            'message' => 'Sección ofertada correctamente.',
            'data' => $oferta->fresh(['usuario', 'materia', 'seccione', 'carrera', 'periodo_academico']),
        ], 201);
    }

    public function desactivarOfertaSeccion(int $id): JsonResponse
    {
        $oferta = ProfesorSeccion::findOrFail($id);
        $oferta->update(['estatus' => false]);

        return response()->json([
            'status' => 'ok',
            'message' => 'Oferta de sección desactivada correctamente.',
        ], 200);
    }
}