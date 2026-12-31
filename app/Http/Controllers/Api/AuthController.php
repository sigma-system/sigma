<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
 public function login(Request $request)
    {
        $request->validate([
            'user' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $usuario = User::where('correo', $request->user)
            ->orWhere('cedula', $request->user)
            ->first();

        if (! $usuario || ! Hash::check($request->password, $usuario->clave)) {
            return response()->json([
                'message' => 'Usuario o contraseña incorrectos.',
            ], 401);
        }

        if (! $usuario->estatus) {
            return response()->json([
                'message' => 'Este usuario se encuentra inactivo.',
            ], 403);
        }

        // Roles activos del usuario
        $rolesData = DB::table('usuario_rol')
            ->join('roles', 'usuario_rol.id_rol', '=', 'roles.id')
            ->where('usuario_rol.id_usuarios', $usuario->id)
            ->where('usuario_rol.estatus', true)
            ->where('roles.estatus', true)
            ->select('roles.id', 'roles.nombre')
            ->get();

        $roleIds = $rolesData->pluck('id');

        // Permisos agrupados: { "Administrador": { "Usuarios": ["ver", "crear", ...] } }
        $filasPermisos = DB::table('rol_permisos')
            ->join('roles', 'rol_permisos.id_rol', '=', 'roles.id')
            ->join('modulos', 'rol_permisos.id_modulo', '=', 'modulos.id')
            ->join('permisos', 'rol_permisos.id_permiso', '=', 'permisos.id')
            ->whereIn('rol_permisos.id_rol', $roleIds)
            ->where('rol_permisos.estatus', true)
            ->where('modulos.estatus', true)
            ->where('permisos.estatus', true)
            ->select(
                'roles.nombre as rol',
                'modulos.nombre as modulo',
                'permisos.nombre as permiso'
            )
            ->get();

        $permisosPorRol = [];
        foreach ($filasPermisos as $fila) {
            $rolKey = mb_strtolower(trim($fila->rol));
            $modKey = trim($fila->modulo);
            $permKey = mb_strtolower(trim($fila->permiso));

            $permisosPorRol[$rolKey][$modKey][] = $permKey;
        }

        $token = $usuario->createToken('sigma-mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $usuario,
            'roles' => $rolesData->pluck('nombre')->values(),
            'permisos' => $permisosPorRol,
        ], 200);
    }
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.'
        ], 200);
    }
}