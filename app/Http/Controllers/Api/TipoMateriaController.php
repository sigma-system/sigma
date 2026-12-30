<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\StoreTipoMateriaRequest;
use App\Http\Requests\Academico\UpdateTipoMateriaRequest;
use App\Http\Resources\TipoMateriaResource;
use App\Services\Academico\TipoMateriaService;
use Illuminate\Http\JsonResponse;

class TipoMateriaController extends Controller
{
    public function __construct(
        protected TipoMateriaService $tipoMateriaService
    ) {}

    public function index(): JsonResponse
    {
        return $this->respuestaOk(
            TipoMateriaResource::collection($this->tipoMateriaService->listarActivos())
        );
    }

    public function inhabilitados(): JsonResponse
    {
        return $this->respuestaOk(
            TipoMateriaResource::collection($this->tipoMateriaService->listarInhabilitados())
        );
    }

    public function store(StoreTipoMateriaRequest $request): JsonResponse
    {
        $tipo = $this->tipoMateriaService->crear($request->validated());

        return $this->respuestaOk(
            new TipoMateriaResource($tipo),
            'Tipo de materia registrado correctamente.',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(new TipoMateriaResource($this->tipoMateriaService->obtener($id))),
            'Tipo de materia no encontrado.'
        );
    }

    public function update(UpdateTipoMateriaRequest $request, int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new TipoMateriaResource($this->tipoMateriaService->actualizar($id, $request->validated())),
                'Tipo de materia actualizado correctamente.'
            ),
            'Tipo de materia no encontrado.'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new TipoMateriaResource($this->tipoMateriaService->desactivar($id)),
                'Tipo de materia desactivado correctamente.'
            ),
            'Tipo de materia no encontrado.'
        );
    }
}
