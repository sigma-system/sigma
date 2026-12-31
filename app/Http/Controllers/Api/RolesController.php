<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seguridad\StoreRoleRequest;
use App\Http\Requests\Seguridad\SyncPermisosRequest;
use App\Http\Requests\Seguridad\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Services\Seguridad\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RolesController extends Controller
{
    public function __construct(
        protected RoleService $roleService
    ) {}

    public function options(): JsonResponse
    {
        return response()->json([
            'roles' => $this->roleService->opciones(),
        ], 200);
    }

    public function index(Request $request): JsonResponse
    {
        $catalogo = $this->roleService->listarConCatalogo();
        $roles = $catalogo['roles']
            ->map(fn ($role) => (new RoleResource($role, $catalogo['modulos'], $catalogo['actions']))->resolve($request))
            ->values();

        return response()->json([
            'roles' => $roles,
            'modules' => $catalogo['modulos']->pluck('nombre')->map(fn ($n) => trim($n))->values()->all(),
            'actions' => $catalogo['actions'],
        ], 200);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $data = $this->roleService->crear($request->validated());

        return response()->json([
            'message' => 'Rol creado correctamente.',
            'role' => (new RoleResource($data['role'], $data['modulos'], $data['actions']))->resolve($request),
        ], 201);
    }

    public function update(UpdateRoleRequest $request, int $id): JsonResponse
    {
        $data = $this->roleService->actualizar($id, $request->validated());

        return response()->json([
            'message' => 'Rol actualizado correctamente.',
            'role' => (new RoleResource($data['role'], $data['modulos'], $data['actions']))->resolve($request),
        ], 200);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $data = $this->roleService->eliminar($id);

        return response()->json([
            'message' => 'Rol desactivado correctamente.',
            'role' => (new RoleResource($data['role'], $data['modulos'], $data['actions']))->resolve($request),
        ], 200);
    }

    public function syncPermisos(SyncPermisosRequest $request, int $id): JsonResponse
    {
        $data = $this->roleService->sincronizarPermisos($id, $request->validated('permisos'));

        return response()->json([
            'message' => 'Matriz de permisos actualizada correctamente.',
            'role' => (new RoleResource($data['role'], $data['modulos'], $data['actions']))->resolve($request),
        ], 200);
    }
}
