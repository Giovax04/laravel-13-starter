<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="($search !== '' || $companyId !== null)
            ? [
                ['label' => __('Sucursales'), 'href' => route('branches.index')],
                ['label' => $search !== '' ? __('Búsqueda: :term', ['term' => $search]) : __('Filtro por empresa')],
            ]
            : [
                ['label' => __('Sucursales')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Sucursales') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Administra los centros de trabajo, claves ERP de sucursal y su asignación por empresa.') }}
                </p>
            </div>

            @can('branches.create')
                <x-primary-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-branch')"
                    class="gap-2"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('Nueva sucursal') }}</span>
                </x-primary-button>
            @endcan
        </div>
    </x-slot>

    <div
        class="py-6"
        x-data="{
            tableLoading: false,
            editBranch: {
                id: @js(old('_modal') === 'edit-branch' ? (string) old('branch_id', '') : ''),
                company_id: @js(old('_modal') === 'edit-branch' ? (string) old('company_id', '') : ''),
                code: @js(old('_modal') === 'edit-branch' ? (string) old('code', '') : ''),
                name: @js(old('_modal') === 'edit-branch' ? (string) old('name', '') : ''),
                phone: @js(old('_modal') === 'edit-branch' ? (string) old('phone', '') : ''),
                email: @js(old('_modal') === 'edit-branch' ? (string) old('email', '') : ''),
                address: @js(old('_modal') === 'edit-branch' ? (string) old('address', '') : ''),
                city: @js(old('_modal') === 'edit-branch' ? (string) old('city', '') : ''),
                state: @js(old('_modal') === 'edit-branch' ? (string) old('state', '') : ''),
                postal_code: @js(old('_modal') === 'edit-branch' ? (string) old('postal_code', '') : ''),
                is_main: @js(old('_modal') === 'edit-branch' ? (bool) old('is_main', false) : false),
                is_active: @js(old('_modal') === 'edit-branch' ? (string) old('is_active', '1') : '1')
            },
            openEdit(branch) {
                this.editBranch = {
                    id: String(branch.id),
                    company_id: String(branch.company_id),
                    code: branch.code,
                    name: branch.name,
                    phone: branch.phone ?? '',
                    email: branch.email ?? '',
                    address: branch.address ?? '',
                    city: branch.city ?? '',
                    state: branch.state ?? '',
                    postal_code: branch.postal_code ?? '',
                    is_main: Boolean(branch.is_main),
                    is_active: branch.is_active ? '1' : '0'
                };
                $dispatch('open-modal', 'edit-branch');
            },
            deleteBranch: {
                id: '',
                code: '',
                name: ''
            },
            openDelete(branch) {
                this.deleteBranch = {
                    id: branch.id,
                    code: branch.code,
                    name: branch.name
                };
                $dispatch('open-modal', 'delete-branch');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Buscador y Filtro por Empresa -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('branches.index') }}" x-on:submit="tableLoading = true" class="flex flex-col lg:flex-row gap-3">
                    <div class="flex-1">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar por clave ERP, nombre de sucursal, ciudad o estado..."
                            class="w-full"
                        />
                    </div>

                    @if ($companies->count() > 1)
                        <div class="w-full lg:w-64">
                            <select
                                name="company_id"
                                aria-label="{{ __('Filtrar por empresa') }}"
                                class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Todas las empresas') }}</option>
                                @foreach ($companies as $comp)
                                    <option value="{{ $comp->id }}" @selected($companyId === $comp->id)>
                                        {{ $comp->code }} — {{ $comp->trade_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <x-primary-button type="submit" class="gap-1.5">
                            <svg class="group-data-[loading=true]:hidden w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <span>{{ __('Buscar') }}</span>
                        </x-primary-button>

                        @if ($search !== '' || $companyId !== null)
                            <a
                                href="{{ route('branches.index') }}"
                                x-on:click="tableLoading = true"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            >
                                <svg class="w-4 h-4 -ms-0.5 text-gray-500 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                                <span>{{ __('Limpiar') }}</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabla de Sucursales -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Clave ERP</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Sucursal</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Empresa</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Usuarios</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Estatus</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="6" x-show="tableLoading" x-cloak />

                        <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($branches as $branch)
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ $branch->code }}
                                            </span>
                                            @if ($branch->is_main)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                                                    {{ __('Matriz') }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $branch->name }}
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ collect([$branch->city, $branch->state])->filter()->implode(', ') ?: ($branch->phone ?? __('Sin ubicación registrada')) }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($branch->company)
                                            <div class="text-sm font-medium text-gray-800 dark:text-gray-200">
                                                {{ $branch->company->trade_name }}
                                            </div>
                                            <div class="font-mono text-xs text-gray-500 dark:text-gray-400">
                                                {{ $branch->company->code }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200">
                                            {{ $branch->users_count }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($branch->is_active)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300">
                                                {{ __('Activa') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300">
                                                {{ __('Inactiva') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            @can('branches.edit')
                                                <x-icon-button
                                                    :label="__('Editar sucursal')"
                                                    action="openEdit"
                                                    :payload="[
                                                        'id' => $branch->id,
                                                        'company_id' => $branch->company_id,
                                                        'code' => $branch->code,
                                                        'name' => $branch->name,
                                                        'phone' => $branch->phone,
                                                        'email' => $branch->email,
                                                        'address' => $branch->address,
                                                        'city' => $branch->city,
                                                        'state' => $branch->state,
                                                        'postal_code' => $branch->postal_code,
                                                        'is_main' => $branch->is_main,
                                                        'is_active' => $branch->is_active,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan

                                            @can('branches.delete')
                                                <x-icon-button
                                                    :label="__('Eliminar sucursal')"
                                                    variant="danger"
                                                    action="openDelete"
                                                    :payload="[
                                                        'id' => $branch->id,
                                                        'code' => $branch->code,
                                                        'name' => $branch->name,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <x-empty-state
                                            :title="($search !== '' || $companyId !== null) ? __('Sin resultados para tu búsqueda') : __('No hay sucursales registradas')"
                                            :description="($search !== '' || $companyId !== null)
                                                ? __('No encontramos sucursales que coincidan con los filtros aplicados.')
                                                : __('Comienza registrando la primera sucursal del sistema.')"
                                        >
                                            @if ($search !== '' || $companyId !== null)
                                                <x-slot name="action">
                                                    <a
                                                        href="{{ route('branches.index') }}"
                                                        x-on:click="tableLoading = true"
                                                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                                                    >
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

                @if ($branches->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $branches->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: CREAR SUCURSAL -->
        @can('branches.create')
            <x-modal name="create-branch" maxWidth="2xl" :show="$errors->any() && old('_modal') === 'create-branch'" focusable>
                <form method="POST" action="{{ route('branches.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-branch">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nueva Sucursal') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Registra un centro de trabajo asociándolo a su empresa y clave ERP.') }}
                    </p>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Empresa -->
                        <div>
                            <x-input-label for="create_company_id" :value="__('Empresa')" />
                            <select
                                id="create_company_id"
                                name="company_id"
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($companies as $comp)
                                    <option
                                        value="{{ $comp->id }}"
                                        @selected((int) (old('_modal') === 'create-branch' ? old('company_id') : ($companies->first()?->id)) === $comp->id)
                                    >
                                        {{ $comp->code }} — {{ $comp->trade_name }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-branch')
                                <x-input-error :messages="$errors->get('company_id')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Clave ERP -->
                        <div>
                            <x-input-label for="create_code" :value="__('Clave Sucursal (ERP)')" />
                            <x-text-input
                                id="create_code"
                                name="code"
                                type="text"
                                maxlength="20"
                                class="mt-1 block w-full font-mono uppercase"
                                :value="old('_modal') === 'create-branch' ? old('code') : ''"
                                placeholder="Ej. SUC01 o 0"
                                required
                            />
                            @if (old('_modal') === 'create-branch')
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Nombre -->
                        <div>
                            <x-input-label for="create_name" :value="__('Nombre de la sucursal')" />
                            <x-text-input
                                id="create_name"
                                name="name"
                                type="text"
                                maxlength="150"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-branch' ? old('name') : ''"
                                placeholder="Ej. Sucursal Norte"
                                required
                            />
                            @if (old('_modal') === 'create-branch')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Estatus -->
                        <div>
                            <x-input-label for="create_is_active" :value="__('Estatus')" />
                            <select
                                id="create_is_active"
                                name="is_active"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="1" @selected(old('_modal') !== 'create-branch' || (string) old('is_active', '1') === '1')>{{ __('Activa') }}</option>
                                <option value="0" @selected(old('_modal') === 'create-branch' && (string) old('is_active') === '0')>{{ __('Inactiva') }}</option>
                            </select>
                            @if (old('_modal') === 'create-branch')
                                <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Teléfono -->
                        <div>
                            <x-input-label for="create_phone" :value="__('Teléfono (opcional)')" />
                            <x-text-input
                                id="create_phone"
                                name="phone"
                                type="text"
                                maxlength="30"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-branch' ? old('phone') : ''"
                            />
                            @if (old('_modal') === 'create-branch')
                                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Correo -->
                        <div>
                            <x-input-label for="create_email" :value="__('Correo electrónico (opcional)')" />
                            <x-text-input
                                id="create_email"
                                name="email"
                                type="email"
                                maxlength="150"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-branch' ? old('email') : ''"
                            />
                            @if (old('_modal') === 'create-branch')
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Ciudad -->
                        <div>
                            <x-input-label for="create_city" :value="__('Ciudad (opcional)')" />
                            <x-text-input
                                id="create_city"
                                name="city"
                                type="text"
                                maxlength="100"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-branch' ? old('city') : ''"
                            />
                            @if (old('_modal') === 'create-branch')
                                <x-input-error :messages="$errors->get('city')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Estado y CP -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="create_state" :value="__('Estado')" />
                                <x-text-input
                                    id="create_state"
                                    name="state"
                                    type="text"
                                    maxlength="100"
                                    class="mt-1 block w-full"
                                    :value="old('_modal') === 'create-branch' ? old('state') : ''"
                                />
                            </div>
                            <div>
                                <x-input-label for="create_postal_code" :value="__('C.P.')" />
                                <x-text-input
                                    id="create_postal_code"
                                    name="postal_code"
                                    type="text"
                                    maxlength="15"
                                    class="mt-1 block w-full font-mono"
                                    :value="old('_modal') === 'create-branch' ? old('postal_code') : ''"
                                />
                            </div>
                        </div>

                        <!-- Dirección -->
                        <div class="sm:col-span-2">
                            <x-input-label for="create_address" :value="__('Dirección (opcional)')" />
                            <x-text-input
                                id="create_address"
                                name="address"
                                type="text"
                                maxlength="255"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-branch' ? old('address') : ''"
                            />
                            @if (old('_modal') === 'create-branch')
                                <x-input-error :messages="$errors->get('address')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Es Matriz -->
                        <div class="sm:col-span-2 pt-1">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    name="is_main"
                                    value="1"
                                    @checked(old('_modal') === 'create-branch' && old('is_main'))
                                    class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-offset-gray-900"
                                >
                                <span class="text-sm text-gray-700 dark:text-gray-300">
                                    {{ __('Marcar como sucursal Matriz de la empresa seleccionada') }}
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Guardar sucursal') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: EDITAR SUCURSAL -->
        @can('branches.edit')
            <x-modal name="edit-branch" maxWidth="2xl" :show="$errors->any() && old('_modal') === 'edit-branch'" focusable>
                <form method="POST" :action="`{{ url('/branches') }}/${editBranch.id}`" class="p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-branch">
                    <input type="hidden" name="branch_id" x-model="editBranch.id">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Editar Sucursal') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Actualiza los datos generales, clave ERP o estatus de la sucursal.') }}
                    </p>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Empresa -->
                        <div>
                            <x-input-label for="edit_company_id" :value="__('Empresa')" />
                            <select
                                id="edit_company_id"
                                name="company_id"
                                x-model="editBranch.company_id"
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($companies as $comp)
                                    <option value="{{ $comp->id }}">
                                        {{ $comp->code }} — {{ $comp->trade_name }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'edit-branch')
                                <x-input-error :messages="$errors->get('company_id')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Clave ERP -->
                        <div>
                            <x-input-label for="edit_code" :value="__('Clave Sucursal (ERP)')" />
                            <x-text-input
                                id="edit_code"
                                name="code"
                                type="text"
                                maxlength="20"
                                class="mt-1 block w-full font-mono uppercase"
                                x-model="editBranch.code"
                                required
                            />
                            @if (old('_modal') === 'edit-branch')
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Nombre -->
                        <div>
                            <x-input-label for="edit_name" :value="__('Nombre de la sucursal')" />
                            <x-text-input
                                id="edit_name"
                                name="name"
                                type="text"
                                maxlength="150"
                                class="mt-1 block w-full"
                                x-model="editBranch.name"
                                required
                            />
                            @if (old('_modal') === 'edit-branch')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Estatus -->
                        <div>
                            <x-input-label for="edit_is_active" :value="__('Estatus')" />
                            <select
                                id="edit_is_active"
                                name="is_active"
                                x-model="editBranch.is_active"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="1">{{ __('Activa') }}</option>
                                <option value="0">{{ __('Inactiva') }}</option>
                            </select>
                            @if (old('_modal') === 'edit-branch')
                                <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Teléfono -->
                        <div>
                            <x-input-label for="edit_phone" :value="__('Teléfono (opcional)')" />
                            <x-text-input
                                id="edit_phone"
                                name="phone"
                                type="text"
                                maxlength="30"
                                class="mt-1 block w-full"
                                x-model="editBranch.phone"
                            />
                            @if (old('_modal') === 'edit-branch')
                                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Correo -->
                        <div>
                            <x-input-label for="edit_email" :value="__('Correo electrónico (opcional)')" />
                            <x-text-input
                                id="edit_email"
                                name="email"
                                type="email"
                                maxlength="150"
                                class="mt-1 block w-full"
                                x-model="editBranch.email"
                            />
                            @if (old('_modal') === 'edit-branch')
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Ciudad -->
                        <div>
                            <x-input-label for="edit_city" :value="__('Ciudad (opcional)')" />
                            <x-text-input
                                id="edit_city"
                                name="city"
                                type="text"
                                maxlength="100"
                                class="mt-1 block w-full"
                                x-model="editBranch.city"
                            />
                            @if (old('_modal') === 'edit-branch')
                                <x-input-error :messages="$errors->get('city')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Estado y CP -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="edit_state" :value="__('Estado')" />
                                <x-text-input
                                    id="edit_state"
                                    name="state"
                                    type="text"
                                    maxlength="100"
                                    class="mt-1 block w-full"
                                    x-model="editBranch.state"
                                />
                            </div>
                            <div>
                                <x-input-label for="edit_postal_code" :value="__('C.P.')" />
                                <x-text-input
                                    id="edit_postal_code"
                                    name="postal_code"
                                    type="text"
                                    maxlength="15"
                                    class="mt-1 block w-full font-mono"
                                    x-model="editBranch.postal_code"
                                />
                            </div>
                        </div>

                        <!-- Dirección -->
                        <div class="sm:col-span-2">
                            <x-input-label for="edit_address" :value="__('Dirección (opcional)')" />
                            <x-text-input
                                id="edit_address"
                                name="address"
                                type="text"
                                maxlength="255"
                                class="mt-1 block w-full"
                                x-model="editBranch.address"
                            />
                            @if (old('_modal') === 'edit-branch')
                                <x-input-error :messages="$errors->get('address')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Es Matriz -->
                        <div class="sm:col-span-2 pt-1">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    name="is_main"
                                    value="1"
                                    x-model="editBranch.is_main"
                                    class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-offset-gray-900"
                                >
                                <span class="text-sm text-gray-700 dark:text-gray-300">
                                    {{ __('Marcar como sucursal Matriz de la empresa seleccionada') }}
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Actualizar sucursal') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: ELIMINAR SUCURSAL -->
        @can('branches.delete')
            <x-modal name="delete-branch" maxWidth="lg" focusable>
                <form method="POST" :action="`{{ url('/branches') }}/${deleteBranch.id}`" class="p-6">
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('¿Seguro que deseas eliminar esta sucursal?') }}
                    </h2>

                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Estás a punto de eliminar permanentemente la sucursal') }}
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="deleteBranch.name"></span>
                        (<span class="font-mono text-xs text-gray-800 dark:text-gray-200" x-text="deleteBranch.code"></span>).
                        {{ __('Si ya tiene usuarios o registros vinculados, el sistema impedirá el borrado para que la cambies a estatus Inactiva.') }}
                    </p>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-danger-button>
                            {{ __('Eliminar sucursal') }}
                        </x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    </div>
</x-app-layout>
