<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class PrivilegeGuard
{
    public const SUPERADMIN_ROLE = 'SuperAdmin';

    /**
     * Determina si el nombre corresponde al rol reservado SuperAdmin (sin distinguir mayúsculas).
     */
    public static function isSuperAdminRoleName(string $roleName): bool
    {
        return strcasecmp(trim($roleName), self::SUPERADMIN_ROLE) === 0;
    }

    /**
     * Determina si el actor posee todos los permisos indicados.
     *
     * @param  iterable<int, string>  $permissionNames
     */
    public static function covers(User $actor, iterable $permissionNames): bool
    {
        if ($actor->hasRole(self::SUPERADMIN_ROLE)) {
            return true;
        }

        $owned = $actor->getAllPermissions()->pluck('name');

        return collect($permissionNames)->diff($owned)->isEmpty();
    }

    /**
     * Determina si el actor puede editar o eliminar al usuario objetivo.
     * La cuenta SuperAdmin nunca puede gestionarse desde el módulo de usuarios.
     */
    public static function canManageUser(User $actor, User $target): bool
    {
        if ($target->hasRole(self::SUPERADMIN_ROLE)) {
            return false;
        }

        return self::covers($actor, $target->getAllPermissions()->pluck('name'));
    }

    /**
     * Determina si el actor puede asignar el rol indicado a un usuario.
     * El rol SuperAdmin nunca puede asignarse desde la interfaz.
     */
    public static function canAssignRole(User $actor, string $roleName): bool
    {
        if (self::isSuperAdminRoleName($roleName)) {
            return false;
        }

        $role = Role::where('name', $roleName)
            ->where('guard_name', 'web')
            ->with('permissions')
            ->first();

        if ($role === null) {
            return false;
        }

        return self::covers($actor, $role->permissions->pluck('name'));
    }

    /**
     * Determina si el actor puede editar o eliminar el rol indicado.
     * El rol SuperAdmin nunca puede modificarse ni eliminarse.
     */
    public static function canManageRole(User $actor, Role $role): bool
    {
        if (self::isSuperAdminRoleName($role->name)) {
            return false;
        }

        return self::covers($actor, $role->permissions->pluck('name'));
    }

    /**
     * Garantiza que cualquier módulo con acciones seleccionadas incluya también su permiso ".view".
     *
     * @param  array<int, mixed>  $permissions
     * @return list<string>
     */
    public static function withModuleViewPermissions(array $permissions): array
    {
        $strings = collect($permissions)
            ->filter(fn (mixed $item): bool => is_string($item) && $item !== '')
            ->values();

        if ($strings->isEmpty()) {
            return [];
        }

        $candidateViews = $strings
            ->map(fn (string $permission): string => explode('.', $permission)[0].'.view')
            ->unique()
            ->values();

        $existingViews = Permission::where('guard_name', 'web')
            ->whereIn('name', $candidateViews->all())
            ->pluck('name');

        return $strings
            ->merge($existingViews)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Determina si el actor puede administrar asignaciones sobre todas las sucursales.
     */
    public static function canAssignAnyBranch(User $actor): bool
    {
        return $actor->hasRole(self::SUPERADMIN_ROLE) || $actor->can('branches.edit');
    }

    /**
     * Valida que el actor solo asigne sucursales dentro de su alcance permitido.
     *
     * @param  iterable<int, int|string>  $branchIds
     */
    public static function canAssignBranches(User $actor, iterable $branchIds): bool
    {
        if (self::canAssignAnyBranch($actor)) {
            return true;
        }

        $allowed = $actor->branches()
            ->pluck('branches.id')
            ->map(static fn (mixed $id): int => (int) $id);

        $requested = collect($branchIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique();

        return $requested->diff($allowed)->isEmpty();
    }
}
