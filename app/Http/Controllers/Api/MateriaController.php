<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\StoreMateriaRequest;
use App\Http\Requests\Academico\UpdateMateriaRequest;
use App\Http\Resources\MateriaResource;
use App\Http\Resources\TipoMateriaResource;
use App\Services\Academico\MateriaService;
use Illuminate\Http\JsonResponse;

class MateriaController extends Controller
{
    public function __construct(
        protected MateriaService $materiaService
    ) {}

    public function index(): JsonResponse
    {
        return $this->respuestaOk(
            MateriaResource::collection($this->materiaService->listarActivas())
        );
    }

    public function inhabilitadas(): JsonResponse
    {
        return $this->respuestaOk(
            MateriaResource::collection($this->materiaService->listarInhabilitadas())
        );
    }

    public function store(StoreMateriaRequest $request): JsonResponse
    {
        $materia = $this->materiaService->crear($request->validated());

        return $this->respuestaOk(
            new MateriaResource($materia),
            'Materia registrada correctamente.',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(new MateriaResource($this->materiaService->obtener($id))),
            'Materia no encontrada.'
        );
    }

    public function update(UpdateMateriaRequest $request, int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new MateriaResource($this->materiaService->actualizar($id, $request->validated())),
                'Materia actualizada correctamente.'
            ),
            'Materia no encontrada.'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->ejecutarAccion(
            fn () => $this->respuestaOk(
                new MateriaResource($this->materiaService->desactivar($id)),
                'Materia desactivada correctamente.'
            ),
            'Materia no encontrada.'
        );
    }

    public function tiposMateria(): JsonResponse
    {
        return $this->respuestaOk(
            TipoMateriaResource::collection($this->materiaService->tiposMateria())
        );
    }

    public function buscarPorCodigo(string $codigo): JsonResponse
    {
        $materia = $this->materiaService->buscarPorCodigo($codigo);

        if (! $materia) {
            return $this->respuestaNoEncontrado('Materia no encontrada para el código indicado.');
        }

        return $this->respuestaOk(new MateriaResource($materia));
    }
}
