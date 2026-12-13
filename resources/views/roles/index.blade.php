<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="$search !== ''
            ? [
                ['label' => __('Roles y Permisos'), 'href' => route('roles.index')],
                ['label' => __('Búsqueda: :term', ['term' => $search])],
            ]
            : [
                ['label' => __('Roles y Permisos')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                {{ __('Roles y Permisos') }}
            </h2>

            @can('roles.create')
                <x-primary-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-role')"
                    class="gap-2"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('Nuevo rol') }}</span>
                </x-primary-button>
            @endcan
        </div>
    </x-slot>

    <div class="py-6"
         x-data="{
             tableLoading: false,
             createPermissions: @js(old('_modal') === 'create-role' ? old('permissions', []) : []),
             editRole: {
                 id: @js(old('_modal') === 'edit-role' ? (string) old('role_id', '') : ''),
                 name: @js(old('_modal') === 'edit-role' ? (string) old('name', '') : ''),
                 permissions: @js(old('_modal') === 'edit-role' ? old('permissions', []) : [])
             },
             openEdit(role) {
                 this.editRole = {
                     id: role.id,
                     name: role.name,
                     permissions: [...role.permissions]
                 };
                 $dispatch('open-modal', 'edit-role');
             },
             deleteRole: {
                 id: '',
                 name: ''
             },
             openDelete(role) {
                 this.deleteRole = {
                     id: role.id,
                     name: role.name
                 };
                 $dispatch('open-modal', 'delete-role');
             }
         }"
         x-on:pageshow.window="tableLoading = false">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Buscador -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('roles.index') }}" x-on:submit="tableLoading = true" class="flex flex-col sm:flex-row gap-3">
                    <div class="flex-1">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar rol por nombre..."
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
                            <a href="{{ route('roles.index') }}"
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

            <!-- Tabla de Roles -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rol</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Permisos asignados</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Usuarios</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Acciones</th>
                        </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="4" x-show="tableLoading" x-cloak />

                        <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse ($roles as $role)
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $role->name }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200">
                                            {{ $role->permissions->count() }} {{ $role->permissions->count() === 1 ? 'permiso' : 'permisos' }}
                                        </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                    {{ $role->users_count }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    @if (\App\Support\PrivilegeGuard::canManageRole(auth()->user(), $role))
                                        <div class="inline-flex items-center justify-end gap-1">
                                            @can('roles.edit')
                                                <x-icon-button
                                                    :label="__('Editar rol')"
                                                    action="openEdit"
                                                    :payload="[
                                                        'id' => $role->id,
                                                        'name' => $role->name,
                                                        'permissions' => $role->permissions->pluck('name')->values()->all(),
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan

                                            @can('roles.delete')
                                                <x-icon-button
                                                    :label="__('Eliminar rol')"
                                                    variant="danger"
                                                    action="openDelete"
                                                    :payload="[
                                                        'id' => $role->id,
                                                        'name' => $role->name,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-300 dark:text-gray-600 select-none">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <x-empty-state
                                        :title="$search !== '' ? __('Sin resultados para tu búsqueda') : __('No hay roles registrados')"
                                        :description="$search !== ''
                                            ? __('No encontramos roles que coincidan con «:term». Intenta con otros términos.', ['term' => $search])
                                            : __('Comienza creando el primer rol personalizado del sistema.')"
                                    >
                                        @if ($search !== '')
                                            <x-slot name="action">
                                                <a href="{{ route('roles.index') }}"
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

                @if ($roles->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $roles->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: CREAR ROL -->
        @can('roles.create')
            <x-modal name="create-role" maxWidth="2xl" :show="$errors->any() && old('_modal') === 'create-role'" focusable>
                <form method="POST" action="{{ route('roles.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-role">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nuevo Rol') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Define el nombre del rol y marca los módulos o acciones a los que tendrá acceso.') }}
                    </p>

                    <div class="mt-6 space-y-5">
                        <!-- Nombre del rol -->
                        <div>
                            <x-input-label for="create_role_name" :value="__('Nombre del rol')" />
                            <x-text-input id="create_role_name" name="name" type="text" class="mt-1 block w-full"
                                          :value="old('_modal') === 'create-role' ? old('name') : ''"
                                          placeholder="Ej. Supervisor, Capturista, Auditor" required />
                            @if (old('_modal') === 'create-role')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Árbol de permisos -->
                        <div>
                            <x-input-label :value="__('Permisos por módulo')" />
                            @include('roles.partials.permission-tree', [
                                'permissionTree' => $permissionTree,
                                'moduleLabels'   => $moduleLabels,
                                'actionLabels'   => $actionLabels,
                                'modelVar'       => 'createPermissions',
                            ])
                            @if (old('_modal') === 'create-role')
                                <x-input-error :messages="$errors->get('permissions')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Guardar rol') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: EDITAR ROL -->
        @can('roles.edit')
            <x-modal name="edit-role" maxWidth="2xl" :show="$errors->any() && old('_modal') === 'edit-role'" focusable>
                <form method="POST" :action="`{{ url('/roles') }}/${editRole.id}`" class="p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-role">
                    <input type="hidden" name="role_id" x-model="editRole.id">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Editar Rol') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Modifica el nombre o los permisos asignados a este rol.') }}
                    </p>

                    <div class="mt-6 space-y-5">
                        <!-- Nombre del rol -->
                        <div>
                            <x-input-label for="edit_role_name" :value="__('Nombre del rol')" />
                            <x-text-input id="edit_role_name" name="name" type="text" class="mt-1 block w-full"
                                          x-model="editRole.name" required />
                            @if (old('_modal') === 'edit-role')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Árbol de permisos -->
                        <div>
                            <x-input-label :value="__('Permisos por módulo')" />
                            @include('roles.partials.permission-tree', [
                                'permissionTree' => $permissionTree,
                                'moduleLabels'   => $moduleLabels,
                                'actionLabels'   => $actionLabels,
                                'modelVar'       => 'editRole.permissions',
                            ])
                            @if (old('_modal') === 'edit-role')
                                <x-input-error :messages="$errors->get('permissions')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Actualizar rol') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: ELIMINAR ROL -->
        @can('roles.delete')
            <x-modal name="delete-role" maxWidth="lg" focusable>
                <form method="POST" :action="`{{ url('/roles') }}/${deleteRole.id}`" class="p-6">
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('¿Seguro que deseas eliminar este rol?') }}
                    </h2>

                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Se eliminará permanentemente el rol') }}
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="deleteRole.name"></span>.
                        {{ __('Solo es posible eliminarlo si no tiene usuarios asignados.') }}
                    </p>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>

                        <x-danger-button>
                            {{ __('Eliminar rol') }}
                        </x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    </div>
</x-app-layout>
