<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\AsignarHorarioRequest;
use App\Http\Requests\Academico\UpdateHorarioBloqueRequest;
use App\Services\Horarios\HorarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HorarioController extends Controller
{
    public function __construct(
        protected HorarioService $horarioService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $horarios = $this->horarioService->listarFiltrado($request->only([
            'id_periodo_academico',
            'id_carrera',
            'id_semestre',
            'id_seccion',
            'id_profesor',
        ]));

        return response()->json([
            'ok' => true,
            'data' => $horarios,
        ]);
    }

    public function horarioEstudiante(int $idEstudiante, int $idPeriodo): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => $this->horarioService->buscarHorarioEstudiante($idEstudiante, $idPeriodo),
        ]);
    }

    public function horarioProfesor(int $idProfesor, int $idPeriodo): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => $this->horarioService->buscarHorarioProfesor($idProfesor, $idPeriodo),
        ]);
    }

    public function horarioSeccion(int $idProfesorSeccion): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => $this->horarioService->obtenerHorarioSeccion($idProfesorSeccion),
        ]);
    }

    public function bloquesDisponibles(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => $this->horarioService->obtenerBloquesDisponiblesDiurno(),
        ]);
    }

    public function asignarBloques(AsignarHorarioRequest $request): JsonResponse
    {
        $this->horarioService->asignarBloques(
            (int) $request->validated('id_profesor_seccion'),
            $request->validated('bloques')
        );

        return response()->json([
            'ok' => true,
            'message' => 'Bloques horarios asignados correctamente.',
        ], 201);
    }

    public function actualizarBloque(UpdateHorarioBloqueRequest $request, int $idHorario): JsonResponse
    {
        $horario = $this->horarioService->actualizarBloque($idHorario, $request->validated());

        return response()->json([
            'ok' => true,
            'message' => 'Bloque horario actualizado correctamente.',
            'data' => $horario,
        ]);
    }

    public function eliminarBloque(int $idHorario): JsonResponse
    {
        $eliminado = $this->horarioService->eliminarBloque($idHorario);

        if (! $eliminado) {
            return response()->json([
                'ok' => false,
                'message' => 'El bloque horario no existe o ya fue desactivado.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Bloque horario desactivado correctamente.',
        ]);
    }
}
