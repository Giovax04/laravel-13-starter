<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="($search !== '' || $companyId !== null)
            ? [
                ['label' => __('Departamentos'), 'href' => route('departments.index')],
                ['label' => $search !== '' ? __('Búsqueda: :term', ['term' => $search]) : __('Filtro por empresa')],
            ]
            : [
                ['label' => __('Departamentos')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Departamentos') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Catálogo de áreas organizacionales con clave ERP, aplicables a toda la empresa o a una sucursal específica.') }}
                </p>
            </div>

            @can('departments.create')
                <x-primary-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-department')"
                    class="gap-2"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('Nuevo departamento') }}</span>
                </x-primary-button>
            @endcan
        </div>
    </x-slot>

    @php
        $branchesForJs = $branches
            ->map(static fn ($b) => [
                'id' => (string) $b->id,
                'company_id' => (string) $b->company_id,
                'label' => $b->code.' — '.$b->name,
            ])
            ->values()
            ->all();

        $defaultCreateCompanyId = (string) (old('_modal') === 'create-department'
            ? old('company_id', $companies->first()?->id ?? '')
            : ($companies->first()?->id ?? ''));
    @endphp

    <div
        class="py-6"
        x-data="{
            tableLoading: false,
            branchesList: @js($branchesForJs),
            createCompanyId: @js($defaultCreateCompanyId),
            createBranchId: @js(old('_modal') === 'create-department' ? (string) old('branch_id', '') : ''),
            editDepartment: {
                id: @js(old('_modal') === 'edit-department' ? (string) old('department_id', '') : ''),
                company_id: @js(old('_modal') === 'edit-department' ? (string) old('company_id', '') : ''),
                branch_id: @js(old('_modal') === 'edit-department' ? (string) old('branch_id', '') : ''),
                code: @js(old('_modal') === 'edit-department' ? (string) old('code', '') : ''),
                name: @js(old('_modal') === 'edit-department' ? (string) old('name', '') : ''),
                description: @js(old('_modal') === 'edit-department' ? (string) old('description', '') : ''),
                is_active: @js(old('_modal') === 'edit-department' ? (string) old('is_active', '1') : '1')
            },
            openEdit(dept) {
                this.editDepartment = {
                    id: String(dept.id),
                    company_id: String(dept.company_id),
                    branch_id: dept.branch_id ? String(dept.branch_id) : '',
                    code: dept.code,
                    name: dept.name,
                    description: dept.description ?? '',
                    is_active: dept.is_active ? '1' : '0'
                };
                $dispatch('open-modal', 'edit-department');
            },
            deleteDepartment: {
                id: '',
                code: '',
                name: ''
            },
            openDelete(dept) {
                this.deleteDepartment = {
                    id: dept.id,
                    code: dept.code,
                    name: dept.name
                };
                $dispatch('open-modal', 'delete-department');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Buscador y Filtro por Empresa -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('departments.index') }}" x-on:submit="tableLoading = true" class="flex flex-col lg:flex-row gap-3">
                    <div class="flex-1">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar por clave ERP, nombre de departamento o descripción..."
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
                                href="{{ route('departments.index') }}"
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

            <!-- Tabla de Departamentos -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Clave ERP</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Departamento</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Alcance</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Estatus</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="5" x-show="tableLoading" x-cloak />

                        <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($departments as $department)
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                            {{ $department->code }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $department->name }}
                                        </div>
                                        @if ($department->description)
                                            <div class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-sm">
                                                {{ $department->description }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($department->company)
                                            <div class="text-sm font-medium text-gray-800 dark:text-gray-200">
                                                {{ $department->company->trade_name }}
                                                <span class="font-mono text-xs text-gray-400 dark:text-gray-500">({{ $department->company->code }})</span>
                                            </div>
                                        @endif
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            @if ($department->branch)
                                                {{ __('Sucursal:') }} {{ $department->branch->name }}
                                            @else
                                                {{ __('Toda la empresa (General)') }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($department->is_active)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300">
                                                {{ __('Activo') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300">
                                                {{ __('Inactivo') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            @can('departments.edit')
                                                <x-icon-button
                                                    :label="__('Editar departamento')"
                                                    action="openEdit"
                                                    :payload="[
                                                        'id' => $department->id,
                                                        'company_id' => $department->company_id,
                                                        'branch_id' => $department->branch_id,
                                                        'code' => $department->code,
                                                        'name' => $department->name,
                                                        'description' => $department->description,
                                                        'is_active' => $department->is_active,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan

                                            @can('departments.delete')
                                                <x-icon-button
                                                    :label="__('Eliminar departamento')"
                                                    variant="danger"
                                                    action="openDelete"
                                                    :payload="[
                                                        'id' => $department->id,
                                                        'code' => $department->code,
                                                        'name' => $department->name,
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
                                    <td colspan="5">
                                        <x-empty-state
                                            :title="($search !== '' || $companyId !== null) ? __('Sin resultados para tu búsqueda') : __('No hay departamentos registrados')"
                                            :description="($search !== '' || $companyId !== null)
                                                ? __('No encontramos departamentos que coincidan con los filtros aplicados.')
                                                : __('Comienza registrando el primer departamento organizacional.')"
                                        >
                                            @if ($search !== '' || $companyId !== null)
                                                <x-slot name="action">
                                                    <a
                                                        href="{{ route('departments.index') }}"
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

                @if ($departments->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $departments->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: CREAR DEPARTAMENTO -->
        @can('departments.create')
            <x-modal name="create-department" maxWidth="xl" :show="$errors->any() && old('_modal') === 'create-department'" focusable>
                <form method="POST" action="{{ route('departments.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-department">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nuevo Departamento') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Registra un área organizacional. Puedes asignarla a toda la empresa o a una sucursal puntual.') }}
                    </p>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Empresa -->
                        <div>
                            <x-input-label for="create_company_id" :value="__('Empresa')" />
                            <select
                                id="create_company_id"
                                name="company_id"
                                x-model="createCompanyId"
                                x-on:change="createBranchId = ''"
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($companies as $comp)
                                    <option value="{{ $comp->id }}">
                                        {{ $comp->code }} — {{ $comp->trade_name }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-department')
                                <x-input-error :messages="$errors->get('company_id')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Sucursal (opcional, reactiva por empresa) -->
                        <div>
                            <x-input-label for="create_branch_id" :value="__('Sucursal (opcional)')" />
                            <select
                                id="create_branch_id"
                                name="branch_id"
                                x-model="createBranchId"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Toda la empresa (General)') }}</option>
                                <template x-for="branchItem in branchesList.filter(b => b.company_id === String(createCompanyId))" :key="branchItem.id">
                                    <option :value="branchItem.id" x-text="branchItem.label" :selected="branchItem.id === String(createBranchId)"></option>
                                </template>
                            </select>
                            @if (old('_modal') === 'create-department')
                                <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Clave ERP -->
                        <div>
                            <x-input-label for="create_code" :value="__('Clave Departamento (ERP)')" />
                            <x-text-input
                                id="create_code"
                                name="code"
                                type="text"
                                maxlength="20"
                                class="mt-1 block w-full font-mono uppercase"
                                :value="old('_modal') === 'create-department' ? old('code') : ''"
                                placeholder="Ej. VENTAS o ALM"
                                required
                            />
                            @if (old('_modal') === 'create-department')
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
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
                                <option value="1" @selected(old('_modal') !== 'create-department' || (string) old('is_active', '1') === '1')>{{ __('Activo') }}</option>
                                <option value="0" @selected(old('_modal') === 'create-department' && (string) old('is_active') === '0')>{{ __('Inactivo') }}</option>
                            </select>
                            @if (old('_modal') === 'create-department')
                                <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Nombre -->
                        <div class="sm:col-span-2">
                            <x-input-label for="create_name" :value="__('Nombre del departamento')" />
                            <x-text-input
                                id="create_name"
                                name="name"
                                type="text"
                                maxlength="150"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-department' ? old('name') : ''"
                                placeholder="Ej. Almacén y Logística"
                                required
                            />
                            @if (old('_modal') === 'create-department')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Descripción -->
                        <div class="sm:col-span-2">
                            <x-input-label for="create_description" :value="__('Descripción (opcional)')" />
                            <x-text-input
                                id="create_description"
                                name="description"
                                type="text"
                                maxlength="255"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-department' ? old('description') : ''"
                            />
                            @if (old('_modal') === 'create-department')
                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Guardar departamento') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: EDITAR DEPARTAMENTO -->
        @can('departments.edit')
            <x-modal name="edit-department" maxWidth="xl" :show="$errors->any() && old('_modal') === 'edit-department'" focusable>
                <form method="POST" :action="`{{ url('/departments') }}/${editDepartment.id}`" class="p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-department">
                    <input type="hidden" name="department_id" x-model="editDepartment.id">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Editar Departamento') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Actualiza los datos, alcance o estatus del departamento.') }}
                    </p>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Empresa -->
                        <div>
                            <x-input-label for="edit_company_id" :value="__('Empresa')" />
                            <select
                                id="edit_company_id"
                                name="company_id"
                                x-model="editDepartment.company_id"
                                x-on:change="editDepartment.branch_id = ''"
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($companies as $comp)
                                    <option value="{{ $comp->id }}">
                                        {{ $comp->code }} — {{ $comp->trade_name }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'edit-department')
                                <x-input-error :messages="$errors->get('company_id')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Sucursal (opcional, reactiva por empresa) -->
                        <div>
                            <x-input-label for="edit_branch_id" :value="__('Sucursal (opcional)')" />
                            <select
                                id="edit_branch_id"
                                name="branch_id"
                                x-model="editDepartment.branch_id"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Toda la empresa (General)') }}</option>
                                <template x-for="branchItem in branchesList.filter(b => b.company_id === String(editDepartment.company_id))" :key="branchItem.id">
                                    <option :value="branchItem.id" x-text="branchItem.label" :selected="branchItem.id === String(editDepartment.branch_id)"></option>
                                </template>
                            </select>
                            @if (old('_modal') === 'edit-department')
                                <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Clave ERP -->
                        <div>
                            <x-input-label for="edit_code" :value="__('Clave Departamento (ERP)')" />
                            <x-text-input
                                id="edit_code"
                                name="code"
                                type="text"
                                maxlength="20"
                                class="mt-1 block w-full font-mono uppercase"
                                x-model="editDepartment.code"
                                required
                            />
                            @if (old('_modal') === 'edit-department')
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Estatus -->
                        <div>
                            <x-input-label for="edit_is_active" :value="__('Estatus')" />
                            <select
                                id="edit_is_active"
                                name="is_active"
                                x-model="editDepartment.is_active"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="1">{{ __('Activo') }}</option>
                                <option value="0">{{ __('Inactivo') }}</option>
                            </select>
                            @if (old('_modal') === 'edit-department')
                                <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Nombre -->
                        <div class="sm:col-span-2">
                            <x-input-label for="edit_name" :value="__('Nombre del departamento')" />
                            <x-text-input
                                id="edit_name"
                                name="name"
                                type="text"
                                maxlength="150"
                                class="mt-1 block w-full"
                                x-model="editDepartment.name"
                                required
                            />
                            @if (old('_modal') === 'edit-department')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Descripción -->
                        <div class="sm:col-span-2">
                            <x-input-label for="edit_description" :value="__('Descripción (opcional)')" />
                            <x-text-input
                                id="edit_description"
                                name="description"
                                type="text"
                                maxlength="255"
                                class="mt-1 block w-full"
                                x-model="editDepartment.description"
                            />
                            @if (old('_modal') === 'edit-department')
                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Actualizar departamento') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: ELIMINAR DEPARTAMENTO -->
        @can('departments.delete')
            <x-modal name="delete-department" maxWidth="lg" focusable>
                <form method="POST" :action="`{{ url('/departments') }}/${deleteDepartment.id}`" class="p-6">
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('¿Seguro que deseas eliminar este departamento?') }}
                    </h2>

                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Estás a punto de eliminar permanentemente el departamento') }}
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="deleteDepartment.name"></span>
                        (<span class="font-mono text-xs text-gray-800 dark:text-gray-200" x-text="deleteDepartment.code"></span>).
                        {{ __('Si ya tiene empleados asociados, el sistema impedirá el borrado para que lo cambies a estatus Inactivo.') }}
                    </p>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-danger-button>
                            {{ __('Eliminar departamento') }}
                        </x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    </div>
</x-app-layout>
