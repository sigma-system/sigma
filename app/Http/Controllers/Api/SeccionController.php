<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\StoreSeccionRequest;
use App\Http\Requests\Academico\UpdateSeccionRequest;
use App\Http\Resources\SeccionResource;
use App\Services\Academico\SeccionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SeccionController extends Controller
{
    public function __construct(
        protected SeccionService $seccionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $secciones = $this->seccionService->listar($request->only(['q', 'estatus']));

        return response()->json([
            'status' => 'ok',
            'secciones' => SeccionResource::collection($secciones)->resolve($request),
        ], 200);
    }

    public function store(StoreSeccionRequest $request): JsonResponse
    {
        $seccion = $this->seccionService->crear($request->validated());

        return response()->json([
            'status' => 'ok',
            'message' => 'Sección creada correctamente.',
            'seccion' => (new SeccionResource($seccion))->resolve($request),
        ], 201);
    }

    public function update(UpdateSeccionRequest $request, int $id): JsonResponse
    {
        $seccion = $this->seccionService->actualizar($id, $request->validated());

        return response()->json([
            'status' => 'ok',
            'message' => 'Sección actualizada correctamente.',
            'seccion' => (new SeccionResource($seccion))->resolve($request),
        ], 200);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $seccion = $this->seccionService->desactivar($id);

        return response()->json([
            'status' => 'ok',
            'message' => 'Sección desactivada correctamente.',
            'seccion' => (new SeccionResource($seccion))->resolve($request),
        ], 200);
    }
}
