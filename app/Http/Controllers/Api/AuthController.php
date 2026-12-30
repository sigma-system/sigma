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
                'message' => 'Usuario o contraseña incorrectos.'
            ], 401);
        }

        if (! $usuario->estatus) {
            return response()->json([
                'message' => 'Este usuario se encuentra inactivo.',
            ], 403);
        }

        $roles = DB::table('usuario_rol')
            ->join('roles', 'usuario_rol.id_rol', '=', 'roles.id')
            ->where('usuario_rol.id_usuarios', $usuario->id)
            ->where('usuario_rol.estatus', true)
            ->pluck('roles.nombre');

        $token = $usuario->createToken('sigma-mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $usuario,
            'roles' => $roles,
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