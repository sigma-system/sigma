<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\StoreAsistenciaRequest;
use App\Services\Academico\AsistenciaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AsistenciaController extends Controller
{
    public function __construct(
        protected AsistenciaService $asistenciaService
    ) {}

    public function filtros(Request $request): JsonResponse
    {
        return response()->json(
            $this->asistenciaService->filtros(
                $request->user()?->id,
                $request->only(['periodo', 'carrera_id', 'materia_id'])
            ),
            200
        );
    }

    public function index(Request $request): JsonResponse
    {
        $resultado = $this->asistenciaService->obtenerAsistencia(
            $request->user()?->id,
            $request->only(['periodo', 'carrera_id', 'materia_id', 'seccion', 'fecha'])
        );

        return response()->json($resultado, 200);
    }

    public function store(StoreAsistenciaRequest $request): JsonResponse
    {
        $resultado = $this->asistenciaService->guardarAsistencia(
            $request->user()?->id,
            $request->validated()
        );

        return response()->json([
            'message' => 'Asistencia guardada correctamente.',
            'id_clase' => $resultado['id_clase'],
            'total_guardados' => $resultado['total_guardados'],
        ], 200);
    }

    public function reporte(Request $request): JsonResponse
    {
        return response()->json(
            $this->asistenciaService->reporte(
                $request->user()?->id,
                $request->query('periodo'),
                $request->query('carrera_id')
            ),
            200
        );
    }
}
