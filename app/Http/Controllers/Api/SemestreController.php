<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\StoreSemestreRequest;
use App\Http\Requests\Academico\UpdateSemestreRequest;
use App\Http\Resources\SemestreResource;
use App\Services\Academico\SemestreService;
use Illuminate\Http\JsonResponse;

class SemestreController extends Controller
{
    public function __construct(
        protected SemestreService $semestreService
    ) {}

    public function index(): JsonResponse
    {
        return $this->respuestaOk(
            SemestreResource::collection($this->semestreService->listarActivos())
        );
    }

    public function inhabilitados(): JsonResponse
    {
        return $this->respuestaOk(
            SemestreResource::collection($this->semestreService->listarInhabilitados())
        );
    }

    public function store(StoreSemestreRequest $request): JsonResponse
    {
        $semestre = $this->semestreService->crear($request->validated());

        return $this->respuestaOk(
            new SemestreResource($semestre),
            'Semestre registrado correctamente.',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(new SemestreResource($this->semestreService->obtener($id))),
            'Semestre no encontrado.'
        );
    }

    public function update(UpdateSemestreRequest $request, int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new SemestreResource($this->semestreService->actualizar($id, $request->validated())),
                'Semestre actualizado correctamente.'
            ),
            'Semestre no encontrado.'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new SemestreResource($this->semestreService->desactivar($id)),
                'Semestre desactivado correctamente.'
            ),
            'Semestre no encontrado.'
        );
    }
}
