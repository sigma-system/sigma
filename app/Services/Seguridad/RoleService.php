<?php

namespace App\Services\Seguridad;

use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\Role;
use App\Models\RolPermiso;
use App\Services\Concerns\NormalizesEstatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleService
{
    use NormalizesEstatus;

    public function opciones(): Collection
    {
        return Role::query()
            ->activos()
            ->orderBy('id')
            ->get()
            ->map(fn (Role $role) => [
                'id' => mb_strtolower(trim($role->nombre)),
                'id_rol' => $role->id,
                'nombre' => $role->nombre,
            ])
            ->values();
    }

    public function listarConCatalogo(): array
    {
        $modulos = $this->obtenerModulos();
        $actions = $this->obtenerAcciones();

        $roles = Role::query()
            ->with(['rol_permisos.modulo', 'rol_permisos.permiso'])
            ->withCount(['usuario_rols as usuarios_activos_count' => function ($q) {
                $q->where('estatus', true)
                    ->whereHas('usuario', fn ($u) => $u->where('estatus', true));
            }])
            ->orderBy('id')
            ->get();

        return [
            'roles' => $roles,
            'modulos' => $modulos,
            'actions' => $actions,
        ];
    }

    public function crear(array $validated): array
    {
        $role = Role::create([
            'nombre' => trim($validated['nombre']),
            'descripcion' => trim((string) ($validated['descripcion'] ?? '')),
            'estatus' => $this->parsearEstatus($validated['estatus'] ?? true) ?? true,
        ]);

        return $this->empaquetarRol($role);
    }

    public function actualizar(int $id, array $validated): array
    {
        $role = Role::findOrFail($id);

        $esSistema = $this->esRolSistema($role);
        $nuevoNombre = array_key_exists('nombre', $validated) ? trim($validated['nombre']) : $role->nombre;
        $nuevoEstatus = array_key_exists('estatus', $validated)
            ? ($this->parsearEstatus($validated['estatus']) ?? $role->estatus)
            : $role->estatus;

        if ($esSistema) {
            if (mb_strtolower($nuevoNombre) !== 'administrador') {
                throw ValidationException::withMessages([
                    'nombre' => 'No se puede renombrar el rol del sistema Administrador.',
                ]);
            }
            if (! $nuevoEstatus) {
                throw ValidationException::withMessages([
                    'estatus' => 'No se puede desactivar el rol del sistema Administrador.',
                ]);
            }
        }

        $role->update([
            'nombre' => $nuevoNombre,
            'descripcion' => array_key_exists('descripcion', $validated)
                ? trim((string) ($validated['descripcion'] ?? ''))
                : $role->descripcion,
            'estatus' => $nuevoEstatus,
        ]);

        return $this->empaquetarRol($role);
    }

    public function eliminar(int $id): array
    {
        $role = Role::findOrFail($id);

        if ($this->esRolSistema($role)) {
            throw ValidationException::withMessages([
                'rol' => 'El rol del sistema Administrador no puede desactivarse.',
            ]);
        }

        $usuariosActivos = $this->contarUsuariosActivos($role->id);

        if ($usuariosActivos > 0) {
            throw ValidationException::withMessages([
                'rol' => "No se puede desactivar el rol porque tiene {$usuariosActivos} usuario(s) activo(s) asignado(s).",
            ]);
        }

        DB::transaction(fn () => $role->update(['estatus' => false]));

        return $this->empaquetarRol($role->refresh());
    }

    public function sincronizarPermisos(int $id, array $permisosPayload): array
    {
        $role = Role::findOrFail($id);
        $modulosMap = Modulo::query()->get()->keyBy(fn (Modulo $m) => mb_strtolower(trim($m->nombre)));
        $permisosMap = Permiso::query()->get()->keyBy(fn (Permiso $p) => mb_strtolower(trim($p->nombre)));
        $esAdmin = $this->esRolSistema($role);

        DB::transaction(function () use ($role, $permisosPayload, $modulosMap, $permisosMap, $esAdmin) {
            foreach ($permisosPayload as $moduloNombre => $accionesPayload) {
                $modKey = mb_strtolower(trim((string) $moduloNombre));
                $modulo = $modulosMap->get($modKey);
                if (! $modulo || ! is_array($accionesPayload)) {
                    continue;
                }

                if (array_is_list($accionesPayload)) {
                    $habilitadas = array_map(fn ($x) => mb_strtolower(trim((string) $x)), $accionesPayload);
                    foreach ($permisosMap as $permKey => $permiso) {
                        $activo = in_array($permKey, $habilitadas, true)
                            || ($esAdmin && $this->esPermisoProtegidoAdmin($modKey, $permKey));
                        $this->guardarRolPermiso($role->id, $modulo->id, $permiso->id, $activo);
                    }
                } else {
                    foreach ($accionesPayload as $permisoNombre => $valor) {
                        $permKey = mb_strtolower(trim((string) $permisoNombre));
                        $permiso = $permisosMap->get($permKey);
                        if (! $permiso) {
                            continue;
                        }
                        $activo = (bool) $valor
                            || ($esAdmin && $this->esPermisoProtegidoAdmin($modKey, $permKey));
                        $this->guardarRolPermiso($role->id, $modulo->id, $permiso->id, $activo);
                    }
                }
            }
        });

        return $this->empaquetarRol($role);
    }

    private function guardarRolPermiso(int $idRol, int $idModulo, int $idPermiso, bool $estatus): void
    {
        RolPermiso::updateOrCreate(
            ['id_rol' => $idRol, 'id_modulo' => $idModulo, 'id_permiso' => $idPermiso],
            ['estatus' => $estatus]
        );
    }

    private function contarUsuariosActivos(int $roleId): int
    {
        return (int) DB::table('usuario_rol')
            ->join('usuarios', 'usuario_rol.id_usuarios', '=', 'usuarios.id')
            ->where('usuario_rol.id_rol', $roleId)
            ->where('usuario_rol.estatus', true)
            ->where('usuarios.estatus', true)
            ->count();
    }

    private function empaquetarRol(Role $role): array
    {
        $role->load(['rol_permisos.modulo', 'rol_permisos.permiso']);
        $role->loadCount(['usuario_rols as usuarios_activos_count' => function ($q) {
            $q->where('estatus', true)
                ->whereHas('usuario', fn ($u) => $u->where('estatus', true));
        }]);

        return [
            'role' => $role,
            'modulos' => $this->obtenerModulos(),
            'actions' => $this->obtenerAcciones(),
        ];
    }

    private function obtenerModulos(): Collection
    {
        return Modulo::query()->activos()->orderBy('id')->get();
    }

    private function obtenerAcciones(): array
    {
        $actions = Permiso::query()
            ->activos()
            ->orderBy('id')
            ->get()
            ->map(fn (Permiso $p) => mb_strtolower(trim($p->nombre)))
            ->values()
            ->all();

        return ! empty($actions) ? $actions : ['ver', 'crear', 'editar', 'eliminar'];
    }

    private function esRolSistema(Role $role): bool
    {
        return mb_strtolower(trim($role->nombre)) === 'administrador';
    }

    private function esPermisoProtegidoAdmin(string $modKey, string $permKey): bool
    {
        return $modKey === 'roles y permisos' || ($modKey === 'usuarios' && $permKey === 'ver');
    }
}
