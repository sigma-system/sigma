<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignBatchPensumRequest;
use App\Http\Requests\DuplicatePensumRequest;
use App\Http\Requests\StoreCarreraRequest;
use App\Http\Requests\StoreMateriaRequest;
use App\Http\Requests\StorePrelacionRequest;
use App\Http\Requests\UpdateCarreraRequest;
use App\Http\Requests\UpdateMateriaRequest;
use App\Http\Requests\UpdatePensumRequest;
use App\Http\Requests\UpdatePrelacionRequest;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\Pensum;
use App\Models\Prelacione;
use App\Models\Semestre;
use App\Models\TipoMaterium;
use App\Models\Usuario;
use App\Services\CarreraService;
use App\Services\MateriaService;
use App\Services\PensumService;
use App\Services\PrelacionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AcademicoPruebaController extends Controller
{
    public function __construct(
        protected CarreraService $carreraService,
        protected MateriaService $materiaService,
        protected PensumService $pensumService,
        protected PrelacionService $prelacionService
    ) {}

    public function inicio(): View
    {
        return view('prueba.inicio', [
            'modulos' => [
                ['modulo' => 'Carreras y Resumen', 'ruta' => route('prueba.carreras'), 'registros' => Carrera::where('estatus', true)->count()],
                ['modulo' => 'Materias y Tipos', 'ruta' => route('prueba.materias'), 'registros' => Materia::where('estatus', true)->count()],
                ['modulo' => 'Pensum', 'ruta' => route('prueba.pensum'), 'registros' => Pensum::where('estatus', true)->count()],
                ['modulo' => 'Prelaciones y Requisitos', 'ruta' => route('prueba.prelaciones'), 'registros' => Prelacione::where('estatus', true)->count()],
            ],
        ]);
    }

    public function carreras(Request $request): View
    {
        $carrerasSelect = Carrera::where('estatus', true)->orderBy('codigo')->get(['id', 'codigo', 'nombre']);
        $verInhabilitadas = $request->query('estado') === 'inhabilitadas';
        $idResumen = $request->integer('resumen_carrera', (int) ($carrerasSelect->first()?->id ?? 0));

        $errorAmigable = null;
        $resumen = null;
        if ($idResumen > 0) {
            try {
                $resumen = $this->carreraService->resumenAcademico($idResumen);
            } catch (ModelNotFoundException) {
                $errorAmigable = 'Carrera no encontrada para el resumen.';
            }
        }

        $carreraVer = $this->buscarRegistroOpcional(
            $request,
            'ver',
            fn (int $id): array => [
                'modelo' => $this->carreraService->obtener($id),
                'resumen' => $this->carreraService->resumenAcademico($id),
            ],
            'Carrera no encontrada.',
            $errorAmigable
        );

        $carreraEditar = $this->buscarRegistroOpcional(
            $request,
            'editar',
            fn (int $id): Carrera => $this->carreraService->obtener($id),
            'Carrera no encontrada para editar.',
            $errorAmigable
        );

        return view('prueba.carreras', [
            'carrerasSelect' => $carrerasSelect,
            'verInhabilitadas' => $verInhabilitadas,
            'carrerasLista' => $verInhabilitadas ? $this->carreraService->listarInhabilitadas() : $this->carreraService->listarActivas(),
            'resumen' => $resumen,
            'idResumen' => $idResumen,
            'carreraVer' => $carreraVer,
            'carreraEditar' => $carreraEditar,
            'errorAmigable' => $errorAmigable,
        ]);
    }

    public function materias(Request $request): View
    {
        $verInhabilitadas = $request->query('estado') === 'inhabilitadas';
        $errorAmigable = null;
        $busquedaMateria = null;

        if ($request->filled('codigo_buscar')) {
            $busquedaMateria = $this->materiaService->buscarPorCodigo((string) $request->query('codigo_buscar'));
            if (! $busquedaMateria) {
                $errorAmigable = 'Materia no encontrada para el código indicado.';
            }
        }

        $materiaVer = $this->buscarRegistroOpcional(
            $request,
            'ver',
            fn (int $id): Materia => $this->materiaService->obtener($id)->load([
                'pensums' => fn ($query) => $query->where('estatus', true)->with(['carrera', 'semestre']),
            ]),
            'Materia no encontrada.',
            $errorAmigable
        );

        $materiaEditar = $this->buscarRegistroOpcional(
            $request,
            'editar',
            fn (int $id): Materia => $this->materiaService->obtener($id),
            'Materia no encontrada para editar.',
            $errorAmigable
        );

        $materiasLista = Materia::with('tipo_materium')
            ->where('estatus', ! $verInhabilitadas)
            ->orderBy('codigo')
            ->simplePaginate(15)
            ->withQueryString();

        return view('prueba.materias', [
            'verInhabilitadas' => $verInhabilitadas,
            'materiasLista' => $materiasLista,
            'tiposLista' => $this->materiaService->tiposMateria(),
            'tiposSelect' => TipoMaterium::where('estatus', true)->orderBy('id')->get(['id', 'nombre']),
            'busquedaMateria' => $busquedaMateria,
            'materiaVer' => $materiaVer,
            'materiaEditar' => $materiaEditar,
            'errorAmigable' => $errorAmigable,
        ]);
    }

    public function pensum(Request $request): View
    {
        $carrerasSelect = Carrera::where('estatus', true)->orderBy('codigo')->get(['id', 'codigo', 'nombre']);
        $idCarrera = $request->integer('carrera', (int) ($carrerasSelect->first()?->id ?? 0));
        $verInhabilitados = $request->query('estado') === 'inhabilitados';

        $errorAmigable = null;
        $pensum = null;

        if (! $verInhabilitados && $idCarrera > 0) {
            try {
                $pensum = $this->pensumService->verPorCarrera($idCarrera);
            } catch (ModelNotFoundException) {
                $errorAmigable = 'Carrera no encontrada para el pensum.';
            }
        }

        $inhabilitados = $verInhabilitados
            ? Pensum::with(['carrera', 'semestre', 'materia.tipo_materium'])
                ->where('estatus', false)
                ->when($idCarrera > 0, fn ($query) => $query->where('id_carrera', $idCarrera))
                ->orderBy('id_carrera')
                ->simplePaginate(15)
                ->withQueryString()
            : null;

        $registrosCarrera = $idCarrera > 0
            ? Pensum::with(['semestre', 'materia'])
                ->where('id_carrera', $idCarrera)
                ->where('estatus', true)
                ->get()
            : collect();

        $pensumIdsPorCodigo = $registrosCarrera
            ->filter(fn (Pensum $item): bool => $item->materia !== null)
            ->mapWithKeys(fn (Pensum $item): array => [$item->materia->codigo => $item->id])
            ->all();

        $asignadasCarrera = $registrosCarrera
            ->mapWithKeys(fn (Pensum $item): array => [
                $item->id_materia => $item->semestre?->nombre ?? 'Asignada',
            ])
            ->all();

        $materiasSelect = Materia::with('tipo_materium')
            ->where('estatus', true)
            ->orderBy('codigo')
            ->get(['id', 'codigo', 'nombre', 'unidades_creditos', 'id_tipo_materia']);

        $pensumVer = $this->buscarRegistroOpcional(
            $request,
            'ver',
            function (int $id): array {
                $modelo = $this->pensumService->obtener($id);
                $prelaciones = Prelacione::with('materiaPreladora')
                    ->where('id_carrera', $modelo->id_carrera)
                    ->where('id_materia_prelada', $modelo->id_materia)
                    ->where('estatus', true)
                    ->get();

                return [
                    'modelo' => $modelo,
                    'prelaciones' => $prelaciones,
                ];
            },
            'Registro de pensum no encontrado.',
            $errorAmigable
        );

        $pensumEditar = $this->buscarRegistroOpcional(
            $request,
            'editar',
            fn (int $id): Pensum => $this->pensumService->obtener($id),
            'Registro de pensum no encontrado para editar.',
            $errorAmigable
        );

        return view('prueba.pensum', [
            'carrerasSelect' => $carrerasSelect,
            'carreraActual' => $carrerasSelect->firstWhere('id', $idCarrera),
            'semestresSelect' => Semestre::where('estatus', true)->orderBy('id')->get(['id', 'nombre']),
            'materiasSelect' => $materiasSelect,
            'asignadasCarrera' => $asignadasCarrera,
            'idCarrera' => $idCarrera,
            'pensumIdsPorCodigo' => $pensumIdsPorCodigo,
            'pensum' => $pensum,
            'verInhabilitados' => $verInhabilitados,
            'inhabilitados' => $inhabilitados,
            'pensumVer' => $pensumVer,
            'pensumEditar' => $pensumEditar,
            'errorAmigable' => $errorAmigable,
        ]);
    }

    public function prelaciones(Request $request): View
    {
        $carrerasSelect = Carrera::where('estatus', true)->orderBy('codigo')->get(['id', 'codigo', 'nombre']);
        $estudiantesSelect = Usuario::where('estatus', true)->orderBy('id')->get(['id', 'nombres', 'apellidos', 'cedula']);

        $idCarrera = $request->integer('carrera', (int) ($carrerasSelect->first()?->id ?? 0));
        $verInhabilitadas = $request->query('estado') === 'inhabilitadas';

        $errorAmigable = null;
        $prelaciones = null;
        $resultadoRequisitos = null;

        if (! $verInhabilitadas && $idCarrera > 0) {
            try {
                $prelaciones = $this->prelacionService->verPorCarrera($idCarrera);
            } catch (ModelNotFoundException) {
                $errorAmigable = 'Carrera no encontrada para prelaciones.';
            }
        }

        if ($request->filled(['req_usuario', 'req_carrera', 'req_materia'])) {
            $cumple = $this->prelacionService->verificarRequisitosEstudiante(
                $request->integer('req_usuario'),
                $request->integer('req_carrera'),
                $request->integer('req_materia')
            );

            $resultadoRequisitos = [
                'estudiante' => Usuario::where('id', $request->integer('req_usuario'))->value('cedula'),
                'carrera' => Carrera::where('id', $request->integer('req_carrera'))->value('codigo'),
                'materia' => Materia::where('id', $request->integer('req_materia'))->value('codigo'),
                'resultado' => $cumple ? 'TRUE (Cumple)' : 'FALSE (No cumple)',
            ];
        }

        $inhabilitadasLista = $verInhabilitadas
            ? $this->prelacionService->listarInhabilitadas($idCarrera > 0 ? $idCarrera : null)
            : collect();

        $prelacionIdsPorPar = (! $verInhabilitadas && $idCarrera > 0)
            ? Prelacione::with(['materiaPreladora', 'materiaPrelada'])
                ->where('id_carrera', $idCarrera)
                ->where('estatus', true)
                ->get()
                ->filter(fn (Prelacione $item): bool => $item->materiaPreladora !== null && $item->materiaPrelada !== null)
                ->mapWithKeys(fn (Prelacione $item): array => [
                    "{$item->materiaPreladora->codigo}|{$item->materiaPrelada->codigo}" => $item->id,
                ])
                ->all()
            : [];

        $prelacionVer = $this->buscarRegistroOpcional(
            $request,
            'ver',
            function (int $id): array {
                $modelo = $this->prelacionService->obtener($id);

                $semestresPorMateria = Pensum::with('semestre')
                    ->where('id_carrera', $modelo->id_carrera)
                    ->whereIn('id_materia', [$modelo->id_materia_preladora, $modelo->id_materia_prelada])
                    ->where('estatus', true)
                    ->get()
                    ->mapWithKeys(fn (Pensum $p): array => [$p->id_materia => $p->semestre?->nombre ?? 'Sin semestre']);

                return [
                    'modelo' => $modelo,
                    'semestrePreladora' => $semestresPorMateria->get($modelo->id_materia_preladora, 'Sin asignar'),
                    'semestrePrelada' => $semestresPorMateria->get($modelo->id_materia_prelada, 'Sin asignar'),
                ];
            },
            'Prelación no encontrada.',
            $errorAmigable
        );

        $prelacionEditar = $this->buscarRegistroOpcional(
            $request,
            'editar',
            fn (int $id): Prelacione => $this->prelacionService->obtener($id),
            'Prelación no encontrada para editar.',
            $errorAmigable
        );

        $idCarreraMaterias = $prelacionEditar?->id_carrera ?? $idCarrera;
        $materiasCarrera = $idCarreraMaterias > 0
            ? $this->obtenerMateriasDeCarrera($idCarreraMaterias)
            : collect();

        return view('prueba.prelaciones', [
            'carrerasSelect' => $carrerasSelect,
            'carreraActual' => $carrerasSelect->firstWhere('id', $idCarrera),
            'materiasCarrera' => $materiasCarrera,
            'estudiantesSelect' => $estudiantesSelect,
            'idCarrera' => $idCarrera,
            'verInhabilitadas' => $verInhabilitadas,
            'prelaciones' => $prelaciones,
            'inhabilitadasLista' => $inhabilitadasLista,
            'prelacionIdsPorPar' => $prelacionIdsPorPar,
            'resultadoRequisitos' => $resultadoRequisitos,
            'prelacionVer' => $prelacionVer,
            'prelacionEditar' => $prelacionEditar,
            'errorAmigable' => $errorAmigable,
        ]);
    }

    public function guardarCarrera(StoreCarreraRequest $request): RedirectResponse
    {
        $this->carreraService->crear($request->validated());

        return back()->with('exito', 'Carrera registrada correctamente.');
    }

    public function actualizarCarrera(UpdateCarreraRequest $request, int $carrera): RedirectResponse
    {
        return $this->ejecutarRedireccion(
            function () use ($request, $carrera): RedirectResponse {
                $this->carreraService->actualizar($carrera, $request->validated());

                return redirect()->route('prueba.carreras')->with('exito', 'Carrera actualizada correctamente.');
            },
            'prueba.carreras',
            'Carrera no encontrada.'
        );
    }

    public function inhabilitarCarrera(int $carrera): RedirectResponse
    {
        return $this->cambiarEstatusRegistro(
            fn () => $this->carreraService->desactivar($carrera),
            'Carrera inhabilitada correctamente.',
            'Carrera no encontrada.'
        );
    }

    public function habilitarCarrera(int $carrera): RedirectResponse
    {
        return $this->cambiarEstatusRegistro(
            fn () => $this->carreraService->actualizar($carrera, ['estatus' => true]),
            'Carrera habilitada correctamente.',
            'Carrera no encontrada.'
        );
    }

    public function guardarMateria(StoreMateriaRequest $request): RedirectResponse
    {
        $this->materiaService->crear($request->validated());

        return back()->with('exito', 'Materia registrada correctamente.');
    }

    public function actualizarMateria(UpdateMateriaRequest $request, int $materia): RedirectResponse
    {
        return $this->ejecutarRedireccion(
            function () use ($request, $materia): RedirectResponse {
                $this->materiaService->actualizar($materia, $request->validated());

                return redirect()->route('prueba.materias')->with('exito', 'Materia actualizada correctamente.');
            },
            'prueba.materias',
            'Materia no encontrada.'
        );
    }

    public function inhabilitarMateria(int $materia): RedirectResponse
    {
        return $this->cambiarEstatusRegistro(
            fn () => $this->materiaService->desactivar($materia),
            'Materia inhabilitada correctamente.',
            'Materia no encontrada.'
        );
    }

    public function habilitarMateria(int $materia): RedirectResponse
    {
        return $this->cambiarEstatusRegistro(
            fn () => $this->materiaService->actualizar($materia, ['estatus' => true]),
            'Materia habilitada correctamente.',
            'Materia no encontrada.'
        );
    }

    public function asignarLotePensum(AssignBatchPensumRequest $request): RedirectResponse
    {
        $asignadas = $this->pensumService->asignarLoteMaterias($request->validated());

        return redirect()
            ->route('prueba.pensum', ['carrera' => $request->integer('id_carrera')])
            ->with('exito', "Lote asignado: {$asignadas->count()} materias.");
    }

    public function clonarPensum(DuplicatePensumRequest $request): RedirectResponse
    {
        $resumen = $this->pensumService->clonarPensum($request->validated());

        return redirect()
            ->route('prueba.pensum', ['carrera' => $request->integer('id_carrera_destino')])
            ->with(
                'exito',
                "Pensum clonado: {$resumen['materias_copiadas']} materias copiadas, {$resumen['prelaciones_copiadas']} prelaciones."
            );
    }

    public function actualizarPensum(UpdatePensumRequest $request, int $pensum): RedirectResponse
    {
        return $this->ejecutarRedireccion(
            function () use ($request, $pensum): RedirectResponse {
                $actualizado = $this->pensumService->actualizar($pensum, $request->validated());

                return redirect()
                    ->route('prueba.pensum', ['carrera' => $actualizado->id_carrera])
                    ->with('exito', 'Registro de pensum actualizado correctamente.');
            },
            'prueba.pensum',
            'Registro de pensum no encontrado.'
        );
    }

    public function desasignarPensum(int $pensum): RedirectResponse
    {
        return $this->ejecutarRedireccion(
            function () use ($pensum): RedirectResponse {
                $idCarrera = $this->pensumService->desasignar($pensum);

                return redirect()
                    ->route('prueba.pensum', ['carrera' => $idCarrera])
                    ->with('exito', 'Materia desasignada del pensum correctamente.');
            },
            'prueba.pensum',
            'Registro de pensum no encontrado.'
        );
    }

    public function inhabilitarPensum(int $pensum): RedirectResponse
    {
        return $this->cambiarEstatusRegistro(
            fn () => $this->pensumService->desactivar($pensum),
            'Registro de pensum inhabilitado correctamente.',
            'Registro de pensum no encontrado.'
        );
    }

    public function habilitarPensum(int $pensum): RedirectResponse
    {
        return $this->cambiarEstatusRegistro(
            fn () => $this->pensumService->actualizar($pensum, ['estatus' => true]),
            'Registro de pensum habilitado correctamente.',
            'Registro de pensum no encontrado.'
        );
    }

    public function guardarPrelacion(StorePrelacionRequest $request): RedirectResponse
    {
        $this->prelacionService->crear($request->validated());

        return redirect()
            ->route('prueba.prelaciones', ['carrera' => $request->integer('id_carrera')])
            ->with('exito', 'Prelación registrada correctamente.');
    }

    public function actualizarPrelacion(UpdatePrelacionRequest $request, int $prelacion): RedirectResponse
    {
        return $this->ejecutarRedireccion(
            function () use ($request, $prelacion): RedirectResponse {
                $actualizada = $this->prelacionService->actualizar($prelacion, $request->validated());

                return redirect()
                    ->route('prueba.prelaciones', ['carrera' => $actualizada->id_carrera])
                    ->with('exito', 'Prelación actualizada correctamente.');
            },
            'prueba.prelaciones',
            'Prelación no encontrada.'
        );
    }

    public function inhabilitarPrelacion(int $prelacion): RedirectResponse
    {
        return $this->cambiarEstatusRegistro(
            fn () => $this->prelacionService->desactivar($prelacion),
            'Prelación inhabilitada correctamente.',
            'Prelación no encontrada.'
        );
    }

    public function habilitarPrelacion(int $prelacion): RedirectResponse
    {
        return $this->cambiarEstatusRegistro(
            fn () => $this->prelacionService->actualizar($prelacion, ['estatus' => true]),
            'Prelación habilitada correctamente.',
            'Prelación no encontrada.'
        );
    }

    protected function obtenerMateriasDeCarrera(int $idCarrera): Collection
    {
        return Pensum::with(['semestre', 'materia'])
            ->where('id_carrera', $idCarrera)
            ->where('estatus', true)
            ->whereHas('materia', fn ($query) => $query->where('estatus', true))
            ->orderBy('id_semestre')
            ->get()
            ->sortBy(fn (Pensum $item): string => sprintf('%05d-%s', $item->id_semestre, $item->materia->codigo))
            ->values();
    }

    protected function buscarRegistroOpcional(
        Request $request,
        string $parametro,
        callable $buscador,
        string $mensajeError,
        ?string &$errorAmigable
    ): mixed {
        if (! $request->filled($parametro)) {
            return null;
        }

        try {
            return $buscador($request->integer($parametro));
        } catch (ModelNotFoundException) {
            $errorAmigable = $mensajeError;

            return null;
        }
    }

    protected function cambiarEstatusRegistro(
        callable $operacion,
        string $mensajeExito,
        string $mensajeNoEncontrado
    ): RedirectResponse {
        try {
            $operacion();
        } catch (ModelNotFoundException) {
            return back()->with('errorAmigable', $mensajeNoEncontrado);
        }

        return back()->with('exito', $mensajeExito);
    }

    protected function ejecutarRedireccion(
        callable $operacion,
        string $rutaFallo,
        string $mensajeNoEncontrado
    ): RedirectResponse {
        try {
            return $operacion();
        } catch (ModelNotFoundException) {
            return redirect()->route($rutaFallo)->with('errorAmigable', $mensajeNoEncontrado);
        }
    }
}
