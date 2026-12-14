@php
    $hasFilters = ($search !== '' || $statusFilter !== '' || $typeFilter !== '');
    $actor = auth()->user();
    $defaultEmployeeId = (string) (old('_modal') === 'create-leave'
        ? old('employee_id', $eligibleEmployees->first()?->id ?? '')
        : ($eligibleEmployees->first()?->id ?? ''));
@endphp

<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="($hasFilters || $tab === 'balances')
            ? [
                ['label' => __('Vacaciones y Permisos'), 'href' => route('leaves.index')],
                ['label' => $tab === 'balances' ? __('Saldos por Antigüedad') : __('Filtros activos')],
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
                    {{ __('Control de ausencias y saldos anuales por antigüedad (LFT) para :company (:code).', ['company' => $company->trade_name, 'code' => $company->code]) }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($tab === 'balances')
                    @can('leaves.edit')
                        <form method="POST" action="{{ route('leaves.balances.sync') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            >
                                <svg class="w-4 h-4 text-indigo-500 dark:text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                                </svg>
                                <span>{{ __('Sincronizar saldos LFT') }}</span>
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
            balancesMap: @js($employeeBalancesMap),
            createEmployeeId: @js($defaultEmployeeId),
            createType: @js(old('_modal') === 'create-leave' ? (string) old('type', 'vacaciones') : 'vacaciones'),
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
                service_year: @js(old('_modal') === 'edit-balance' ? (string) old('service_year', '1') : '1'),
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
                    service_year: String(item.service_year),
                    entitled_days: Number(item.entitled_days),
                    taken_days: Number(item.taken_days),
                    pending_days: Number(item.pending_days),
                    adjustment_days: String(item.adjustment_days),
                    notes: item.notes ?? ''
                };
                $dispatch('open-modal', 'edit-balance');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Pestañas: Solicitudes vs Saldos por Antigüedad -->
            <div class="border-b border-gray-200 dark:border-gray-800 flex items-center gap-6">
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
                    {{ __('Saldos por Antigüedad (LFT)') }}
                </a>
            </div>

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
                                            || $actor->can('leaves.cancel')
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
            @else
                <!-- TABLA 2: SALDOS DE VACACIONES POR ANTIGÜEDAD (LFT) -->
                <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                            <thead class="bg-gray-50 dark:bg-gray-800/60">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Colaborador') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Ciclo / Vigencia') }}</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Ley + Ajuste') }}</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Tomados / En aprobación') }}</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Disponibles') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Acciones') }}</th>
                                </tr>
                            </thead>

                            <x-table-skeleton :rows="5" :cols="6" x-show="tableLoading" x-cloak />

                            <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                                @forelse ($vacationBalances as $balance)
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
                                                {{ __('Año :year', ['year' => $balance->service_year]) }}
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
                                            @can('leaves.edit')
                                                <x-icon-button
                                                    :label="__('Ajustar saldo de vacaciones')"
                                                    action="openEditBalance"
                                                    :payload="[
                                                        'id' => $balance->id,
                                                        'employee_name' => $balance->employee?->full_name ?? '',
                                                        'service_year' => $balance->service_year,
                                                        'entitled_days' => (float) $balance->entitled_days,
                                                        'taken_days' => (float) $balance->taken_days,
                                                        'pending_days' => (float) $balance->pending_days,
                                                        'adjustment_days' => (float) $balance->adjustment_days,
                                                        'notes' => $balance->notes ?? '',
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6">
                                            <x-empty-state
                                                :title="__('No hay empleados activos con saldo visible')"
                                                :description="__('Da de alta empleados activos en el módulo de Empleados para calcular automáticamente sus días de vacaciones por antigüedad.')"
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
                        {{ __('Se descuentan automáticamente los domingos y los días festivos registrados en la empresa o sucursal del colaborador.') }}
                    </p>

                    @if ($eligibleEmployees->isEmpty())
                        <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 dark:border-amber-500/30 dark:bg-amber-500/10 p-4 text-sm text-amber-800 dark:text-amber-300">
                            {{ __('No hay un expediente de Empleado activo disponible para tu cuenta en esta empresa.') }}
                        </div>
                    @else
                        <div class="mt-6 space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="create_leave_employee" :value="__('Colaborador')" />
                                    <select
                                        id="create_leave_employee"
                                        name="employee_id"
                                        x-model="createEmployeeId"
                                        required
                                        class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                    >
                                        @foreach ($eligibleEmployees as $emp)
                                            <option value="{{ $emp->id }}">
                                                {{ $emp->code }} — {{ $emp->full_name }}
                                            </option>
                                        @endforeach
                                    </select>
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

                            <!-- Resumen en vivo del saldo de vacaciones cuando el tipo es Vacaciones -->
                            <div
                                x-show="createType === 'vacaciones' && balancesMap[createEmployeeId]"
                                x-cloak
                                class="rounded-lg border border-indigo-200/80 bg-indigo-50/70 dark:border-indigo-500/30 dark:bg-indigo-500/10 px-4 py-3 text-xs text-indigo-900 dark:text-indigo-200 flex items-center justify-between"
                            >
                                <span>
                                    {{ __('Saldo vigente') }}
                                    (<span class="font-semibold" x-text="'Año ' + (balancesMap[createEmployeeId]?.service_year ?? 1)"></span>):
                                </span>
                                <span class="font-bold text-sm" x-text="(balancesMap[createEmployeeId]?.available_days ?? 0) + ' días disponibles'"></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="create_start_date" :value="__('Fecha de inicio')" />
                                    <x-text-input
                                        id="create_start_date"
                                        name="start_date"
                                        type="date"
                                        class="mt-1 block w-full"
                                        :value="old('_modal') === 'create-leave' ? old('start_date') : ''"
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
                                        class="mt-1 block w-full"
                                        :value="old('_modal') === 'create-leave' ? old('end_date') : ''"
                                        required
                                    />
                                    @if (old('_modal') === 'create-leave')
                                        <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                                    @endif
                                </div>
                            </div>

                            <div>
                                <x-input-label for="create_leave_reason" :value="__('Motivo o comentarios (opcional)')" />
                                <textarea
                                    id="create_leave_reason"
                                    name="reason"
                                    rows="3"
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
                    (<span x-text="cancelLeave.period_label"></span>) {{ __('y los días reservados volverán a su saldo disponible.') }}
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

        <!-- MODAL: AJUSTAR SALDO DE VACACIONES -->
        @can('leaves.edit')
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
                    <input type="hidden" name="service_year" :value="editBalance.service_year">
                    <input type="hidden" name="entitled_days" :value="editBalance.entitled_days">
                    <input type="hidden" name="taken_days" :value="editBalance.taken_days">
                    <input type="hidden" name="pending_days" :value="editBalance.pending_days">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Ajustar Saldo de Vacaciones') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="editBalance.employee_name"></span>
                        · <span x-text="'Ciclo Año ' + editBalance.service_year"></span>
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
                            <x-input-label for="edit_adjustment_days" :value="__('Días de ajuste (+/-)')" />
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
                                {{ __('Usa valores positivos para días adicionales otorgados o negativos para descontar días tomados previamente.') }}
                            </p>
                            @if (old('_modal') === 'edit-balance')
                                <x-input-error :messages="$errors->get('adjustment_days')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="edit_balance_notes" :value="__('Motivo del ajuste (opcional)')" />
                            <x-text-input
                                id="edit_balance_notes"
                                name="notes"
                                type="text"
                                maxlength="255"
                                x-model="editBalance.notes"
                                placeholder="Ej. Días disfrutados antes de migración al sistema"
                                class="mt-1 block w-full"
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
                            {{ __('Guardar ajuste') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    </div>
</x-app-layout>
