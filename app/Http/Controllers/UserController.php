<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Branch;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\PrivilegeGuard;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));

        $actor = $request->user();

        $escapedSearch = addcslashes($search, '%_\\');

        $users = User::query()
            ->withoutRole(PrivilegeGuard::SUPERADMIN_ROLE)
            ->with(['roles.permissions', 'permissions', 'branches.company'])
            ->when($search !== '', function ($query) use ($escapedSearch) {
                $query->where(function ($q) use ($escapedSearch) {
                    $q->whereLike('name', "%{$escapedSearch}%")
                        ->orWhereLike('username', "%{$escapedSearch}%")
                        ->orWhereLike('email', "%{$escapedSearch}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $roles = Role::where('name', '!=', PrivilegeGuard::SUPERADMIN_ROLE)
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->filter(fn (Role $role): bool => PrivilegeGuard::canManageRole($actor, $role))
            ->values();

        $statuses = UserStatus::cases();

        $availableBranches = PrivilegeGuard::canAssignAnyBranch($actor)
            ? Branch::query()->with('company')->orderBy('company_id')->orderByDesc('is_main')->orderBy('name')->get()
            : $actor->branches()->with('company')->orderBy('branches.company_id')->orderByDesc('branches.is_main')->orderBy('branches.name')->get();

        return view('users.index', compact('users', 'roles', 'statuses', 'availableBranches', 'search'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'status' => $validated['status'],
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($validated['role']);

            if (! empty($validated['branches']) && is_array($validated['branches'])) {
                $defaultId = isset($validated['default_branch_id']) ? (int) $validated['default_branch_id'] : null;
                $user->branches()->sync($this->buildBranchSyncPayload($validated['branches'], $defaultId));
            }
        });

        return redirect()
            ->route('users.index')
            ->with('success', trans('users.created'));
    }

    public function update(UpdateUserRequest $request, User $user, BranchContext $branchContext): RedirectResponse
    {
        abort_unless(PrivilegeGuard::canManageUser($request->user(), $user), 403);

        $validated = $request->validated();

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'status' => $validated['status'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $shouldSyncBranches = $request->boolean('_sync_branches') || array_key_exists('branches', $validated);

        DB::transaction(function () use ($request, $user, $data, $validated, $shouldSyncBranches): void {
            $user->update($data);
            $user->syncRoles([$validated['role']]);

            if ($shouldSyncBranches) {
                $actor = $request->user();
                /** @var list<int|string> $selectedBranches */
                $selectedBranches = is_array($validated['branches'] ?? null) ? $validated['branches'] : [];
                $defaultId = isset($validated['default_branch_id']) ? (int) $validated['default_branch_id'] : null;

                if (! PrivilegeGuard::canAssignAnyBranch($actor)) {
                    $actorBranchIds = $actor->branches()->pluck('branches.id')->map(static fn ($id): int => (int) $id)->all();
                    $preservedOutsideScope = $user->branches()
                        ->whereNotIn('branches.id', $actorBranchIds)
                        ->pluck('branches.id')
                        ->map(static fn ($id): int => (int) $id)
                        ->all();

                    $selectedBranches = array_values(array_unique([
                        ...array_map('intval', $selectedBranches),
                        ...$preservedOutsideScope,
                    ]));
                }

                $user->branches()->sync($this->buildBranchSyncPayload($selectedBranches, $defaultId));
            }
        });

        if ($request->user()->is($user)) {
            if (array_key_exists('password', $data)) {
                Auth::setUser($user->fresh());
            }

            if ($shouldSyncBranches) {
                $branchContext->reset();
            }
        }

        return redirect()
            ->route('users.index')
            ->with('success', trans('users.updated'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless(PrivilegeGuard::canManageUser($request->user(), $user), 403);

        if ($request->user()->id === $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', trans('users.cannot_delete_self'));
        }

        try {
            $user->delete();
        } catch (QueryException) {
            return redirect()
                ->route('users.index')
                ->with('error', trans('users.cannot_delete_linked'));
        }

        return redirect()
            ->route('users.index')
            ->with('success', trans('users.deleted'));
    }

    /**
     * Construye el arreglo pivote para sincronizar sucursales marcando una única predeterminada.
     *
     * @param  list<int|string>  $branchIds
     * @return array<int, array{is_default: bool}>
     */
    private function buildBranchSyncPayload(array $branchIds, ?int $defaultBranchId): array
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $branchIds)));

        if ($uniqueIds === []) {
            return [];
        }

        $effectiveDefault = ($defaultBranchId !== null && in_array($defaultBranchId, $uniqueIds, true))
            ? $defaultBranchId
            : $uniqueIds[0];

        $sync = [];
        foreach ($uniqueIds as $id) {
            $sync[$id] = ['is_default' => $id === $effectiveDefault];
        }

        return $sync;
    }
}
