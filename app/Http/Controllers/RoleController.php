<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Support\PrivilegeGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));

        $escapedSearch = addcslashes($search, '%_\\');
        $actor = $request->user();

        $roles = Role::query()
            ->where('name', '!=', PrivilegeGuard::SUPERADMIN_ROLE)
            ->with('permissions')
            ->withCount('users')
            ->when($search !== '', function ($query) use ($escapedSearch) {
                $query->where('name', 'like', "%{$escapedSearch}%");
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $permissionTree = Permission::orderBy('name')
            ->get()
            ->when(
                ! $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE),
                fn ($permissions) => $permissions->whereIn('name', $actor->getAllPermissions()->pluck('name'))
            )
            ->groupBy(fn (Permission $permission): string => explode('.', $permission->name)[0]);

        $moduleLabels = config('permissions.modules', []);
        $actionLabels = config('permissions.actions', []);

        return view('roles.index', compact(
            'roles',
            'permissionTree',
            'moduleLabels',
            'actionLabels',
            'search'
        ));
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $role = Role::create([
                'name' => $validated['name'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($validated['permissions'] ?? []);
        });

        return redirect()
            ->route('roles.index')
            ->with('success', trans('roles.created'));
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        abort_unless(PrivilegeGuard::canManageRole($request->user(), $role), 403);

        $validated = $request->validated();

        DB::transaction(function () use ($role, $validated): void {
            $role->update([
                'name' => $validated['name'],
            ]);

            $role->syncPermissions($validated['permissions'] ?? []);
        });

        return redirect()
            ->route('roles.index')
            ->with('success', trans('roles.updated'));
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        abort_unless(PrivilegeGuard::canManageRole($request->user(), $role), 403);

        return DB::transaction(function () use ($role): RedirectResponse {
            $lockedRole = Role::whereKey($role->id)->lockForUpdate()->firstOrFail();

            if ($lockedRole->users()->exists()) {
                return redirect()
                    ->route('roles.index')
                    ->with('error', trans('roles.cannot_delete_assigned'));
            }

            $lockedRole->delete();

            return redirect()
                ->route('roles.index')
                ->with('success', trans('roles.deleted'));
        });
    }
}
