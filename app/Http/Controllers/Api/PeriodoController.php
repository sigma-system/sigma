<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\StorePeriodoRequest;
use App\Http\Requests\Academico\UpdatePeriodoRequest;
use App\Http\Resources\PeriodoResource;
use App\Services\Seguridad\PeriodoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PeriodoController extends Controller
{
    public function __construct(
        protected PeriodoService $periodoService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $actualId = $this->periodoService->obtenerPeriodoActualId();
        $periodos = $this->periodoService->listar()
            ->map(fn ($p) => (new PeriodoResource($p, $actualId))->resolve($request))
            ->values();

        return response()->json([
            'periodos' => $periodos,
            'periodoActualId' => $actualId,
        ], 200);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $actualId = $this->periodoService->obtenerPeriodoActualId();

        return response()->json([
            'periodo' => (new PeriodoResource($this->periodoService->obtener($id), $actualId))->resolve($request),
        ], 200);
    }

    public function store(StorePeriodoRequest $request): JsonResponse
    {
        $periodo = $this->periodoService->crear($request->validated());
        $actualId = $this->periodoService->obtenerPeriodoActualId();

        return response()->json([
            'message' => 'Período académico creado correctamente.',
            'periodo' => (new PeriodoResource($periodo, $actualId))->resolve($request),
        ], 201);
    }

    public function update(UpdatePeriodoRequest $request, int $id): JsonResponse
    {
        $periodo = $this->periodoService->actualizar($id, $request->validated());
        $actualId = $this->periodoService->obtenerPeriodoActualId();

        return response()->json([
            'message' => 'Período académico actualizado correctamente.',
            'periodo' => (new PeriodoResource($periodo, $actualId))->resolve($request),
        ], 200);
    }

    public function activar(Request $request, int $id): JsonResponse
    {
        $periodo = $this->periodoService->activar($id);
        $actualId = $this->periodoService->obtenerPeriodoActualId();

        return response()->json([
            'message' => 'Período académico activado correctamente.',
            'periodo' => (new PeriodoResource($periodo, $actualId))->resolve($request),
        ], 200);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $periodo = $this->periodoService->desactivar($id);
        $actualId = $this->periodoService->obtenerPeriodoActualId();

        return response()->json([
            'message' => 'Período académico desactivado correctamente.',
            'periodo' => (new PeriodoResource($periodo, $actualId))->resolve($request),
        ], 200);
    }
}
