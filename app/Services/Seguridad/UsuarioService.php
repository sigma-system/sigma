<?php

namespace App\Services\Seguridad;

use App\Models\Role;
use App\Models\User;
use App\Models\Usuario;
use App\Services\Concerns\NormalizesEstatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UsuarioService
{
    use NormalizesEstatus;

    public const rolProfesor = 3;

    public const rolEstudiante = 4;

    private function verificarRolUsuario(int $idUsuario, int $idRol): bool
    {
        return DB::table('vw_usuarios_roles')
            ->where('id_usuario', $idUsuario)
            ->where('id_rol', $idRol)
            ->exists();
    }

    public function verificarEstudiante(int $idEstudiante): bool
    {
        return $this->verificarRolUsuario($idEstudiante, self::rolEstudiante);
    }

    public function verificarProfesor(int $idProfesor): bool
    {
        return $this->verificarRolUsuario($idProfesor, self::rolProfesor);
    }

    public function listar(array $filtros = []): Collection
    {
        $query = Usuario::query()
            ->with(['usuario_rols' => fn ($q) => $q->with('role')->orderByDesc('estatus')->orderBy('id')])
            ->orderByDesc('id');

        if ($search = trim((string) ($filtros['q'] ?? ''))) {
            $query->where(function ($sub) use ($search) {
                $like = '%'.$search.'%';
                $sub->where('cedula', 'like', $like)
                    ->orWhere('nombres', 'like', $like)
                    ->orWhere('apellidos', 'like', $like)
                    ->orWhere('correo', 'like', $like);
            });
        }

        if (isset($filtros['estatus']) && $filtros['estatus'] !== '') {
            $estatusBool = $this->parsearEstatus($filtros['estatus']);
            if ($estatusBool !== null) {
                $query->where('estatus', $estatusBool);
            }
        }

        $usuarios = $query->get();

        $rolFiltro = mb_strtolower(trim((string) ($filtros['rol'] ?? '')));
        if ($rolFiltro !== '') {
            $usuarios = $usuarios->filter(function (Usuario $usuario) use ($rolFiltro) {
                return $usuario->usuario_rols
                    ->where('estatus', true)
                    ->contains(function ($ur) use ($rolFiltro) {
                        if (! $ur->role) {
                            return false;
                        }

                        return (is_numeric($rolFiltro) && (int) $ur->role->id === (int) $rolFiltro)
                            || mb_strtolower(trim($ur->role->nombre)) === $rolFiltro;
                    });
            })->values();
        }

        return $usuarios;
    }

    public function obtener(int $id): Usuario
    {
        return Usuario::with(['usuario_rols' => fn ($q) => $q->with('role')->orderByDesc('estatus')->orderBy('id')])
            ->findOrFail($id);
    }

    public function crear(array $validated): Usuario
    {
        $roleIds = array_values(array_unique(array_map('intval', $validated['roles'])));
        $estatus = $this->parsearEstatus($validated['estatus'] ?? true) ?? true;

        $usuario = DB::transaction(function () use ($validated, $roleIds, $estatus) {
            $nuevo = Usuario::create([
                'cedula' => trim($validated['cedula']),
                'nombres' => trim($validated['nombres']),
                'apellidos' => trim((string) ($validated['apellidos'] ?? '')),
                'genero' => $validated['genero'] ?? 'Masculino',
                'fecha_nacimiento' => $validated['fecha_nacimiento'] ?? '2000-01-01',
                'estado' => trim((string) ($validated['estado'] ?? 'N/A')),
                'municipio' => trim((string) ($validated['municipio'] ?? 'N/A')),
                'parroquia' => trim((string) ($validated['parroquia'] ?? 'N/A')),
                'telefono' => trim((string) ($validated['telefono'] ?? 'N/A')),
                'correo' => mb_strtolower(trim($validated['correo'])),
                'clave' => Hash::make($validated['clave']),
                'estatus' => $estatus,
            ]);

            $this->sincronizarRoles($nuevo->id, $roleIds);

            return $nuevo;
        });

        return $this->obtener($usuario->id);
    }

    public function actualizar(int $id, array $validated, ?int $actorId = null): Usuario
    {
        $usuario = Usuario::with('usuario_rols.role')->findOrFail($id);

        $roleIds = null;
        if (array_key_exists('roles', $validated)) {
            $roleIds = array_values(array_unique(array_map('intval', $validated['roles'])));
        }

        $nuevoEstatus = array_key_exists('estatus', $validated)
            ? ($this->parsearEstatus($validated['estatus']) ?? $usuario->estatus)
            : $usuario->estatus;

        $esAdminActual = $this->usuarioEsAdmin($usuario);
        $adminRoleId = Role::whereRaw('LOWER(TRIM(nombre)) = ?', ['administrador'])->value('id');
        $pierdeAdminPorRol = $roleIds !== null && $adminRoleId && ! in_array((int) $adminRoleId, $roleIds, true);
        $pierdeAdminPorEstatus = ! $nuevoEstatus;

        if ($esAdminActual && ($pierdeAdminPorRol || $pierdeAdminPorEstatus)) {
            if ($actorId !== null && $actorId === $usuario->id && $pierdeAdminPorEstatus) {
                throw ValidationException::withMessages(['estatus' => 'No puedes desactivar tu propia cuenta.']);
            }
            if ($this->contarAdminsActivos() <= 1) {
                throw ValidationException::withMessages([
                    'roles' => 'Debe existir al menos un Administrador activo en el sistema.',
                ]);
            }
        }

        DB::transaction(function () use ($usuario, $validated, $roleIds, $nuevoEstatus) {
            $datos = ['estatus' => $nuevoEstatus];

            foreach (['cedula', 'nombres', 'apellidos', 'genero', 'fecha_nacimiento', 'estado', 'municipio', 'parroquia', 'telefono'] as $campo) {
                if (array_key_exists($campo, $validated) && $validated[$campo] !== null) {
                    $datos[$campo] = is_string($validated[$campo]) ? trim($validated[$campo]) : $validated[$campo];
                }
            }

            if (array_key_exists('correo', $validated)) {
                $datos['correo'] = mb_strtolower(trim($validated['correo']));
            }

            if (! empty($validated['clave'])) {
                $datos['clave'] = Hash::make($validated['clave']);
            }

            $usuario->update($datos);

            if ($roleIds !== null) {
                $this->sincronizarRoles($usuario->id, $roleIds);
            }

            if (! $nuevoEstatus) {
                User::find($usuario->id)?->tokens()->delete();
            }
        });

        return $this->obtener($usuario->id);
    }

    public function desactivar(int $id, ?int $actorId = null): Usuario
    {
        $usuario = Usuario::with('usuario_rols.role')->findOrFail($id);

        if ($actorId !== null && $actorId === $usuario->id) {
            throw ValidationException::withMessages(['usuario' => 'No puedes desactivar tu propia cuenta.']);
        }

        if ($this->usuarioEsAdmin($usuario) && $usuario->estatus && $this->contarAdminsActivos() <= 1) {
            throw ValidationException::withMessages([
                'usuario' => 'No se puede desactivar el único Administrador activo del sistema.',
            ]);
        }

        DB::transaction(function () use ($usuario) {
            $usuario->update(['estatus' => false]);
            User::find($usuario->id)?->tokens()->delete();
        });

        return $this->obtener($usuario->id);
    }

    private function sincronizarRoles(int $idUsuario, array $roleIds): void
    {
        $now = now();

        DB::table('usuario_rol')
            ->where('id_usuarios', $idUsuario)
            ->whereNotIn('id_rol', $roleIds)
            ->update(['estatus' => false, 'updated_at' => $now]);

        foreach ($roleIds as $idRol) {
            $existe = DB::table('usuario_rol')
                ->where('id_usuarios', $idUsuario)
                ->where('id_rol', $idRol)
                ->exists();

            if ($existe) {
                DB::table('usuario_rol')
                    ->where('id_usuarios', $idUsuario)
                    ->where('id_rol', $idRol)
                    ->update(['estatus' => true, 'updated_at' => $now]);
            } else {
                DB::table('usuario_rol')->insert([
                    'id_usuarios' => $idUsuario,
                    'id_rol' => $idRol,
                    'estatus' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    private function usuarioEsAdmin(Usuario $usuario): bool
    {
        return $usuario->usuario_rols
            ->where('estatus', true)
            ->contains(fn ($ur) => $ur->role && mb_strtolower(trim($ur->role->nombre)) === 'administrador');
    }

    private function contarAdminsActivos(): int
    {
        return (int) DB::table('usuario_rol')
            ->join('usuarios', 'usuario_rol.id_usuarios', '=', 'usuarios.id')
            ->join('roles', 'usuario_rol.id_rol', '=', 'roles.id')
            ->where('usuario_rol.estatus', true)
            ->where('usuarios.estatus', true)
            ->where('roles.estatus', true)
            ->whereRaw('LOWER(TRIM(roles.nombre)) = ?', ['administrador'])
            ->distinct()
            ->count('usuarios.id');
    }
}
