<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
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
            ->with(['roles.permissions', 'permissions'])
            ->when($search !== '', function ($query) use ($escapedSearch) {
                $query->where(function ($q) use ($escapedSearch) {
                    $q->where('name', 'like', "%{$escapedSearch}%")
                        ->orWhere('username', 'like', "%{$escapedSearch}%")
                        ->orWhere('email', 'like', "%{$escapedSearch}%");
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

        return view('users.index', compact('users', 'roles', 'statuses', 'search'));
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
        });

        return redirect()
            ->route('users.index')
            ->with('success', trans('users.created'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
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

        DB::transaction(function () use ($user, $data, $validated): void {
            $user->update($data);
            $user->syncRoles([$validated['role']]);
        });

        if ($request->user()->is($user) && array_key_exists('password', $data)) {
            Auth::setUser($user->fresh());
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
}
