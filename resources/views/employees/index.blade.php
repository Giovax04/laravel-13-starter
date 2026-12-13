@php
    $hasFilters = $search !== '' || $companyId !== null || $type !== '' || $status !== '';

    $branchesForJs = $branches
        ->map(static fn ($b) => [
            'id' => (string) $b->id,
            'company_id' => (string) $b->company_id,
            'label' => $b->code.' — '.$b->name,
        ])
        ->values()
        ->all();

    $departmentsForJs = $departments
        ->map(static fn ($d) => [
            'id' => (string) $d->id,
            'company_id' => (string) $d->company_id,
            'branch_id' => $d->branch_id !== null ? (string) $d->branch_id : '',
            'label' => $d->code.' — '.$d->name,
        ])
        ->values()
        ->all();

    $defaultCreateCompanyId = (string) (old('_modal') === 'create-employee'
        ? old('company_id', $companies->first()?->id ?? '')
        : ($companies->first()?->id ?? ''));

    $defaultCreateBranchId = (string) (old('_modal') === 'create-employee'
        ? old('branch_id', '')
        : ($branches->firstWhere('company_id', (int) $defaultCreateCompanyId)?->id ?? ''));
@endphp

<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="$hasFilters
            ? [
                ['label' => __('Empleados'), 'href' => route('employees.index')],
                ['label' => $search !== '' ? __('Búsqueda: :term', ['term' => $search]) : __('Resultados filtrados')],
            ]
            : [
                ['label' => __('Empleados')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Empleados y Aspirantes') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Expediente integral de personal con clave ERP, identificadores fiscales, nómina y beneficiarios.') }}
                </p>
            </div>

            @can('employees.create')
                <x-primary-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-employee')"
                    class="gap-2"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('Nuevo expediente') }}</span>
                </x-primary-button>
            @endcan
        </div>
    </x-slot>

    <div
        class="py-6"
        x-data="{
            tableLoading: false,
            branchesList: @js($branchesForJs),
            departmentsList: @js($departmentsForJs),
            createCompanyId: @js($defaultCreateCompanyId),
            createBranchId: @js($defaultCreateBranchId),
            createDepartmentId: @js(old('_modal') === 'create-employee' ? (string) old('department_id', '') : ''),
            onCreateCompanyChange() {
                const firstBranch = this.branchesList.find(b => b.company_id === String(this.createCompanyId));
                this.createBranchId = firstBranch ? firstBranch.id : '';
                this.createDepartmentId = '';
            },
            onCreateBranchChange() {
                const currentDept = this.departmentsList.find(d => d.id === String(this.createDepartmentId));
                if (currentDept && currentDept.branch_id !== '' && currentDept.branch_id !== String(this.createBranchId)) {
                    this.createDepartmentId = '';
                }
            },
            deleteEmployee: {
                id: '',
                code: '',
                name: ''
            },
            openDelete(emp) {
                this.deleteEmployee = {
                    id: emp.id,
                    code: emp.code,
                    name: emp.name
                };
                $dispatch('open-modal', 'delete-employee');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Buscador y Filtros -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('employees.index') }}" x-on:submit="tableLoading = true" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                    <div class="{{ $companies->count() > 1 ? 'sm:col-span-2 lg:col-span-4' : 'sm:col-span-2 lg:col-span-6' }}">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar por clave ERP, nombre, apellidos, RFC, CURP o puesto..."
                            class="w-full"
                        />
                    </div>

                    @if ($companies->count() > 1)
                        <div class="lg:col-span-2">
                            <select
                                name="company_id"
                                aria-label="{{ __('Filtrar por empresa') }}"
                                class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm text-sm"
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

                    <div class="lg:col-span-2">
                        <select
                            name="type"
                            aria-label="{{ __('Filtrar por tipo') }}"
                            class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm text-sm"
                        >
                            <option value="">{{ __('Todos los tipos') }}</option>
                            @foreach ($types as $t)
                                <option value="{{ $t->value }}" @selected($type === $t->value)>
                                    {{ $t->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <select
                            name="status"
                            aria-label="{{ __('Filtrar por estatus') }}"
                            class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm text-sm"
                        >
                            <option value="">{{ __('Todos los estatus') }}</option>
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}" @selected($status === $st->value)>
                                    {{ $st->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-2 flex gap-2 justify-end">
                        <x-primary-button type="submit" class="gap-1.5 flex-1 sm:flex-initial">
                            <svg class="group-data-[loading=true]:hidden w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <span>{{ __('Buscar') }}</span>
                        </x-primary-button>

                        @if ($hasFilters)
                            <a
                                href="{{ route('employees.index') }}"
                                x-on:click="tableLoading = true"
                                title="{{ __('Limpiar filtros') }}"
                                class="inline-flex items-center justify-center px-3 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            >
                                <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabla de Empleados -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Clave ERP / Tipo</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Personal</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Ubicación</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">RFC / Usuario</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Estatus</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="6" x-show="tableLoading" x-cloak />

                        <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($employees as $employee)
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-md bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                                {{ $employee->code }}
                                            </span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium {{ $employee->type->badgeColor() }}">
                                                {{ $employee->type->label() }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            <a href="{{ route('employees.edit', $employee) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                                {{ $employee->full_name }}
                                            </a>
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $employee->position ?? ($employee->email ?? __('Sin puesto asignado')) }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-800 dark:text-gray-200">
                                            @if ($employee->company)
                                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $employee->company->code }}</span> &middot;
                                            @endif
                                            {{ $employee->branch?->name ?? '—' }}
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $employee->department?->name ?? __('Sin departamento') }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="font-mono text-xs text-gray-800 dark:text-gray-200">
                                            {{ $employee->rfc ?? __('Sin RFC') }}
                                        </div>
                                        @if ($employee->user)
                                            <div class="text-xs text-indigo-600 dark:text-indigo-400 font-mono">
                                                {{ '@'.$employee->user->username }}
                                            </div>
                                        @else
                                            <div class="text-xs text-gray-400 dark:text-gray-500">
                                                {{ __('Sin usuario web') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $employee->status->badgeColor() }}">
                                            {{ $employee->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <a
                                                href="{{ route('employees.edit', $employee) }}"
                                                title="{{ __('Abrir expediente completo') }}"
                                                aria-label="{{ __('Abrir expediente completo') }}"
                                                class="inline-flex items-center justify-center p-2 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 dark:text-gray-400 dark:hover:text-indigo-400 dark:hover:bg-indigo-500/10 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 transition-colors duration-150"
                                            >
                                                <span class="sr-only">{{ __('Abrir expediente completo') }}</span>
                                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                </svg>
                                            </a>

                                            @can('employees.delete')
                                                <x-icon-button
                                                    :label="__('Eliminar expediente')"
                                                    variant="danger"
                                                    action="openDelete"
                                                    :payload="[
                                                        'id' => $employee->id,
                                                        'code' => $employee->code,
                                                        'name' => $employee->full_name,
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
                                            :title="$hasFilters ? __('Sin resultados para tu búsqueda') : __('No hay expedientes registrados')"
                                            :description="$hasFilters
                                                ? __('No encontramos empleados ni aspirantes que coincidan con los filtros seleccionados.')
                                                : __('Registra el primer empleado o aspirante para abrir su expediente organizacional.')"
                                        >
                                            @if ($hasFilters)
                                                <x-slot name="action">
                                                    <a
                                                        href="{{ route('employees.index') }}"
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

                @if ($employees->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $employees->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: ALTA RÁPIDA DE EXPEDIENTE (EMPLEADO O ASPIRANTE) -->
        @can('employees.create')
            <x-modal name="create-employee" maxWidth="2xl" :show="$errors->any() && old('_modal') === 'create-employee'" focusable>
                <form method="POST" action="{{ route('employees.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-employee">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nuevo Expediente') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Captura los datos base del empleado o aspirante. Al guardar se abrirá su ficha completa para RFC, CURP, salarios y beneficiarios.') }}
                    </p>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- Tipo -->
                        <div>
                            <x-input-label for="create_type" :value="__('Tipo')" />
                            <select
                                id="create_type"
                                name="type"
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($types as $t)
                                    <option value="{{ $t->value }}" @selected((old('_modal') === 'create-employee' ? old('type', 'empleado') : 'empleado') === $t->value)>
                                        {{ $t->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('type')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Clave ERP -->
                        <div>
                            <x-input-label for="create_code" :value="__('Clave Personal (ERP)')" />
                            <x-text-input
                                id="create_code"
                                name="code"
                                type="text"
                                maxlength="20"
                                class="mt-1 block w-full font-mono uppercase"
                                :value="old('_modal') === 'create-employee' ? old('code') : ''"
                                placeholder="Ej. PER001"
                                required
                            />
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Estatus -->
                        <div>
                            <x-input-label for="create_status" :value="__('Estatus')" />
                            <select
                                id="create_status"
                                name="status"
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($statuses as $st)
                                    <option value="{{ $st->value }}" @selected((old('_modal') === 'create-employee' ? old('status', 'activo') : 'activo') === $st->value)>
                                        {{ $st->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('status')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Nombre(s) -->
                        <div>
                            <x-input-label for="create_first_name" :value="__('Nombre(s)')" />
                            <x-text-input
                                id="create_first_name"
                                name="first_name"
                                type="text"
                                maxlength="100"
                                class="mt-1 block w-full uppercase"
                                :value="old('_modal') === 'create-employee' ? old('first_name') : ''"
                                required
                            />
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('first_name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Apellido paterno -->
                        <div>
                            <x-input-label for="create_paternal_surname" :value="__('Apellido paterno')" />
                            <x-text-input
                                id="create_paternal_surname"
                                name="paternal_surname"
                                type="text"
                                maxlength="100"
                                class="mt-1 block w-full uppercase"
                                :value="old('_modal') === 'create-employee' ? old('paternal_surname') : ''"
                                required
                            />
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('paternal_surname')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Apellido materno -->
                        <div>
                            <x-input-label for="create_maternal_surname" :value="__('Apellido materno (opcional)')" />
                            <x-text-input
                                id="create_maternal_surname"
                                name="maternal_surname"
                                type="text"
                                maxlength="100"
                                class="mt-1 block w-full uppercase"
                                :value="old('_modal') === 'create-employee' ? old('maternal_surname') : ''"
                            />
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('maternal_surname')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Empresa -->
                        <div>
                            <x-input-label for="create_company_id" :value="__('Empresa')" />
                            <select
                                id="create_company_id"
                                name="company_id"
                                x-model="createCompanyId"
                                x-on:change="onCreateCompanyChange()"
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($companies as $comp)
                                    <option value="{{ $comp->id }}">
                                        {{ $comp->code }} — {{ $comp->trade_name }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('company_id')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Sucursal -->
                        <div>
                            <x-input-label for="create_branch_id" :value="__('Sucursal base')" />
                            <select
                                id="create_branch_id"
                                name="branch_id"
                                x-model="createBranchId"
                                x-on:change="onCreateBranchChange()"
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Selecciona sucursal...') }}</option>
                                <template x-for="b in branchesList.filter(item => item.company_id === String(createCompanyId))" :key="b.id">
                                    <option :value="b.id" x-text="b.label" :selected="b.id === String(createBranchId)"></option>
                                </template>
                            </select>
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Departamento (opcional) -->
                        <div>
                            <x-input-label for="create_department_id" :value="__('Departamento (opcional)')" />
                            <select
                                id="create_department_id"
                                name="department_id"
                                x-model="createDepartmentId"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Sin departamento...') }}</option>
                                <template x-for="d in departmentsList.filter(item => item.company_id === String(createCompanyId) && (item.branch_id === '' || item.branch_id === String(createBranchId)))" :key="d.id">
                                    <option :value="d.id" x-text="d.label" :selected="d.id === String(createDepartmentId)"></option>
                                </template>
                            </select>
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('department_id')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Puesto -->
                        <div class="sm:col-span-2">
                            <x-input-label for="create_position" :value="__('Puesto (opcional)')" />
                            <x-text-input
                                id="create_position"
                                name="position"
                                type="text"
                                maxlength="120"
                                class="mt-1 block w-full uppercase"
                                :value="old('_modal') === 'create-employee' ? old('position') : ''"
                                placeholder="EJ. EJECUTIVO COMERCIAL / AUXILIAR DE ALMACÉN"
                            />
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('position')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Fecha de Alta -->
                        <div>
                            <x-input-label for="create_hire_date" :value="__('Fecha de alta (opcional)')" />
                            <x-text-input
                                id="create_hire_date"
                                name="hire_date"
                                type="date"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-employee' ? old('hire_date') : ''"
                            />
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('hire_date')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Crear y abrir expediente') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: ELIMINAR EXPEDIENTE -->
        @can('employees.delete')
            <x-modal name="delete-employee" maxWidth="lg" focusable>
                <form method="POST" :action="`{{ url('/employees') }}/${deleteEmployee.id}`" class="p-6">
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('¿Seguro que deseas eliminar este expediente?') }}
                    </h2>

                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Estás a punto de eliminar permanentemente el expediente de') }}
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="deleteEmployee.name"></span>
                        (<span class="font-mono text-xs text-gray-800 dark:text-gray-200" x-text="deleteEmployee.code"></span>).
                        {{ __('Si ya tiene personal a su cargo o historial operativo, el sistema impedirá el borrado para que lo cambies a estatus Baja.') }}
                    </p>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-danger-button>
                            {{ __('Eliminar expediente') }}
                        </x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    </div>
</x-app-layout>
