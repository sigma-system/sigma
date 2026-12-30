<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\StorePrelacionRequest;
use App\Http\Requests\Academico\UpdatePrelacionRequest;
use App\Http\Resources\PrelacionResource;
use App\Services\Academico\PrelacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrelacionController extends Controller
{
    public function __construct(
        protected PrelacionService $prelacionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $idCarrera = $request->filled('id_carrera') ? $request->integer('id_carrera') : null;

        return $this->respuestaOk(
            PrelacionResource::collection($this->prelacionService->listarActivas($idCarrera))
        );
    }

    public function inhabilitadas(Request $request): JsonResponse
    {
        $idCarrera = $request->filled('id_carrera') ? $request->integer('id_carrera') : null;

        return $this->respuestaOk(
            PrelacionResource::collection($this->prelacionService->listarInhabilitadas($idCarrera))
        );
    }

    public function store(StorePrelacionRequest $request): JsonResponse
    {
        $prelacion = $this->prelacionService->crear($request->validated());

        return $this->respuestaOk(
            new PrelacionResource($prelacion),
            'Prelación registrada correctamente.',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(new PrelacionResource($this->prelacionService->obtener($id))),
            'Prelación no encontrada.'
        );
    }

    public function update(UpdatePrelacionRequest $request, int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new PrelacionResource($this->prelacionService->actualizar($id, $request->validated())),
                'Prelación actualizada correctamente.'
            ),
            'Prelación no encontrada.'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new PrelacionResource($this->prelacionService->desactivar($id)),
                'Prelación desactivada correctamente.'
            ),
            'Prelación no encontrada.'
        );
    }

    public function verPorCarrera(int $idCarrera): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk($this->prelacionService->verPorCarrera($idCarrera)),
            'Carrera no encontrada.'
        );
    }
}
