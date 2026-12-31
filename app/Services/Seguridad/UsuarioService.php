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
                $asignacion = $usuario->usuario_rols->firstWhere('estatus', true)
                    ?? $usuario->usuario_rols->first();

                return $asignacion?->role
                    && mb_strtolower(trim($asignacion->role->nombre)) === $rolFiltro;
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
        $rol = $this->resolverRol($validated['rol']);
        if (! $rol) {
            throw ValidationException::withMessages(['rol' => 'El rol seleccionado no existe.']);
        }

        $estatus = $this->parsearEstatus($validated['estatus'] ?? true) ?? true;

        $usuario = DB::transaction(function () use ($validated, $rol, $estatus) {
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

            $this->sincronizarRolPrincipal($nuevo->id, $rol->id);

            return $nuevo;
        });

        return $this->obtener($usuario->id);
    }

    public function actualizar(int $id, array $validated, ?int $actorId = null): Usuario
    {
        $usuario = Usuario::with('usuario_rols.role')->findOrFail($id);

        $nuevoRol = null;
        if (array_key_exists('rol', $validated)) {
            $nuevoRol = $this->resolverRol($validated['rol']);
            if (! $nuevoRol) {
                throw ValidationException::withMessages(['rol' => 'El rol seleccionado no existe.']);
            }
        }

        $nuevoEstatus = array_key_exists('estatus', $validated)
            ? ($this->parsearEstatus($validated['estatus']) ?? $usuario->estatus)
            : $usuario->estatus;

        $esAdminActual = $this->usuarioEsAdmin($usuario);
        $pierdeAdminPorRol = $nuevoRol && mb_strtolower(trim($nuevoRol->nombre)) !== 'administrador';
        $pierdeAdminPorEstatus = ! $nuevoEstatus;

        if ($esAdminActual && ($pierdeAdminPorRol || $pierdeAdminPorEstatus)) {
            if ($actorId !== null && $actorId === $usuario->id && $pierdeAdminPorEstatus) {
                throw ValidationException::withMessages(['estatus' => 'No puedes desactivar tu propia cuenta.']);
            }
            if ($this->contarAdminsActivos() <= 1) {
                throw ValidationException::withMessages([
                    'rol' => 'Debe existir al menos un Administrador activo en el sistema.',
                ]);
            }
        }

        DB::transaction(function () use ($usuario, $validated, $nuevoRol, $nuevoEstatus) {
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

            if ($nuevoRol) {
                $this->sincronizarRolPrincipal($usuario->id, $nuevoRol->id);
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

    private function sincronizarRolPrincipal(int $idUsuario, int $idRol): void
    {
        $now = now();
        DB::table('usuario_rol')
            ->where('id_usuarios', $idUsuario)
            ->where('id_rol', '!=', $idRol)
            ->update(['estatus' => false, 'updated_at' => $now]);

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

    private function resolverRol(mixed $valor): ?Role
    {
        if (is_numeric($valor)) {
            return Role::find((int) $valor);
        }

        $nombre = mb_strtolower(trim((string) $valor));

        return $nombre !== ''
            ? Role::whereRaw('LOWER(TRIM(nombre)) = ?', [$nombre])->first()
            : null;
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
