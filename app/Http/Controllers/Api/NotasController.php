<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\StoreNotasRequest;
use App\Services\Academico\NotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotasController extends Controller
{
    public function __construct(
        protected NotaService $notaService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $resultado = $this->notaService->obtenerNotas(
            $request->user()?->id,
            $request->only(['periodo', 'carrera_id', 'materia_id', 'seccion'])
        );

        return response()->json($resultado, 200);
    }

    public function store(StoreNotasRequest $request): JsonResponse
    {
        $total = $this->notaService->guardarNotas(
            $request->user()?->id,
            $request->validated()
        );

        return response()->json([
            'message' => 'Notas guardadas correctamente.',
            'total_guardadas' => $total,
        ], 200);
    }

    public function boletin(Request $request): JsonResponse
    {
        return response()->json(
            $this->notaService->boletin($request->user()?->id, $request->query('periodo')),
            200
        );
    }
}
