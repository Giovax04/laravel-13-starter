@php
    $canEdit = auth()->user()->can('employees.edit');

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

    $managersForJs = $managers
        ->map(static fn ($m) => [
            'id' => (string) $m->id,
            'company_id' => (string) $m->company_id,
            'label' => $m->code.' — '.$m->full_name.($m->position ? ' ('.$m->position.')' : ''),
        ])
        ->values()
        ->all();

    $schedulesForJs = $workSchedules
        ->map(static fn ($ws) => [
            'id' => (string) $ws->id,
            'company_id' => (string) $ws->company_id,
            'label' => $ws->code.' — '.$ws->name.' ['.$ws->restDaysLabel().']',
        ])
        ->values()
        ->all();

    $initialBeneficiaries = old('beneficiaries');
    if (! is_array($initialBeneficiaries)) {
        $initialBeneficiaries = $employee->beneficiaries
            ->map(static fn ($b) => [
                'name' => $b->name,
                'relationship' => $b->relationship,
                'birth_date' => $b->birth_date?->format('Y-m-d') ?? '',
                'percentage' => (string) $b->percentage,
            ])
            ->values()
            ->all();
    }
@endphp

<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="[
            ['label' => __('Empleados'), 'href' => route('employees.index')],
            ['label' => $employee->code.' — '.$employee->full_name],
        ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                        {{ $employee->full_name }}
                    </h2>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-mono font-medium bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                        ERP: <strong>{{ $employee->code }}</strong>
                    </span>

                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $employee->type->badgeColor() }}">
                        {{ $employee->type->label() }}
                    </span>

                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $employee->status->badgeColor() }}">
                        {{ $employee->status->label() }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $employee->position ?? __('Sin puesto asignado') }}
                    @if ($employee->company)
                        &middot; {{ $employee->company->trade_name }}
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('employees.index') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>{{ __('Volver a empleados') }}</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- FORMULARIO 1: EXPEDIENTE INTEGRAL (ORGANIZACIÓN, PERSONAL Y NÓMINA ERP) -->
            <form
                method="POST"
                action="{{ route('employees.update', $employee) }}"
                class="space-y-6"
                x-data="{
                    branchesList: @js($branchesForJs),
                    departmentsList: @js($departmentsForJs),
                    managersList: @js($managersForJs),
                    schedulesList: @js($schedulesForJs),
                    companyId: @js((string) old('company_id', $employee->company_id)),
                    branchId: @js((string) old('branch_id', $employee->branch_id)),
                    departmentId: @js((string) old('department_id', $employee->department_id ?? '')),
                    workScheduleId: @js((string) old('work_schedule_id', $employee->work_schedule_id ?? '')),
                    managerId: @js((string) old('manager_id', $employee->manager_id ?? '')),
                    onCompanyChange() {
                        const firstBranch = this.branchesList.find(b => b.company_id === String(this.companyId));
                        this.branchId = firstBranch ? firstBranch.id : '';
                        this.departmentId = '';
                        this.workScheduleId = '';
                        this.managerId = '';
                    },
                    onBranchChange() {
                        const currentDept = this.departmentsList.find(d => d.id === String(this.departmentId));
                        if (currentDept && currentDept.branch_id !== '' && currentDept.branch_id !== String(this.branchId)) {
                            this.departmentId = '';
                        }
                    }
                }"
            >
                @csrf
                @method('PUT')

                <!-- TARJETA A: IDENTIDAD, ADSCRIPCIÓN Y CUENTA DE SISTEMA -->
                <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                    <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-800">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('1. Identidad, Adscripción Organizacional y Acceso') }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ __('Nombre separado para compatibilidad ERP, tipo (Aspirante o Empleado), ubicación y cuenta opcional de usuario.') }}
                        </p>
                    </div>

                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        <!-- Clave ERP -->
                        <div>
                            <x-input-label for="code" :value="__('Clave Personal (ERP)')" />
                            <x-text-input
                                id="code"
                                name="code"
                                type="text"
                                maxlength="20"
                                class="mt-1 block w-full font-mono uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('code', $employee->code)"
                                :disabled="! $canEdit"
                                required
                            />
                            <x-input-error :messages="$errors->get('code')" class="mt-2" />
                        </div>

                        <!-- Tipo -->
                        <div>
                            <x-input-label for="type" :value="__('Tipo de expediente')" />
                            <select
                                id="type"
                                name="type"
                                @disabled(! $canEdit)
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >
                                @foreach ($types as $t)
                                    <option value="{{ $t->value }}" @selected(old('type', $employee->type->value) === $t->value)>
                                        {{ $t->label() }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('type')" class="mt-2" />
                        </div>

                        <!-- Estatus -->
                        <div>
                            <x-input-label for="status" :value="__('Estatus')" />
                            <select
                                id="status"
                                name="status"
                                @disabled(! $canEdit)
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >
                                @foreach ($statuses as $st)
                                    <option value="{{ $st->value }}" @selected(old('status', $employee->status->value) === $st->value)>
                                        {{ $st->label() }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>

                        <!-- Usuario vinculado (opcional) -->
                        <div>
                            <x-input-label for="user_id" :value="__('Usuario del sistema (opcional)')" />
                            <select
                                id="user_id"
                                name="user_id"
                                @disabled(! $canEdit)
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >
                                <option value="">{{ __('Sin cuenta vinculada') }}</option>
                                @foreach ($linkableUsers as $usr)
                                    <option value="{{ $usr->id }}" @selected((int) old('user_id', $employee->user_id) === $usr->id)>
                                        {{ $usr->name }} ({{ '@'.$usr->username }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                        </div>

                        <!-- Nombre(s) -->
                        <div>
                            <x-input-label for="first_name" :value="__('Nombre(s)')" />
                            <x-text-input
                                id="first_name"
                                name="first_name"
                                type="text"
                                maxlength="100"
                                class="mt-1 block w-full uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('first_name', $employee->first_name)"
                                :disabled="! $canEdit"
                                required
                            />
                            <x-input-error :messages="$errors->get('first_name')" class="mt-2" />
                        </div>

                        <!-- Apellido Paterno -->
                        <div>
                            <x-input-label for="paternal_surname" :value="__('Apellido paterno')" />
                            <x-text-input
                                id="paternal_surname"
                                name="paternal_surname"
                                type="text"
                                maxlength="100"
                                class="mt-1 block w-full uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('paternal_surname', $employee->paternal_surname)"
                                :disabled="! $canEdit"
                                required
                            />
                            <x-input-error :messages="$errors->get('paternal_surname')" class="mt-2" />
                        </div>

                        <!-- Apellido Materno -->
                        <div>
                            <x-input-label for="maternal_surname" :value="__('Apellido materno (opcional)')" />
                            <x-text-input
                                id="maternal_surname"
                                name="maternal_surname"
                                type="text"
                                maxlength="100"
                                class="mt-1 block w-full uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('maternal_surname', $employee->maternal_surname)"
                                :disabled="! $canEdit"
                            />
                            <x-input-error :messages="$errors->get('maternal_surname')" class="mt-2" />
                        </div>

                        <!-- Puesto -->
                        <div>
                            <x-input-label for="position" :value="__('Puesto (opcional)')" />
                            <x-text-input
                                id="position"
                                name="position"
                                type="text"
                                maxlength="120"
                                class="mt-1 block w-full uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('position', $employee->position)"
                                :disabled="! $canEdit"
                            />
                            <x-input-error :messages="$errors->get('position')" class="mt-2" />
                        </div>

                        <!-- Empresa -->
                        <div>
                            <x-input-label for="company_id" :value="__('Empresa')" />
                            <select
                                id="company_id"
                                name="company_id"
                                x-model="companyId"
                                x-on:change="onCompanyChange()"
                                @disabled(! $canEdit)
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >
                                @foreach ($companies as $comp)
                                    <option value="{{ $comp->id }}">
                                        {{ $comp->code }} — {{ $comp->trade_name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('company_id')" class="mt-2" />
                        </div>

                        <!-- Sucursal -->
                        <div>
                            <x-input-label for="branch_id" :value="__('Sucursal base')" />
                            <select
                                id="branch_id"
                                name="branch_id"
                                x-model="branchId"
                                x-on:change="onBranchChange()"
                                @disabled(! $canEdit)
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >
                                <option value="">{{ __('Selecciona sucursal...') }}</option>
                                <template x-for="b in branchesList.filter(item => item.company_id === String(companyId))" :key="b.id">
                                    <option :value="b.id" x-text="b.label" :selected="b.id === String(branchId)"></option>
                                </template>
                            </select>
                            <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                        </div>

                        <!-- Departamento -->
                        <div>
                            <x-input-label for="department_id" :value="__('Departamento (opcional)')" />
                            <select
                                id="department_id"
                                name="department_id"
                                x-model="departmentId"
                                @disabled(! $canEdit)
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >
                                <option value="">{{ __('Sin departamento...') }}</option>
                                <template x-for="d in departmentsList.filter(item => item.company_id === String(companyId) && (item.branch_id === '' || item.branch_id === String(branchId)))" :key="d.id">
                                    <option :value="d.id" x-text="d.label" :selected="d.id === String(departmentId)"></option>
                                </template>
                            </select>
                            <x-input-error :messages="$errors->get('department_id')" class="mt-2" />
                        </div>

                        <!-- Jefe Directo -->
                        <div>
                            <x-input-label for="manager_id" :value="__('Jefe directo (opcional)')" />
                            <select
                                id="manager_id"
                                name="manager_id"
                                x-model="managerId"
                                @disabled(! $canEdit)
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >
                                <option value="">{{ __('Sin jefe directo...') }}</option>
                                <template x-for="m in managersList.filter(item => item.company_id === String(companyId))" :key="m.id">
                                    <option :value="m.id" x-text="m.label" :selected="m.id === String(managerId)"></option>
                                </template>
                            </select>
                            <x-input-error :messages="$errors->get('manager_id')" class="mt-2" />
                        </div>
                    </div>
                </div>

                <!-- TARJETA B: IDENTIFICADORES OFICIALES Y DATOS PERSONALES -->
                <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                    <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-800">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('2. Identificadores Oficiales y Datos Personales (Opcionales)') }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ __('RFC, CURP, NSS (IMSS), datos demográficos y contacto.') }}
                        </p>
                    </div>

                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        <!-- RFC -->
                        <div>
                            <x-input-label for="rfc" :value="__('RFC')" />
                            <x-text-input
                                id="rfc"
                                name="rfc"
                                type="text"
                                maxlength="13"
                                class="mt-1 block w-full font-mono uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('rfc', $employee->rfc)"
                                :disabled="! $canEdit"
                                placeholder="GODE561231GR8"
                            />
                            <x-input-error :messages="$errors->get('rfc')" class="mt-2" />
                        </div>

                        <!-- CURP -->
                        <div>
                            <x-input-label for="curp" :value="__('CURP')" />
                            <x-text-input
                                id="curp"
                                name="curp"
                                type="text"
                                maxlength="18"
                                class="mt-1 block w-full font-mono uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('curp', $employee->curp)"
                                :disabled="! $canEdit"
                                placeholder="18 caracteres"
                            />
                            <x-input-error :messages="$errors->get('curp')" class="mt-2" />
                        </div>

                        <!-- NSS -->
                        <div>
                            <x-input-label for="nss" :value="__('NSS / IMSS')" />
                            <x-text-input
                                id="nss"
                                name="nss"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="11"
                                x-on:input="$el.value = $el.value.replace(/\D+/g, '')"
                                class="mt-1 block w-full font-mono disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('nss', $employee->nss)"
                                :disabled="! $canEdit"
                                placeholder="11 dígitos numéricos"
                            />
                            <x-input-error :messages="$errors->get('nss')" class="mt-2" />
                        </div>

                        <!-- Fecha de nacimiento -->
                        <div>
                            <x-input-label for="birth_date" :value="__('Fecha de nacimiento')" />
                            <x-text-input
                                id="birth_date"
                                name="birth_date"
                                type="date"
                                class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('birth_date', $employee->birth_date?->format('Y-m-d'))"
                                :disabled="! $canEdit"
                            />
                            <x-input-error :messages="$errors->get('birth_date')" class="mt-2" />
                        </div>

                        <!-- Sexo -->
                        <div>
                            <x-input-label for="gender" :value="__('Sexo')" />
                            <select
                                id="gender"
                                name="gender"
                                @disabled(! $canEdit)
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >
                                <option value="">{{ __('Sin especificar...') }}</option>
                                @foreach ($genders as $val => $label)
                                    <option value="{{ $val }}" @selected((string) old('gender', (string) $employee->gender) === $val)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('gender')" class="mt-2" />
                        </div>

                        <!-- Estado Civil -->
                        <div>
                            <x-input-label for="marital_status" :value="__('Estado civil')" />
                            <select
                                id="marital_status"
                                name="marital_status"
                                @disabled(! $canEdit)
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >
                                <option value="">{{ __('Sin especificar...') }}</option>
                                @foreach ($maritalStatuses as $val => $label)
                                    <option value="{{ $val }}" @selected((string) old('marital_status', (string) $employee->marital_status) === $val)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('marital_status')" class="mt-2" />
                        </div>

                        <!-- Correo -->
                        <div>
                            <x-input-label for="email" :value="__('Correo electrónico')" />
                            <x-text-input
                                id="email"
                                name="email"
                                type="email"
                                maxlength="150"
                                class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('email', $employee->email)"
                                :disabled="! $canEdit"
                            />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <!-- Teléfono -->
                        <div>
                            <x-input-label for="phone" :value="__('Teléfono')" />
                            <x-text-input
                                id="phone"
                                name="phone"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="15"
                                x-on:input="$el.value = $el.value.replace(/\D+/g, '')"
                                class="mt-1 block w-full font-mono disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('phone', $employee->phone)"
                                :disabled="! $canEdit"
                                placeholder="Ej. 9991234567"
                            />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>

                        <!-- Notas -->
                        <div class="sm:col-span-2 lg:col-span-4">
                            <x-input-label for="notes" :value="__('Observaciones / Notas del expediente')" />
                            <textarea
                                id="notes"
                                name="notes"
                                rows="2"
                                @disabled(! $canEdit)
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >{{ old('notes', $employee->notes) }}</textarea>
                            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                        </div>
                    </div>
                </div>

                <!-- TARJETA C: CONTRATACIÓN, SALARIOS Y BANCO ERP -->
                <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                    <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-800">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('3. Contratación, Fechas, Salarios y Pago Bancario (ERP)') }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ __('TipoContrato, Jornada, Periodo de pago, fechas laborales, Sueldo Diario, SDI, PersonalBanco y PersonalCuenta.') }}
                        </p>
                    </div>

                    <div class="p-6 space-y-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                            <!-- Tipo Contrato -->
                            <div>
                                <x-input-label for="contract_type" :value="__('Tipo Contrato')" />
                                <select
                                    id="contract_type"
                                    name="contract_type"
                                    @disabled(! $canEdit)
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                >
                                    <option value="">{{ __('Sin especificar...') }}</option>
                                    @foreach ($contractTypes as $val => $label)
                                        <option value="{{ $val }}" @selected((string) old('contract_type', (string) $employee->contract_type) === $val)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('contract_type')" class="mt-2" />
                            </div>

                            <!-- Tipo de Jornada -->
                            <div>
                                <x-input-label for="workday_type" :value="__('Tipo de jornada')" />
                                <select
                                    id="workday_type"
                                    name="workday_type"
                                    @disabled(! $canEdit)
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                >
                                    <option value="">{{ __('Sin especificar...') }}</option>
                                    @foreach ($workdayTypes as $val => $label)
                                        <option value="{{ $val }}" @selected((string) old('workday_type', (string) $employee->workday_type) === $val)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('workday_type')" class="mt-2" />
                            </div>

                            <!-- Esquema de Días de Descanso (Vacaciones / Calendario) -->
                            <div>
                                <x-input-label for="work_schedule_id" :value="__('Días de descanso (Jornada)')" />
                                <select
                                    id="work_schedule_id"
                                    name="work_schedule_id"
                                    x-model="workScheduleId"
                                    @disabled(! $canEdit)
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                >
                                    <option value="">{{ __('Predeterminada de la empresa') }}</option>
                                    <template x-for="ws in schedulesList.filter(item => item.company_id === String(companyId))" :key="ws.id">
                                        <option :value="ws.id" x-text="ws.label" :selected="ws.id === String(workScheduleId)"></option>
                                    </template>
                                </select>
                                <x-input-error :messages="$errors->get('work_schedule_id')" class="mt-2" />
                            </div>

                            <!-- PeriodoTipo (cada cuánto se le paga) -->
                            <div>
                                <x-input-label for="period_type" :value="__('Periodo de pago')" />
                                <select
                                    id="period_type"
                                    name="period_type"
                                    @disabled(! $canEdit)
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                >
                                    <option value="">{{ __('Sin especificar...') }}</option>
                                    @foreach ($periodTypes as $val => $label)
                                        <option value="{{ $val }}" @selected((string) old('period_type', (string) $employee->period_type) === $val)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('period_type')" class="mt-2" />
                            </div>

                            <!-- Sueldo Diario -->
                            <div>
                                <x-input-label for="daily_salary" :value="__('Sueldo diario')" />
                                <x-text-input
                                    id="daily_salary"
                                    name="daily_salary"
                                    type="number"
                                    inputmode="decimal"
                                    step="0.01"
                                    min="0"
                                    class="mt-1 block w-full font-mono disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                    :value="old('daily_salary', $employee->daily_salary)"
                                    :disabled="! $canEdit"
                                    placeholder="0.00"
                                />
                                <x-input-error :messages="$errors->get('daily_salary')" class="mt-2" />
                            </div>

                            <!-- SDI -->
                            <div>
                                <x-input-label for="sdi" :value="__('SDI (Salario Diario Integrado)')" />
                                <x-text-input
                                    id="sdi"
                                    name="sdi"
                                    type="number"
                                    inputmode="decimal"
                                    step="0.0001"
                                    min="0"
                                    class="mt-1 block w-full font-mono disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                    :value="old('sdi', $employee->sdi)"
                                    :disabled="! $canEdit"
                                    placeholder="0.0000"
                                />
                                <x-input-error :messages="$errors->get('sdi')" class="mt-2" />
                            </div>

                            <!-- Fecha Alta -->
                            <div>
                                <x-input-label for="hire_date" :value="__('Fecha de alta')" />
                                <x-text-input
                                    id="hire_date"
                                    name="hire_date"
                                    type="date"
                                    class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                    :value="old('hire_date', $employee->hire_date?->format('Y-m-d'))"
                                    :disabled="! $canEdit"
                                />
                                <x-input-error :messages="$errors->get('hire_date')" class="mt-2" />
                            </div>

                            <!-- Fecha Antigüedad -->
                            <div>
                                <x-input-label for="seniority_date" :value="__('Fecha de antigüedad')" />
                                <x-text-input
                                    id="seniority_date"
                                    name="seniority_date"
                                    type="date"
                                    class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                    :value="old('seniority_date', $employee->seniority_date?->format('Y-m-d'))"
                                    :disabled="! $canEdit"
                                />
                                <x-input-error :messages="$errors->get('seniority_date')" class="mt-2" />
                            </div>

                            <!-- Fecha Baja -->
                            <div>
                                <x-input-label for="termination_date" :value="__('Fecha de baja')" />
                                <x-text-input
                                    id="termination_date"
                                    name="termination_date"
                                    type="date"
                                    class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                    :value="old('termination_date', $employee->termination_date?->format('Y-m-d'))"
                                    :disabled="! $canEdit"
                                />
                                <x-input-error :messages="$errors->get('termination_date')" class="mt-2" />
                            </div>

                            <!-- FormaPago -->
                            <div>
                                <x-input-label for="payment_method" :value="__('FormaPago')" />
                                <select
                                    id="payment_method"
                                    name="payment_method"
                                    @disabled(! $canEdit)
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                >
                                    <option value="">{{ __('Usar predeterminada de empresa...') }}</option>
                                    @foreach ($paymentMethods as $val => $label)
                                        <option value="{{ $val }}" @selected((string) old('payment_method', (string) $employee->payment_method) === $val)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('payment_method')" class="mt-2" />
                            </div>

                            <!-- PersonalBanco -->
                            <div>
                                <x-input-label for="bank_name" :value="__('Banco del empleado (PersonalBanco)')" />
                                <x-text-input
                                    id="bank_name"
                                    name="bank_name"
                                    type="text"
                                    maxlength="80"
                                    class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                    :value="old('bank_name', $employee->bank_name)"
                                    :disabled="! $canEdit"
                                    placeholder="Ej. BBVA / Banorte"
                                />
                                <x-input-error :messages="$errors->get('bank_name')" class="mt-2" />
                            </div>

                            <!-- PersonalCuenta -->
                            <div>
                                <x-input-label for="bank_account" :value="__('Cuenta o CLABE (PersonalCuenta)')" />
                                <x-text-input
                                    id="bank_account"
                                    name="bank_account"
                                    type="text"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    maxlength="18"
                                    x-on:input="$el.value = $el.value.replace(/\D+/g, '')"
                                    class="mt-1 block w-full font-mono disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                    :value="old('bank_account', $employee->bank_account)"
                                    :disabled="! $canEdit"
                                    placeholder="Solo dígitos (máx. 18)"
                                />
                                <x-input-error :messages="$errors->get('bank_account')" class="mt-2" />
                            </div>

                            <!-- CtaDinero Pagadora -->
                            <div>
                                <x-input-label for="treasury_account_code" :value="__('CtaDinero pagadora (opcional)')" />
                                <x-text-input
                                    id="treasury_account_code"
                                    name="treasury_account_code"
                                    type="text"
                                    maxlength="20"
                                    class="mt-1 block w-full font-mono uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                    :value="old('treasury_account_code', $employee->treasury_account_code)"
                                    :disabled="! $canEdit"
                                    placeholder="Ej. BANCO01"
                                />
                                <x-input-error :messages="$errors->get('treasury_account_code')" class="mt-2" />
                            </div>
                        </div>

                        @can('employees.edit')
                            <div class="flex items-center justify-end pt-3 border-t border-gray-100 dark:border-gray-800">
                                <x-primary-button>
                                    {{ __('Guardar datos del expediente') }}
                                </x-primary-button>
                            </div>
                        @endcan
                    </div>
                </div>
            </form>

            <!-- FORMULARIO 2 / TARJETA D: BENEFICIARIOS DESIGNADOS -->
            <div
                class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl"
                x-data="{
                    rows: @js($initialBeneficiaries),
                    get totalPercentage() {
                        return this.rows.reduce((sum, row) => {
                            const num = parseFloat(row.percentage);
                            return sum + (isNaN(num) ? 0 : num);
                        }, 0);
                    },
                    addRow() {
                        if (this.rows.length >= 10) {
                            return;
                        }
                        const remaining = Math.max(0, +(100 - this.totalPercentage).toFixed(2));
                        this.rows.push({
                            name: '',
                            relationship: 'CÓNYUGE',
                            birth_date: '',
                            percentage: remaining > 0 ? String(remaining) : ''
                        });
                    },
                    removeRow(index) {
                        this.rows.splice(index, 1);
                    }
                }"
            >
                <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('4. Beneficiarios Designados (Opcionales)') }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ __('Registra uno o más beneficiarios con parentesco, fecha de nacimiento y porcentaje (máximo 100% acumulado).') }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <span
                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-mono font-medium"
                            :class="totalPercentage > 100.001
                                ? 'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300'
                                : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200'"
                        >
                            {{ __('Total:') }}&nbsp;<span x-text="totalPercentage.toFixed(2)"></span>%
                        </span>

                        @can('employees.edit')
                            <button
                                type="button"
                                x-on:click="addRow()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-500/15 dark:hover:bg-indigo-500/25 text-indigo-700 dark:text-indigo-300 rounded-lg text-xs font-semibold transition-colors"
                            >
                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>{{ __('Agregar beneficiario') }}</span>
                            </button>
                        @endcan
                    </div>
                </div>

                <form method="POST" action="{{ route('employees.beneficiaries.update', $employee) }}" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <template x-if="rows.length === 0">
                        <div class="py-6 text-center text-sm text-gray-500 dark:text-gray-400 border border-dashed border-gray-200 dark:border-gray-800 rounded-xl">
                            {{ __('No hay beneficiarios registrados en este expediente.') }}
                        </div>
                    </template>

                    <div class="space-y-3">
                        <template x-for="(row, index) in rows" :key="index">
                            <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-950/40 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                <!-- Nombre -->
                                <div class="sm:col-span-4">
                                    <label class="block font-medium text-xs text-gray-700 dark:text-gray-300">
                                        {{ __('Nombre del beneficiario') }} #<span x-text="index + 1"></span>
                                    </label>
                                    <input
                                        type="text"
                                        :name="`beneficiaries[${index}][name]`"
                                        x-model="row.name"
                                        maxlength="100"
                                        @disabled(! $canEdit)
                                        required
                                        class="mt-1 block w-full text-sm uppercase bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                    >
                                </div>

                                <!-- Parentesco -->
                                <div class="sm:col-span-3">
                                    <label class="block font-medium text-xs text-gray-700 dark:text-gray-300">
                                        {{ __('Parentesco') }}
                                    </label>
                                    <select
                                        :name="`beneficiaries[${index}][relationship]`"
                                        x-model="row.relationship"
                                        @disabled(! $canEdit)
                                        required
                                        class="mt-1 block w-full text-sm uppercase bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                    >
                                        @foreach ($beneficiaryRelationships as $val => $label)
                                            <option value="{{ $val }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Nacimiento -->
                                <div class="sm:col-span-2">
                                    <label class="block font-medium text-xs text-gray-700 dark:text-gray-300">
                                        {{ __('Nacimiento (opc.)') }}
                                    </label>
                                    <input
                                        type="date"
                                        :name="`beneficiaries[${index}][birth_date]`"
                                        x-model="row.birth_date"
                                        @disabled(! $canEdit)
                                        class="mt-1 block w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                    >
                                </div>

                                <!-- Porcentaje -->
                                <div class="sm:col-span-2">
                                    <label class="block font-medium text-xs text-gray-700 dark:text-gray-300">
                                        {{ __('Porcentaje (%)') }}
                                    </label>
                                    <input
                                        type="number"
                                        inputmode="decimal"
                                        step="0.01"
                                        min="0.01"
                                        max="100"
                                        :name="`beneficiaries[${index}][percentage]`"
                                        x-model="row.percentage"
                                        @disabled(! $canEdit)
                                        required
                                        class="mt-1 block w-full text-sm font-mono bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                    >
                                </div>

                                @can('employees.edit')
                                    <div class="sm:col-span-1 flex justify-end pb-0.5">
                                        <button
                                            type="button"
                                            x-on:click="removeRow(index)"
                                            title="{{ __('Quitar beneficiario') }}"
                                            aria-label="{{ __('Quitar beneficiario') }}"
                                            class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:text-red-400 dark:hover:bg-red-500/10 transition-colors"
                                        >
                                            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                        </button>
                                    </div>
                                @endcan
                            </div>
                        </template>
                    </div>

                    <x-input-error :messages="$errors->get('beneficiaries')" class="mt-2" />

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            @if ($employee->updatedBy)
                                {{ __('Última actualización del expediente por :name (:date)', [
                                    'name' => $employee->updatedBy->name,
                                    'date' => $employee->updated_at?->format('d/m/Y H:i'),
                                ]) }}
                            @endif
                        </div>

                        @can('employees.edit')
                            <x-primary-button>
                                {{ __('Guardar beneficiarios') }}
                            </x-primary-button>
                        @endcan
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
