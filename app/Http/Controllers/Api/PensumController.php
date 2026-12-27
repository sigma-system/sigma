<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignBatchPensumRequest;
use App\Http\Requests\DuplicatePensumRequest;
use App\Http\Requests\StorePensumRequest;
use App\Http\Requests\UpdatePensumRequest;
use App\Http\Resources\PensumResource;
use App\Services\PensumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PensumController extends Controller
{
    public function __construct(
        protected PensumService $pensumService
    ) {}

    public function pensumPorCarrera(int $idCarrera): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => response()->json($this->pensumService->verPorCarreraLegacy($idCarrera)),
            'Carrera no encontrada.'
        );
    }

    public function index(Request $request): JsonResponse
    {
        $idCarrera = $request->filled('id_carrera') ? $request->integer('id_carrera') : null;

        return $this->respuestaOk(
            PensumResource::collection($this->pensumService->listarActivos($idCarrera))
        );
    }

    public function inhabilitados(Request $request): JsonResponse
    {
        $idCarrera = $request->filled('id_carrera') ? $request->integer('id_carrera') : null;

        return $this->respuestaOk(
            PensumResource::collection($this->pensumService->listarInhabilitados($idCarrera))
        );
    }

    public function store(StorePensumRequest $request): JsonResponse
    {
        $pensum = $this->pensumService->crear($request->validated());

        return $this->respuestaOk(
            new PensumResource($pensum),
            'Materia asignada al pensum correctamente.',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(new PensumResource($this->pensumService->obtener($id))),
            'Registro de pensum no encontrado.'
        );
    }

    public function update(UpdatePensumRequest $request, int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new PensumResource($this->pensumService->actualizar($id, $request->validated())),
                'Registro de pensum actualizado correctamente.'
            ),
            'Registro de pensum no encontrado.'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new PensumResource($this->pensumService->desactivar($id)),
                'Materia removida del pensum correctamente.'
            ),
            'Registro de pensum no encontrado.'
        );
    }

    public function desasignar(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            function () use ($id): JsonResponse {
                $this->pensumService->desasignar($id);

                return $this->respuestaOk(null, 'Materia desasignada del pensum correctamente.');
            },
            'Registro de pensum no encontrado.'
        );
    }

    public function verPorCarrera(int $idCarrera): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk($this->pensumService->verPorCarrera($idCarrera)),
            'Carrera no encontrada.'
        );
    }

    public function asignarLoteMaterias(AssignBatchPensumRequest $request): JsonResponse
    {
        $asignadas = $this->pensumService->asignarLoteMaterias($request->validated());

        return response()->json([
            'status' => 'ok',
            'message' => 'Materias asignadas al pensum correctamente.',
            'total_asignadas' => $asignadas->count(),
            'data' => PensumResource::collection($asignadas),
        ], 201);
    }

    public function clonarPensum(DuplicatePensumRequest $request): JsonResponse
    {
        $resumen = $this->pensumService->clonarPensum($request->validated());

        return $this->respuestaOk(
            $resumen,
            'Pensum clonado correctamente.',
            201
        );
    }
}
