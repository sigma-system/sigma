<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

abstract class Controller
{
    protected function respuestaOk(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        $payload = ['status' => 'ok'];

        if ($message !== null) {
            $payload['message'] = $message;
        }

        if ($data !== null) {
            $payload['data'] = $data;
        }

        return response()->json($payload, $status);
    }

    protected function respuestaNoEncontrado(string $message): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
            'data' => null,
        ], 404);
    }

    protected function ejecutarAccion(callable $accion, string $mensajeNoEncontrado): JsonResponse
    {
        try {
            return $accion();
        } catch (ModelNotFoundException) {
            return $this->respuestaNoEncontrado($mensajeNoEncontrado);
        }
    }
}
