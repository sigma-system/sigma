<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\StoreCarreraRequest;
use App\Http\Requests\Academico\UpdateCarreraRequest;
use App\Http\Resources\CarreraResource;
use App\Services\Academico\CarreraService;
use Illuminate\Http\JsonResponse;

class CarreraController extends Controller
{
    public function __construct(
        protected CarreraService $carreraService
    ) {}

    public function index(): JsonResponse
    {
        return $this->respuestaOk(
            CarreraResource::collection($this->carreraService->listarActivas())
        );
    }

    public function inhabilitadas(): JsonResponse
    {
        return $this->respuestaOk(
            CarreraResource::collection($this->carreraService->listarInhabilitadas())
        );
    }

    public function store(StoreCarreraRequest $request): JsonResponse
    {
        $carrera = $this->carreraService->crear($request->validated());

        return $this->respuestaOk(
            new CarreraResource($carrera),
            'Carrera registrada correctamente.',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(new CarreraResource($this->carreraService->obtener($id))),
            'Carrera no encontrada.'
        );
    }

    public function update(UpdateCarreraRequest $request, int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new CarreraResource($this->carreraService->actualizar($id, $request->validated())),
                'Carrera actualizada correctamente.'
            ),
            'Carrera no encontrada.'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new CarreraResource($this->carreraService->desactivar($id)),
                'Carrera desactivada correctamente.'
            ),
            'Carrera no encontrada.'
        );
    }

    public function resumenAcademico(int $idCarrera): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk($this->carreraService->resumenAcademico($idCarrera)),
            'Carrera no encontrada.'
        );
    }
}
