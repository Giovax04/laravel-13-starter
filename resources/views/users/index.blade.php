<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="$search !== ''
            ? [
                ['label' => __('Usuarios'), 'href' => route('users.index')],
                ['label' => __('Búsqueda: :term', ['term' => $search])],
            ]
            : [
                ['label' => __('Usuarios')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                {{ __('Usuarios') }}
            </h2>

            @can('users.create')
                <x-primary-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-user')"
                    class="gap-2"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('Nuevo usuario') }}</span>
                </x-primary-button>
            @endcan
        </div>
    </x-slot>

    @php
        $branchesByCompany = $availableBranches->groupBy('company_id');
    @endphp

    <div class="py-6"
         x-data="{
             tableLoading: false,
             authUserId: @js(auth()->id()),
             createBranches: @js(old('_modal') === 'create-user' ? array_values(array_map('strval', (array) old('branches', []))) : []),
             createDefaultBranch: @js(old('_modal') === 'create-user' ? (string) old('default_branch_id', '') : ''),
             editUser: {
                 id: @js(old('_modal') === 'edit-user' ? (string) old('user_id', '') : ''),
                 name: @js(old('_modal') === 'edit-user' ? (string) old('name', '') : ''),
                 username: @js(old('_modal') === 'edit-user' ? (string) old('username', '') : ''),
                 email: @js(old('_modal') === 'edit-user' ? (string) old('email', '') : ''),
                 status: @js(old('_modal') === 'edit-user' ? (string) old('status', 'activo') : 'activo'),
                 role: @js(old('_modal') === 'edit-user' ? (string) old('role', '') : ''),
                 branches: @js(old('_modal') === 'edit-user' ? array_values(array_map('strval', (array) old('branches', []))) : []),
                 default_branch_id: @js(old('_modal') === 'edit-user' ? (string) old('default_branch_id', '') : '')
             },
             openEdit(user) {
                 this.editUser = {
                     id: user.id,
                     name: user.name,
                     username: user.username,
                     email: user.email,
                     status: user.status,
                     role: user.role,
                     branches: Array.isArray(user.branches) ? user.branches.map(String) : [],
                     default_branch_id: user.default_branch_id ? String(user.default_branch_id) : ''
                 };
                 $dispatch('open-modal', 'edit-user');
             },
             deleteUser: {
                 id: '',
                 name: ''
             },
             openDelete(user) {
                 this.deleteUser = {
                     id: user.id,
                     name: user.name
                 };
                 $dispatch('open-modal', 'delete-user');
             }
         }"
         x-on:pageshow.window="tableLoading = false">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Buscador -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('users.index') }}" x-on:submit="tableLoading = true" class="flex flex-col sm:flex-row gap-3">
                    <div class="flex-1">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar por nombre, clave de usuario o correo..."
                            class="w-full"
                        />
                    </div>
                    <div class="flex gap-2">
                        <x-primary-button type="submit" class="gap-1.5">
                            <svg class="group-data-[loading=true]:hidden w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <span>{{ __('Buscar') }}</span>
                        </x-primary-button>

                        @if ($search !== '')
                            <a href="{{ route('users.index') }}"
                               x-on:click="tableLoading = true"
                               class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                <svg class="w-4 h-4 -ms-0.5 text-gray-500 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                                <span>{{ __('Limpiar') }}</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabla de Usuarios -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Usuario</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Clave</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rol</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Sucursales</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Estatus</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Acciones</th>
                        </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="6" x-show="tableLoading" x-cloak />

                        <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse ($users as $user)
                            @php
                                $defaultBranch = $user->branches->first(fn ($b) => (bool) $b->pivot?->is_default) ?? $user->branches->first();
                            @endphp
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-mono text-sm text-gray-800 dark:text-gray-200 uppercase">{{ $user->username }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200">
                                            {{ $user->getRoleNames()->first() ?? 'Sin rol' }}
                                        </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($defaultBranch)
                                        <div class="inline-flex items-center gap-1.5">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ $defaultBranch->name }}
                                            </span>
                                            @if ($user->branches->count() > 1)
                                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                                    +{{ $user->branches->count() - 1 }}
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400 dark:text-gray-500">{{ __('Sin asignar') }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $user->status->badgeColor() }}">
                                            {{ $user->status->label() }}
                                        </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    @if (\App\Support\PrivilegeGuard::canManageUser(auth()->user(), $user))
                                        <div class="inline-flex items-center justify-end gap-1">
                                            @can('users.edit')
                                                <x-icon-button
                                                    :label="__('Editar usuario')"
                                                    action="openEdit"
                                                    :payload="[
                                                        'id' => $user->id,
                                                        'name' => $user->name,
                                                        'username' => $user->username,
                                                        'email' => $user->email,
                                                        'status' => $user->status->value,
                                                        'role' => $user->getRoleNames()->first() ?? '',
                                                        'branches' => $user->branches->pluck('id')->values()->all(),
                                                        'default_branch_id' => $defaultBranch?->id,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan

                                            @can('users.delete')
                                                @if (auth()->id() !== $user->id)
                                                    <x-icon-button
                                                        :label="__('Eliminar usuario')"
                                                        variant="danger"
                                                        action="openDelete"
                                                        :payload="[
                                                            'id' => $user->id,
                                                            'name' => $user->name,
                                                        ]"
                                                    >
                                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                        </svg>
                                                    </x-icon-button>
                                                @endif
                                            @endcan
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-300 dark:text-gray-600 select-none">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-empty-state
                                        :title="$search !== '' ? __('Sin resultados para tu búsqueda') : __('No hay usuarios registrados')"
                                        :description="$search !== ''
                                            ? __('No encontramos usuarios que coincidan con «:term». Intenta con otros términos.', ['term' => $search])
                                            : __('Comienza registrando el primer usuario del sistema.')"
                                    >
                                        @if ($search !== '')
                                            <x-slot name="action">
                                                <a href="{{ route('users.index') }}"
                                                   x-on:click="tableLoading = true"
                                                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                                    {{ __('Limpiar búsqueda') }}
                                                </a>
                                            </x-slot>
                                        @endif
                                    </x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: CREAR USUARIO -->
        @can('users.create')
            <x-modal name="create-user" :show="$errors->any() && old('_modal') === 'create-user'" focusable>
                <form method="POST" action="{{ route('users.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-user">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nuevo Usuario') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Completa los datos de acceso y asigna un rol del sistema.') }}
                    </p>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Nombre -->
                        <div class="sm:col-span-2">
                            <x-input-label for="create_name" :value="__('Nombre completo')" />
                            <x-text-input id="create_name" name="name" type="text" class="mt-1 block w-full"
                                          :value="old('_modal') === 'create-user' ? old('name') : ''" required />
                            @if (old('_modal') === 'create-user')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Username -->
                        <div>
                            <x-input-label for="create_username" :value="__('Clave de usuario (máx. 10)')" />
                            <x-text-input id="create_username" name="username" type="text" maxlength="10" class="mt-1 block w-full"
                                          :value="old('_modal') === 'create-user' ? old('username') : ''" required />
                            @if (old('_modal') === 'create-user')
                                <x-input-error :messages="$errors->get('username')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Email -->
                        <div>
                            <x-input-label for="create_email" :value="__('Correo electrónico')" />
                            <x-text-input id="create_email" name="email" type="email" class="mt-1 block w-full"
                                          :value="old('_modal') === 'create-user' ? old('email') : ''" required />
                            @if (old('_modal') === 'create-user')
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Rol -->
                        <div>
                            <x-input-label for="create_role" :value="__('Rol')" />
                            <select id="create_role" name="role" required
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm">
                                <option value="">Selecciona un rol...</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}"
                                        @selected(old('_modal') === 'create-user' && old('role') === $role->name)>
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-user')
                                <x-input-error :messages="$errors->get('role')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Estatus -->
                        <div>
                            <x-input-label for="create_status" :value="__('Estatus')" />
                            <select id="create_status" name="status" required
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}"
                                        @selected(old('_modal') === 'create-user' ? old('status') === $status->value : $status->value === 'activo')>
                                        {{ $status->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-user')
                                <x-input-error :messages="$errors->get('status')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Contraseña -->
                        <div>
                            <x-input-label for="create_password" :value="__('Contraseña')" />
                            <x-text-input id="create_password" name="password" type="password" autocomplete="new-password" class="mt-1 block w-full" required />
                            @if (old('_modal') === 'create-user')
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Confirmar Contraseña -->
                        <div>
                            <x-input-label for="create_password_confirmation" :value="__('Confirmar contraseña')" />
                            <x-text-input id="create_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="mt-1 block w-full" required />
                        </div>

                        <!-- Sucursales permitidas agrupadas por empresa -->
                        @if ($availableBranches->isNotEmpty())
                            <div class="sm:col-span-2 pt-2">
                                @include('users.partials.branch-tree', [
                                    'branchesByCompany' => $branchesByCompany,
                                    'branchesVar' => 'createBranches',
                                    'defaultVar' => 'createDefaultBranch',
                                ])
                                @if (old('_modal') === 'create-user')
                                    <x-input-error :messages="$errors->get('branches')" class="mt-2" />
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Guardar usuario') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: EDITAR USUARIO -->
        @can('users.edit')
            <x-modal name="edit-user" :show="$errors->any() && old('_modal') === 'edit-user'" focusable>
                <form method="POST" :action="`{{ url('/users') }}/${editUser.id}`" class="p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-user">
                    <input type="hidden" name="user_id" x-model="editUser.id">
                    <input type="hidden" name="_sync_branches" value="1">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Editar Usuario') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Actualiza la información del usuario. Deja la contraseña en blanco si no deseas cambiarla.') }}
                    </p>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Nombre -->
                        <div class="sm:col-span-2">
                            <x-input-label for="edit_name" :value="__('Nombre completo')" />
                            <x-text-input id="edit_name" name="name" type="text" class="mt-1 block w-full"
                                          x-model="editUser.name" required />
                            @if (old('_modal') === 'edit-user')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Username -->
                        <div>
                            <x-input-label for="edit_username" :value="__('Clave de usuario (máx. 10)')" />
                            <x-text-input id="edit_username" name="username" type="text" maxlength="10" class="mt-1 block w-full"
                                          x-model="editUser.username" required />
                            @if (old('_modal') === 'edit-user')
                                <x-input-error :messages="$errors->get('username')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Email -->
                        <div>
                            <x-input-label for="edit_email" :value="__('Correo electrónico')" />
                            <x-text-input id="edit_email" name="email" type="email" class="mt-1 block w-full"
                                          x-model="editUser.email" required />
                            @if (old('_modal') === 'edit-user')
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Rol -->
                        <div>
                            <x-input-label for="edit_role" :value="__('Rol')" />
                            <select id="edit_role" name="role" x-model="editUser.role" required
                                    :disabled="String(editUser.id) === String(authUserId)"
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500 dark:disabled:text-gray-400">
                                <option value="">Selecciona un rol...</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                            <template x-if="String(editUser.id) === String(authUserId)">
                                <input type="hidden" name="role" :value="editUser.role">
                            </template>
                            @if (old('_modal') === 'edit-user')
                                <x-input-error :messages="$errors->get('role')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Estatus -->
                        <div>
                            <x-input-label for="edit_status" :value="__('Estatus')" />
                            <select id="edit_status" name="status" x-model="editUser.status" required
                                    :disabled="String(editUser.id) === String(authUserId)"
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500 dark:disabled:text-gray-400">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                @endforeach
                            </select>
                            <template x-if="String(editUser.id) === String(authUserId)">
                                <input type="hidden" name="status" :value="editUser.status">
                            </template>
                            @if (old('_modal') === 'edit-user')
                                <x-input-error :messages="$errors->get('status')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Nueva Contraseña (opcional) -->
                        <div>
                            <x-input-label for="edit_password" :value="__('Nueva contraseña (opcional)')" />
                            <x-text-input id="edit_password" name="password" type="password" autocomplete="new-password" class="mt-1 block w-full" />
                            @if (old('_modal') === 'edit-user')
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Confirmar Contraseña -->
                        <div>
                            <x-input-label for="edit_password_confirmation" :value="__('Confirmar contraseña')" />
                            <x-text-input id="edit_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="mt-1 block w-full" />
                        </div>

                        <!-- Sucursales permitidas agrupadas por empresa -->
                        @if ($availableBranches->isNotEmpty())
                            <div class="sm:col-span-2 pt-2">
                                @include('users.partials.branch-tree', [
                                    'branchesByCompany' => $branchesByCompany,
                                    'branchesVar' => 'editUser.branches',
                                    'defaultVar' => 'editUser.default_branch_id',
                                ])
                                @if (old('_modal') === 'edit-user')
                                    <x-input-error :messages="$errors->get('branches')" class="mt-2" />
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Actualizar usuario') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: ELIMINAR USUARIO -->
        @can('users.delete')
            <x-modal name="delete-user" maxWidth="lg" focusable>
                <form method="POST" :action="`{{ url('/users') }}/${deleteUser.id}`" class="p-6">
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('¿Seguro que deseas eliminar este usuario?') }}
                    </h2>

                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Estás a punto de eliminar permanentemente a') }}
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="deleteUser.name"></span>.
                        {{ __('Si el usuario ya tiene actividad y solo deseas desactivar su acceso, cancela y cámbialo a estatus Baja.') }}
                    </p>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>

                        <x-danger-button>
                            {{ __('Eliminar usuario') }}
                        </x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    </div>
</x-app-layout>
