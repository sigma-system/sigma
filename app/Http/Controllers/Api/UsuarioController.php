<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seguridad\StoreUsuarioRequest;
use App\Http\Requests\Seguridad\UpdateUsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Services\Seguridad\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    public function __construct(
        protected UsuarioService $usuarioService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $usuarios = $this->usuarioService->listar($request->only(['q', 'rol', 'estatus']));

        return response()->json([
            'usuarios' => UsuarioResource::collection($usuarios)->resolve($request),
        ], 200);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json([
            'usuario' => (new UsuarioResource($this->usuarioService->obtener($id)))->resolve($request),
        ], 200);
    }

    public function store(StoreUsuarioRequest $request): JsonResponse
    {
        $usuario = $this->usuarioService->crear($request->validated());

        return response()->json([
            'message' => 'Usuario creado correctamente.',
            'usuario' => (new UsuarioResource($usuario))->resolve($request),
        ], 201);
    }

    public function update(UpdateUsuarioRequest $request, int $id): JsonResponse
    {
        $usuario = $this->usuarioService->actualizar($id, $request->validated(), $request->user()?->id);

        return response()->json([
            'message' => 'Usuario actualizado correctamente.',
            'usuario' => (new UsuarioResource($usuario))->resolve($request),
        ], 200);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $usuario = $this->usuarioService->desactivar($id, $request->user()?->id);

        return response()->json([
            'message' => 'Usuario desactivado correctamente.',
            'usuario' => (new UsuarioResource($usuario))->resolve($request),
        ], 200);
    }
}
