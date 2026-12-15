@php
    $hasFilters = ($search !== '' || $statusFilter !== '' || $typeFilter !== '');
    $actor = auth()->user();
    $defaultEmployeeId = (string) (old('_modal') === 'create-leave'
        ? old('employee_id', $eligibleEmployees->first()?->id ?? '')
        : ($eligibleEmployees->first()?->id ?? ''));
    $defaultPeriodId = $defaultEmployeeId !== '' && isset($employeesMeta[$defaultEmployeeId])
        ? (string) (old('_modal') === 'create-leave'
            ? old('vacation_balance_id', $employeesMeta[$defaultEmployeeId]['default_period_id'])
            : $employeesMeta[$defaultEmployeeId]['default_period_id'])
        : '';
@endphp

<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="($hasFilters || $tab !== 'requests')
            ? [
                ['label' => __('Vacaciones y Permisos'), 'href' => route('leaves.index')],
                ['label' => match ($tab) {
                    'balances' => __('Periodos y Kardex LFT'),
                    'calendar' => __('Calendario Mensual'),
                    default => __('Filtros activos'),
                }],
            ]
            : [
                ['label' => __('Vacaciones y Permisos')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Vacaciones y Permisos') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Control de ausencias, periodos anuales LFT con Kardex y calendario de descansos para :company (:code).', ['company' => $company->trade_name, 'code' => $company->code]) }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($tab === 'balances')
                    @can('leaves.adjust_balance')
                        <form method="POST" action="{{ route('leaves.balances.sync') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            >
                                <svg class="w-4 h-4 text-indigo-500 dark:text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                                </svg>
                                <span>{{ __('Sincronizar periodos LFT') }}</span>
                            </button>
                        </form>
                    @endcan
                @endif

                @can('leaves.create')
                    <x-primary-button
                        x-data=""
                        x-on:click.prevent="$dispatch('open-modal', 'create-leave')"
                        class="gap-2"
                    >
                        <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>{{ __('Nueva solicitud') }}</span>
                    </x-primary-button>
                @endcan
            </div>
        </div>
    </x-slot>

    <div
        class="py-6"
        x-data="{
            tableLoading: false,
            employeesMeta: @js($employeesMeta),
            holidaysList: @js($holidaysForJs),
            shortDays: ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'],
            createEmployeeId: @js($defaultEmployeeId),
            createPeriodId: @js($defaultPeriodId),
            createType: @js(old('_modal') === 'create-leave' ? (string) old('type', 'vacaciones') : 'vacaciones'),
            createStartDate: @js(old('_modal') === 'create-leave' ? (string) old('start_date', '') : ''),
            createEndDate: @js(old('_modal') === 'create-leave' ? (string) old('end_date', '') : ''),
            onCreateEmployeeChange() {
                const meta = this.employeesMeta[this.createEmployeeId];
                this.createPeriodId = meta ? String(meta.default_period_id) : '';
            },
            previewRange() {
                if (!this.createStartDate || !this.createEndDate || !this.createEmployeeId) {
                    return { valid: false, tooLong: false, businessDays: 0, items: [] };
                }
                const startParts = this.createStartDate.split('-').map(Number);
                const endParts = this.createEndDate.split('-').map(Number);
                const start = new Date(startParts[0], startParts[1] - 1, startParts[2]);
                const end = new Date(endParts[0], endParts[1] - 1, endParts[2]);
                if (isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) {
                    return { valid: false, tooLong: false, businessDays: 0, items: [] };
                }
                const diffCalendar = Math.round((end - start) / 86400000) + 1;
                if (diffCalendar > 45) {
                    return { valid: true, tooLong: true, businessDays: 0, items: [] };
                }
                const meta = this.employeesMeta[this.createEmployeeId] || { rest_days: [0], branch_id: '' };
                const restDays = Array.isArray(meta.rest_days) ? meta.rest_days.map(Number) : [0];
                const branchId = String(meta.branch_id || '');

                const items = [];
                let businessDays = 0;
                const cursor = new Date(start.getTime());

                while (cursor <= end) {
                    const yyyy = cursor.getFullYear();
                    const mm = String(cursor.getMonth() + 1).padStart(2, '0');
                    const dd = String(cursor.getDate()).padStart(2, '0');
                    const iso = `${yyyy}-${mm}-${dd}`;
                    const dow = cursor.getDay();
                    const dayText = `${this.shortDays[dow]} ${dd}/${mm}`;

                    const matchedHoliday = this.holidaysList.find(
                        h => h.date === iso && (h.branch_id === '' || h.branch_id === branchId)
                    );
                    const isRest = restDays.includes(dow);

                    if (matchedHoliday) {
                        items.push({ key: iso, label: dayText, state: 'holiday', note: matchedHoliday.name });
                    } else if (isRest) {
                        items.push({ key: iso, label: dayText, state: 'rest', note: 'Tu descanso' });
                    } else {
                        businessDays++;
                        items.push({ key: iso, label: dayText, state: 'work', note: 'Hábil' });
                    }
                    cursor.setDate(cursor.getDate() + 1);
                }

                return { valid: true, tooLong: false, businessDays, items };
            },
            cancelLeave: {
                id: '',
                folio: '',
                employee_name: '',
                period_label: '',
                decision_notes: ''
            },
            openCancel(item) {
                this.cancelLeave = {
                    id: String(item.id),
                    folio: item.folio,
                    employee_name: item.employee_name,
                    period_label: item.period_label,
                    decision_notes: ''
                };
                $dispatch('open-modal', 'cancel-leave');
            },
            editBalance: {
                id: @js(old('_modal') === 'edit-balance' ? (string) old('balance_id', '') : ''),
                employee_name: @js(old('_modal') === 'edit-balance' ? (string) old('employee_name', '') : ''),
                period_label: @js(old('_modal') === 'edit-balance' ? (string) old('period_label', '') : ''),
                entitled_days: @js(old('_modal') === 'edit-balance' ? (float) old('entitled_days', 12) : 12),
                taken_days: @js(old('_modal') === 'edit-balance' ? (float) old('taken_days', 0) : 0),
                pending_days: @js(old('_modal') === 'edit-balance' ? (float) old('pending_days', 0) : 0),
                adjustment_days: @js(old('_modal') === 'edit-balance' ? (string) old('adjustment_days', '0') : '0'),
                notes: @js(old('_modal') === 'edit-balance' ? (string) old('notes', '') : '')
            },
            openEditBalance(item) {
                this.editBalance = {
                    id: String(item.id),
                    employee_name: item.employee_name,
                    period_label: item.period_label,
                    entitled_days: Number(item.entitled_days),
                    taken_days: Number(item.taken_days),
                    pending_days: Number(item.pending_days),
                    adjustment_days: String(item.adjustment_days),
                    notes: ''
                };
                $dispatch('open-modal', 'edit-balance');
            },
            historyModal: {
                employee_name: '',
                period_label: '',
                period_range: '',
                available_days: '0.00',
                movements: []
            },
            openHistory(item) {
                this.historyModal = {
                    employee_name: item.employee_name,
                    period_label: item.period_label,
                    period_range: item.period_range,
                    available_days: item.available_days,
                    movements: Array.isArray(item.movements) ? item.movements : []
                };
                $dispatch('open-modal', 'history-balance');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Pestañas: Solicitudes vs Periodos y Kardex vs Calendario Mensual -->
            <div class="border-b border-gray-200 dark:border-gray-800 flex flex-wrap items-center gap-6">
                <a
                    href="{{ route('leaves.index', ['tab' => 'requests']) }}"
                    x-on:click="tableLoading = true"
                    class="pb-3 text-sm font-semibold border-b-2 transition-colors {{ $tab === 'requests' ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}"
                >
                    {{ __('Solicitudes') }}
                </a>
                <a
                    href="{{ route('leaves.index', ['tab' => 'balances']) }}"
                    x-on:click="tableLoading = true"
                    class="pb-3 text-sm font-semibold border-b-2 transition-colors {{ $tab === 'balances' ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}"
                >
                    {{ __('Periodos y Kardex (LFT)') }}
                </a>
                <a
                    href="{{ route('leaves.index', ['tab' => 'calendar']) }}"
                    class="pb-3 text-sm font-semibold border-b-2 transition-colors {{ $tab === 'calendar' ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}"
                >
                    {{ __('Calendario de Descansos e Inhábiles') }}
                </a>
            </div>

            @if ($tab !== 'calendar')
                <!-- Buscador y Filtros -->
                <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                    <form method="GET" action="{{ route('leaves.index') }}" x-on:submit="tableLoading = true" class="flex flex-col lg:flex-row gap-3">
                        <input type="hidden" name="tab" value="{{ $tab }}">

                        <div class="flex-1">
                            <x-text-input
                                type="text"
                                name="search"
                                :value="$search"
                                :placeholder="$tab === 'balances'
                                    ? __('Buscar colaborador por clave ERP o nombre...')
                                    : __('Buscar por folio APR-..., colaborador o motivo...')"
                                class="w-full"
                            />
                        </div>

                        @if ($tab === 'requests')
                            <div class="w-full lg:w-52">
                                <select
                                    name="type"
                                    aria-label="{{ __('Filtrar por tipo') }}"
                                    class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                >
                                    <option value="">{{ __('Todos los tipos') }}</option>
                                    @foreach (\App\Enums\LeaveType::cases() as $lt)
                                        <option value="{{ $lt->value }}" @selected($typeFilter === $lt->value)>
                                            {{ $lt->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="w-full lg:w-44">
                                <select
                                    name="status"
                                    aria-label="{{ __('Filtrar por estatus') }}"
                                    class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                >
                                    <option value="">{{ __('Todos los estatus') }}</option>
                                    @foreach (\App\Enums\ApprovalStatus::cases() as $st)
                                        <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>
                                            {{ $st->label() }}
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

                            @if ($hasFilters)
                                <a
                                    href="{{ route('leaves.index', ['tab' => $tab]) }}"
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
            @endif

            @if ($tab === 'requests')
                <!-- TABLA 1: SOLICITUDES DE VACACIONES Y PERMISOS -->
                <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                            <thead class="bg-gray-50 dark:bg-gray-800/60">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Folio / Tipo') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Colaborador') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Periodo y Días Hábiles') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Estatus') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Acciones') }}</th>
                                </tr>
                            </thead>

                            <x-table-skeleton :rows="5" :cols="5" x-show="tableLoading" x-cloak />

                            <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                                @forelse ($leaveRequests as $leave)
                                    @php
                                        $folio = $leave->approvalRequest?->folio ?? '—';
                                        $periodLabel = $leave->start_date->format('d/m/Y').' al '.$leave->end_date->format('d/m/Y');
                                        $isOwner = (int) $leave->requested_by === $actor->id
                                            || ($leave->employee !== null && $leave->employee->user_id !== null && (int) $leave->employee->user_id === $actor->id);
                                        $canCancelRow = $leave->status->isPending() && (
                                            $actor->hasRole(\App\Support\PrivilegeGuard::SUPERADMIN_ROLE)
                                            || $isOwner
                                            || ($actor->can('leaves.cancel') && $canManageOthers)
                                        );
                                    @endphp
                                    <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-md bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                {{ $folio }}
                                            </span>
                                            <div class="mt-1.5">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $leave->type->badgeColor() }}">
                                                    {{ $leave->type->label() }}
                                                </span>
                                            </div>
                                        </td>

                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                {{ $leave->employee?->full_name ?? '—' }}
                                            </div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                                <span class="font-mono">{{ $leave->employee?->code }}</span>
                                                @if ($leave->employee?->branch)
                                                    · {{ $leave->employee->branch->name }}
                                                @endif
                                            </div>
                                            @if ($leave->reason)
                                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400 truncate max-w-xs">
                                                    {{ $leave->reason }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-800 dark:text-gray-200">
                                                {{ $periodLabel }}
                                            </div>
                                            <div class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                                                {{ number_format((float) $leave->days_count, 0) }} {{ (int) $leave->days_count === 1 ? __('día hábil') : __('días hábiles') }}
                                                @if ($leave->vacationBalance)
                                                    <span class="font-normal text-gray-500 dark:text-gray-400">
                                                        · {{ $leave->vacationBalance->periodLabel() }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $leave->status->badgeColor() }}">
                                                {{ $leave->status->label() }}
                                            </span>
                                            @if ($leave->decider)
                                                <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                    {{ $leave->decider->name }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div class="inline-flex items-center justify-end gap-1">
                                                <!-- Ver / Descargar Formato PDF -->
                                                <a
                                                    href="{{ route('leaves.pdf', $leave) }}"
                                                    target="_blank"
                                                    title="{{ __('Descargar o imprimir formato PDF') }}"
                                                    aria-label="{{ __('Descargar o imprimir formato PDF') }}"
                                                    class="inline-flex items-center justify-center p-2 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 dark:text-gray-400 dark:hover:text-indigo-400 dark:hover:bg-indigo-500/10 transition-colors"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m.75 12 3 3m0 0 3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                                    </svg>
                                                </a>

                                                @if ($leave->approvalRequest)
                                                    @can('approvals.view')
                                                        <a
                                                            href="{{ route('approvals.index', ['search' => $folio]) }}"
                                                            title="{{ __('Ver en Bandeja de Aprobaciones') }}"
                                                            aria-label="{{ __('Ver en Bandeja de Aprobaciones') }}"
                                                            class="inline-flex items-center justify-center p-2 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 dark:text-gray-400 dark:hover:text-indigo-400 dark:hover:bg-indigo-500/10 transition-colors"
                                                        >
                                                            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                                            </svg>
                                                        </a>
                                                    @endcan
                                                @endif

                                                @if ($canCancelRow)
                                                    <x-icon-button
                                                        :label="__('Cancelar solicitud')"
                                                        variant="danger"
                                                        action="openCancel"
                                                        :payload="[
                                                            'id' => $leave->id,
                                                            'folio' => $folio,
                                                            'employee_name' => $leave->employee?->full_name ?? '',
                                                            'period_label' => $periodLabel,
                                                        ]"
                                                    >
                                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                        </svg>
                                                    </x-icon-button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5">
                                            <x-empty-state
                                                :title="$hasFilters ? __('Sin resultados para los filtros aplicados') : __('No hay solicitudes de vacaciones o permisos')"
                                                :description="$hasFilters
                                                    ? __('No encontramos solicitudes con esos criterios.')
                                                    : __('Registra una solicitud de vacaciones o permiso para enviarla automáticamente a aprobación.')"
                                            >
                                                @if ($hasFilters)
                                                    <x-slot name="action">
                                                        <a
                                                            href="{{ route('leaves.index', ['tab' => 'requests']) }}"
                                                            x-on:click="tableLoading = true"
                                                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                                                        >
                                                            {{ __('Limpiar filtros') }}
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

                    @if ($leaveRequests->hasPages())
                        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                            {{ $leaveRequests->links() }}
                        </div>
                    @endif
                </div>
            @elseif ($tab === 'balances')
                <!-- TABLA 2: PERIODOS ANUALES Y KARDEX DE VACACIONES (LFT) -->
                <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                            <thead class="bg-gray-50 dark:bg-gray-800/60">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Colaborador') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Periodo / Vigencia') }}</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Ley + Ajuste') }}</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Tomados / En aprobación') }}</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Disponibles') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Acciones') }}</th>
                                </tr>
                            </thead>

                            <x-table-skeleton :rows="5" :cols="6" x-show="tableLoading" x-cloak />

                            <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                                @forelse ($vacationBalances as $balance)
                                    @php
                                        $movementsPayload = $balance->movements
                                            ->map(static fn ($m) => [
                                                'id' => $m->id,
                                                'type_label' => $m->movement_type->label(),
                                                'type_badge' => $m->movement_type->badgeColor(),
                                                'delta' => ((float) $m->days_delta > 0 ? '+' : '').number_format((float) $m->days_delta, 2),
                                                'is_positive' => (float) $m->days_delta > 0,
                                                'is_negative' => (float) $m->days_delta < 0,
                                                'available_after' => number_format((float) $m->available_after, 2),
                                                'description' => $m->description,
                                                'author' => $m->creator?->name ?? __('Sistema automático'),
                                                'date' => $m->created_at?->format('d/m/Y H:i') ?? '',
                                            ])
                                            ->values()
                                            ->all();
                                    @endphp
                                    <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                {{ $balance->employee?->full_name ?? '—' }}
                                            </div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                                <span class="font-mono">{{ $balance->employee?->code }}</span>
                                                @if ($balance->employee?->branch)
                                                    · {{ $balance->employee->branch->name }}
                                                @endif
                                            </div>
                                            @if ($balance->notes)
                                                <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 truncate max-w-xs">
                                                    {{ $balance->notes }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ $balance->periodLabel() }}
                                            </span>
                                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                {{ $balance->period_start->format('d/m/Y') }} — {{ $balance->period_end->format('d/m/Y') }}
                                            </div>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-800 dark:text-gray-200">
                                            <span class="font-semibold">{{ number_format((float) $balance->entitled_days, 2) }}</span>
                                            @if ((float) $balance->adjustment_days != 0.0)
                                                <span class="text-xs {{ (float) $balance->adjustment_days > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                                    ({{ (float) $balance->adjustment_days > 0 ? '+' : '' }}{{ number_format((float) $balance->adjustment_days, 2) }})
                                                </span>
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-center text-xs text-gray-600 dark:text-gray-300">
                                            <div>{{ __('Tomados:') }} <span class="font-semibold">{{ number_format((float) $balance->taken_days, 2) }}</span></div>
                                            <div class="text-amber-600 dark:text-amber-400">{{ __('Pendientes:') }} <span class="font-semibold">{{ number_format((float) $balance->pending_days, 2) }}</span></div>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $balance->availableDays() > 0 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                                                {{ number_format($balance->availableDays(), 2) }} {{ __('días') }}
                                            </span>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div class="inline-flex items-center justify-end gap-1">
                                                <!-- Ver Kardex / Historial inmutable -->
                                                <x-icon-button
                                                    :label="__('Ver historial de movimientos (Kardex)')"
                                                    action="openHistory"
                                                    :payload="[
                                                        'employee_name' => $balance->employee?->full_name ?? '',
                                                        'period_label' => $balance->periodLabel(),
                                                        'period_range' => $balance->period_start->format('d/m/Y').' al '.$balance->period_end->format('d/m/Y'),
                                                        'available_days' => number_format($balance->availableDays(), 2),
                                                        'movements' => $movementsPayload,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                    </svg>
                                                </x-icon-button>

                                                <!-- Ajustar saldo (exclusivo permiso leaves.adjust_balance) -->
                                                @can('leaves.adjust_balance')
                                                    <x-icon-button
                                                        :label="__('Ajustar saldo del periodo')"
                                                        variant="primary"
                                                        action="openEditBalance"
                                                        :payload="[
                                                            'id' => $balance->id,
                                                            'employee_name' => $balance->employee?->full_name ?? '',
                                                            'period_label' => $balance->periodLabel(),
                                                            'entitled_days' => (float) $balance->entitled_days,
                                                            'taken_days' => (float) $balance->taken_days,
                                                            'pending_days' => (float) $balance->pending_days,
                                                            'adjustment_days' => (float) $balance->adjustment_days,
                                                        ]"
                                                    >
                                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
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
                                                :title="__('No hay periodos de vacaciones visibles')"
                                                :description="__('Vincula tu cuenta a un expediente de Empleado activo o da de alta personal en Empleados.')"
                                            />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($vacationBalances->hasPages())
                        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                            {{ $vacationBalances->links() }}
                        </div>
                    @endif
                </div>
            @else
                <!-- PESTAÑA 3: CALENDARIO VISUAL DE DESCANSOS, FESTIVOS Y VACACIONES -->
                <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5 space-y-5">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <a
                                href="{{ route('leaves.index', ['tab' => 'calendar', 'month' => $calendarData['prev_month'], 'calendar_employee_id' => $calendarData['employee']?->id]) }}"
                                class="p-2 rounded-lg border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition"
                                title="{{ __('Mes anterior') }}"
                            >
                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                                </svg>
                            </a>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 min-w-[10rem] text-center">
                                {{ $calendarData['month_label'] }}
                            </h3>
                            <a
                                href="{{ route('leaves.index', ['tab' => 'calendar', 'month' => $calendarData['next_month'], 'calendar_employee_id' => $calendarData['employee']?->id]) }}"
                                class="p-2 rounded-lg border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition"
                                title="{{ __('Mes siguiente') }}"
                            >
                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </a>
                        </div>

                        @if ($canManageOthers && $eligibleEmployees->count() > 1)
                            <form method="GET" action="{{ route('leaves.index') }}" class="flex items-center gap-2">
                                <input type="hidden" name="tab" value="calendar">
                                <input type="hidden" name="month" value="{{ $calendarData['month_param'] }}">
                                <select
                                    name="calendar_employee_id"
                                    onchange="this.form.submit()"
                                    aria-label="{{ __('Colaborador en calendario') }}"
                                    class="block w-full sm:w-72 bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm text-sm"
                                >
                                    @foreach ($eligibleEmployees as $emp)
                                        <option value="{{ $emp->id }}" @selected($calendarData['employee']?->id === $emp->id)>
                                            {{ $emp->code }} — {{ $emp->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @elseif ($calendarData['employee'])
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ $calendarData['employee']->code }} — {{ $calendarData['employee']->full_name }}
                                <span class="text-xs text-gray-500 dark:text-gray-400">({{ __('Descansa:') }} {{ $calendarData['rest_label'] }})</span>
                            </div>
                        @endif
                    </div>

                    <!-- Leyenda -->
                    <div class="flex flex-wrap items-center gap-4 text-xs text-gray-600 dark:text-gray-300 border-y border-gray-100 dark:border-gray-800 py-2.5">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-gray-400 dark:bg-gray-500"></span>
                            {{ __('Día de descanso (:days)', ['days' => $calendarData['rest_label']]) }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                            {{ __('Día festivo / inhábil') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            {{ __('Ausencia aprobada') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                            {{ __('Solicitud pendiente') }}
                        </span>
                    </div>

                    <!-- Cuadrícula Lun a Dom (responsiva sin desborde en móvil) -->
                    <div class="grid grid-cols-7 gap-1 sm:gap-1.5 text-center text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <div class="truncate">{{ __('Lun') }}</div>
                        <div class="truncate">{{ __('Mar') }}</div>
                        <div class="truncate">{{ __('Mié') }}</div>
                        <div class="truncate">{{ __('Jue') }}</div>
                        <div class="truncate">{{ __('Vie') }}</div>
                        <div class="truncate">{{ __('Sáb') }}</div>
                        <div class="truncate">{{ __('Dom') }}</div>
                    </div>

                    <div class="grid grid-cols-7 gap-1 sm:gap-1.5">
                        @foreach ($calendarData['days'] as $cell)
                            <div class="min-w-0 overflow-hidden min-h-[4.75rem] sm:min-h-[5.5rem] rounded-lg border p-1 sm:p-2 flex flex-col justify-between transition {{ $cell['in_month'] ? 'bg-white dark:bg-gray-900 border-gray-200 dark:border-gray-800' : 'bg-gray-50/60 dark:bg-gray-950/50 border-gray-100 dark:border-gray-900 opacity-50' }} {{ $cell['is_today'] ? 'ring-2 ring-indigo-500' : '' }}">
                                <div class="flex items-center justify-between gap-0.5 min-w-0">
                                    <span class="text-[11px] sm:text-xs font-bold leading-none {{ $cell['is_today'] ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-700 dark:text-gray-300' }}">
                                        {{ $cell['day_number'] }}
                                    </span>
                                    @if ($cell['is_rest'])
                                        <span class="hidden sm:inline-block text-[10px] px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400 font-medium truncate">
                                            {{ __('Descanso') }}
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-1 space-y-0.5 sm:space-y-1 min-w-0">
                                    @if ($cell['is_rest'])
                                        <div class="sm:hidden text-[9px] leading-tight px-1 py-0.5 rounded bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400 font-medium truncate">
                                            {{ __('Desc.') }}
                                        </div>
                                    @endif

                                    @if ($cell['holiday_name'])
                                        <div class="text-[9px] sm:text-[10px] leading-tight px-1 sm:px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300 font-medium truncate" title="{{ $cell['holiday_name'] }}">
                                            {{ $cell['holiday_name'] }}
                                        </div>
                                    @endif

                                    @foreach ($cell['leaves'] as $lvItem)
                                        <div class="text-[9px] sm:text-[10px] leading-tight px-1 sm:px-1.5 py-0.5 rounded font-medium truncate {{ $lvItem['is_pending'] ? 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300' }}">
                                            {{ $lvItem['label'] }}
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- MODAL: NUEVA SOLICITUD DE VACACIONES O PERMISO -->
        @can('leaves.create')
            <x-modal name="create-leave" maxWidth="xl" :show="$errors->any() && old('_modal') === 'create-leave'" focusable>
                <form method="POST" action="{{ route('leaves.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-leave">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nueva Solicitud de Vacaciones o Permiso') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Se excluyen automáticamente los días de descanso de tu jornada asignada y los días festivos inhábiles.') }}
                    </p>

                    @if ($eligibleEmployees->isEmpty())
                        <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 dark:border-amber-500/30 dark:bg-amber-500/10 p-4 text-sm text-amber-800 dark:text-amber-300">
                            {{ __('Tu usuario aún no está vinculado a un expediente de Empleado activo en esta empresa. Solicita a RH vincular tu cuenta en el módulo de Empleados.') }}
                        </div>
                    @else
                        <div class="mt-6 space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="create_leave_employee" :value="__('Colaborador')" />
                                    @if ($canManageOthers)
                                        <select
                                            id="create_leave_employee"
                                            name="employee_id"
                                            x-model="createEmployeeId"
                                            x-on:change="onCreateEmployeeChange()"
                                            required
                                            class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                        >
                                            @foreach ($eligibleEmployees as $emp)
                                                <option value="{{ $emp->id }}">
                                                    {{ $emp->code }} — {{ $emp->full_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        @php $selfEmployee = $eligibleEmployees->first(); @endphp
                                        <input type="hidden" name="employee_id" value="{{ $selfEmployee->id }}">
                                        <div class="mt-1 px-3 py-2 rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm font-semibold text-gray-800 dark:text-gray-200">
                                            {{ $selfEmployee->code }} — {{ $selfEmployee->full_name }}
                                        </div>
                                    @endif
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-text="employeesMeta[createEmployeeId]?.schedule_label ?? ''"></p>
                                    @if (old('_modal') === 'create-leave')
                                        <x-input-error :messages="$errors->get('employee_id')" class="mt-2" />
                                    @endif
                                </div>

                                <div>
                                    <x-input-label for="create_leave_type" :value="__('Tipo de solicitud')" />
                                    <select
                                        id="create_leave_type"
                                        name="type"
                                        x-model="createType"
                                        required
                                        class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                    >
                                        @foreach (\App\Enums\LeaveType::cases() as $lt)
                                            <option value="{{ $lt->value }}">{{ $lt->label() }}</option>
                                        @endforeach
                                    </select>
                                    @if (old('_modal') === 'create-leave')
                                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                                    @endif
                                </div>
                            </div>

                            <!-- Selector de Periodo Anual cuando el tipo es Vacaciones -->
                            <div
                                x-show="createType === 'vacaciones' && employeesMeta[createEmployeeId]"
                                x-cloak
                            >
                                <x-input-label for="create_vacation_balance_id" :value="__('Periodo de vacaciones a descontar')" />
                                <select
                                    id="create_vacation_balance_id"
                                    name="vacation_balance_id"
                                    x-model="createPeriodId"
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                >
                                    <template x-for="per in (employeesMeta[createEmployeeId]?.periods ?? [])" :key="per.id">
                                        <option :value="per.id" x-text="per.label" :selected="per.id === String(createPeriodId)"></option>
                                    </template>
                                </select>
                                @if (old('_modal') === 'create-leave')
                                    <x-input-error :messages="$errors->get('vacation_balance_id')" class="mt-2" />
                                @endif
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="create_start_date" :value="__('Fecha de inicio')" />
                                    <x-text-input
                                        id="create_start_date"
                                        name="start_date"
                                        type="date"
                                        x-model="createStartDate"
                                        class="mt-1 block w-full"
                                        required
                                    />
                                    @if (old('_modal') === 'create-leave')
                                        <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                                    @endif
                                </div>

                                <div>
                                    <x-input-label for="create_end_date" :value="__('Fecha de término (inclusive)')" />
                                    <x-text-input
                                        id="create_end_date"
                                        name="end_date"
                                        type="date"
                                        x-model="createEndDate"
                                        class="mt-1 block w-full"
                                        required
                                    />
                                    @if (old('_modal') === 'create-leave')
                                        <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                                    @endif
                                </div>
                            </div>

                            <!-- Desglose visual día por día del rango elegido -->
                            <div
                                x-show="previewRange().valid && !previewRange().tooLong"
                                x-cloak
                                class="rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/80 dark:bg-gray-800/50 p-3.5 space-y-2.5"
                            >
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-gray-700 dark:text-gray-200">{{ __('Desglose del periodo seleccionado') }}</span>
                                    <span class="font-bold text-indigo-600 dark:text-indigo-400" x-text="'Total hábil: ' + previewRange().businessDays + (previewRange().businessDays === 1 ? ' día' : ' días')"></span>
                                </div>

                                <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto">
                                    <template x-for="d in previewRange().items" :key="d.key">
                                        <span
                                            :class="{
                                                'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-200': d.state === 'work',
                                                'bg-gray-200/80 text-gray-600 dark:bg-gray-700 dark:text-gray-300': d.state === 'rest',
                                                'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300': d.state === 'holiday'
                                            }"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] font-medium"
                                        >
                                            <span class="font-semibold" x-text="d.label"></span>
                                            <span>·</span>
                                            <span x-text="d.note"></span>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <x-input-label for="create_leave_reason" :value="__('Motivo o comentarios (opcional)')" />
                                <textarea
                                    id="create_leave_reason"
                                    name="reason"
                                    rows="2"
                                    maxlength="1000"
                                    placeholder="Observaciones adicionales para quien autoriza..."
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                >{{ old('_modal') === 'create-leave' ? old('reason') : '' }}</textarea>
                                @if (old('_modal') === 'create-leave')
                                    <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        @if ($eligibleEmployees->isNotEmpty())
                            <x-primary-button>
                                {{ __('Solicitar autorización') }}
                            </x-primary-button>
                        @endif
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: HISTORIAL / KARDEX INMUTABLE DEL PERIODO -->
        <x-modal name="history-balance" maxWidth="2xl" focusable>
            <div class="p-6 space-y-4">
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 dark:border-gray-800 pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('Kardex e Historial de Movimientos') }}
                        </h2>
                        <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-300">
                            <span class="font-semibold" x-text="historyModal.employee_name"></span>
                            · <span class="text-indigo-600 dark:text-indigo-400 font-medium" x-text="historyModal.period_label"></span>
                            (<span class="text-xs text-gray-500 dark:text-gray-400" x-text="historyModal.period_range"></span>)
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ __('Saldo actual') }}</div>
                        <div class="text-lg font-bold text-emerald-600 dark:text-emerald-400" x-text="historyModal.available_days + ' días'"></div>
                    </div>
                </div>

                <div class="max-h-96 overflow-y-auto space-y-2.5 pr-1">
                    <template x-for="mov in historyModal.movements" :key="mov.id">
                        <div class="rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/50 p-3.5 text-xs space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold" :class="mov.type_badge" x-text="mov.type_label"></span>
                                <div class="flex items-center gap-3 font-mono">
                                    <span
                                        :class="{
                                            'text-emerald-600 dark:text-emerald-400 font-bold': mov.is_positive,
                                            'text-red-600 dark:text-red-400 font-bold': mov.is_negative,
                                            'text-gray-600 dark:text-gray-300': !mov.is_positive && !mov.is_negative
                                        }"
                                        x-text="mov.delta + ' días'"
                                    ></span>
                                    <span class="text-gray-500 dark:text-gray-400" x-text="'Saldo: ' + mov.available_after"></span>
                                </div>
                            </div>
                            <p class="text-gray-800 dark:text-gray-200 font-medium" x-text="mov.description"></p>
                            <div class="text-[11px] text-gray-500 dark:text-gray-400 flex items-center justify-between">
                                <span x-text="'Registró: ' + mov.author"></span>
                                <span x-text="mov.date"></span>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="pt-2 flex justify-end">
                    <x-secondary-button x-on:click="$dispatch('close')">
                        {{ __('Cerrar') }}
                    </x-secondary-button>
                </div>
            </div>
        </x-modal>

        <!-- MODAL: CANCELAR SOLICITUD PENDIENTE -->
        <x-modal name="cancel-leave" maxWidth="md" focusable>
            <form
                method="POST"
                :action="@js(url('/leaves')) + '/' + cancelLeave.id + '/cancel'"
                class="p-6"
            >
                @csrf
                @method('PUT')

                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                    {{ __('¿Cancelar solicitud pendiente?') }}
                </h2>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Se cancelará la solicitud') }}
                    <span class="font-mono font-semibold text-gray-900 dark:text-gray-100" x-text="cancelLeave.folio"></span>
                    {{ __('de') }}
                    <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="cancelLeave.employee_name"></span>
                    (<span x-text="cancelLeave.period_label"></span>) {{ __('y quedará registrado en el Kardex del periodo.') }}
                </p>

                <div class="mt-4">
                    <x-input-label for="cancel_leave_notes" :value="__('Motivo de cancelación (opcional)')" />
                    <textarea
                        id="cancel_leave_notes"
                        name="decision_notes"
                        rows="2"
                        maxlength="500"
                        x-model="cancelLeave.decision_notes"
                        class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                    ></textarea>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">
                        {{ __('Volver') }}
                    </x-secondary-button>
                    <x-danger-button>
                        {{ __('Confirmar cancelación') }}
                    </x-danger-button>
                </div>
            </form>
        </x-modal>

        <!-- MODAL: AJUSTAR SALDO DE VACACIONES (EXCLUSIVO leaves.adjust_balance) -->
        @can('leaves.adjust_balance')
            <x-modal name="edit-balance" maxWidth="md" :show="$errors->any() && old('_modal') === 'edit-balance'" focusable>
                <form
                    method="POST"
                    :action="@js(url('/leaves/balances')) + '/' + editBalance.id"
                    class="p-6"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-balance">
                    <input type="hidden" name="balance_id" :value="editBalance.id">
                    <input type="hidden" name="employee_name" :value="editBalance.employee_name">
                    <input type="hidden" name="period_label" :value="editBalance.period_label">
                    <input type="hidden" name="entitled_days" :value="editBalance.entitled_days">
                    <input type="hidden" name="taken_days" :value="editBalance.taken_days">
                    <input type="hidden" name="pending_days" :value="editBalance.pending_days">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Ajustar Saldo del Periodo') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="editBalance.employee_name"></span>
                        · <span x-text="editBalance.period_label"></span>
                    </p>

                    <div class="mt-4 grid grid-cols-3 gap-2 text-center text-xs bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-800 rounded-lg p-3">
                        <div>
                            <div class="text-gray-500 dark:text-gray-400">{{ __('Por Ley (LFT)') }}</div>
                            <div class="mt-0.5 font-bold text-sm text-gray-900 dark:text-gray-100" x-text="editBalance.entitled_days"></div>
                        </div>
                        <div>
                            <div class="text-gray-500 dark:text-gray-400">{{ __('Tomados / Pend.') }}</div>
                            <div class="mt-0.5 font-bold text-sm text-amber-600 dark:text-amber-400" x-text="(Number(editBalance.taken_days) + Number(editBalance.pending_days)).toFixed(2)"></div>
                        </div>
                        <div>
                            <div class="text-gray-500 dark:text-gray-400">{{ __('Nuevo Disponible') }}</div>
                            <div class="mt-0.5 font-bold text-sm text-emerald-600 dark:text-emerald-400" x-text="(Number(editBalance.entitled_days) + Number(editBalance.adjustment_days || 0) - Number(editBalance.taken_days) - Number(editBalance.pending_days)).toFixed(2)"></div>
                        </div>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div>
                            <x-input-label for="edit_adjustment_days" :value="__('Ajuste total del periodo (+/-)')" />
                            <x-text-input
                                id="edit_adjustment_days"
                                name="adjustment_days"
                                type="number"
                                step="0.5"
                                min="-30"
                                max="60"
                                x-model="editBalance.adjustment_days"
                                class="mt-1 block w-full"
                                required
                            />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('Ej. Si por ley corresponden 14 días pero solo le restan 3 disponibles antes de usar el sistema, ingresa -11.') }}
                            </p>
                            @if (old('_modal') === 'edit-balance')
                                <x-input-error :messages="$errors->get('adjustment_days')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="edit_balance_notes" :value="__('Motivo del ajuste (obligatorio para Kardex)')" />
                            <x-text-input
                                id="edit_balance_notes"
                                name="notes"
                                type="text"
                                minlength="5"
                                maxlength="255"
                                x-model="editBalance.notes"
                                placeholder="Ej. Saldo inicial al migrar al sistema (11 días gozados previamente)"
                                class="mt-1 block w-full"
                                required
                            />
                            @if (old('_modal') === 'edit-balance')
                                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Guardar en Kardex') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    </div>
</x-app-layout>
