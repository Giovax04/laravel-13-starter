@php
    $hasFilters = ($search !== '' || $statusFilter !== '' || $scopeFilter !== '');
    $actor = auth()->user();
@endphp

<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="$hasFilters
            ? [
                ['label' => __('Bandeja de Aprobaciones'), 'href' => route('approvals.index')],
                ['label' => $search !== '' ? __('Búsqueda: :term', ['term' => $search]) : __('Filtros activos')],
            ]
            : [
                ['label' => __('Bandeja de Aprobaciones')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Bandeja de Aprobaciones') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Centro de autorización de solicitudes para :company (:code).', ['company' => $company->trade_name, 'code' => $company->code]) }}
                </p>
            </div>

            @can('approvals.create')
                <x-primary-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-approval')"
                    class="gap-2"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('Nueva solicitud') }}</span>
                </x-primary-button>
            @endcan
        </div>
    </x-slot>

    <div
        class="py-6"
        x-data="{
            tableLoading: false,
            detailApproval: {
                folio: '',
                type_label: '',
                title: '',
                summary: '',
                status_label: '',
                status_badge: '',
                branch_name: '',
                employee_label: '',
                requester_name: '',
                assignee_name: '',
                decider_name: '',
                created_at: '',
                decided_at: '',
                decision_notes: '',
                breakdown: [],
                days_count: null,
                pdf_url: ''
            },
            openDetail(item) {
                this.detailApproval = {
                    ...item,
                    breakdown: Array.isArray(item.breakdown) ? item.breakdown : []
                };
                $dispatch('open-modal', 'detail-approval');
            },
            decideForm: {
                id: @js(old('_modal') === 'decide-approval' ? (string) old('approval_id', '') : ''),
                folio: @js(old('_modal') === 'decide-approval' ? (string) old('approval_folio', '') : ''),
                title: @js(old('_modal') === 'decide-approval' ? (string) old('approval_title', '') : ''),
                summary: @js(old('_modal') === 'decide-approval' ? (string) old('approval_summary', '') : ''),
                requester_name: @js(old('_modal') === 'decide-approval' ? (string) old('approval_requester', '') : ''),
                decision: @js(old('_modal') === 'decide-approval' ? (string) old('decision', 'approve') : 'approve'),
                decision_notes: @js(old('_modal') === 'decide-approval' ? (string) old('decision_notes', '') : ''),
                breakdown: [],
                days_count: null
            },
            openDecide(item) {
                this.decideForm = {
                    id: String(item.id),
                    folio: item.folio,
                    title: item.title,
                    summary: item.summary ?? '',
                    requester_name: item.requester_name,
                    decision: 'approve',
                    decision_notes: '',
                    breakdown: Array.isArray(item.breakdown) ? item.breakdown : [],
                    days_count: item.days_count ?? null
                };
                $dispatch('open-modal', 'decide-approval');
            },
            cancelForm: {
                id: @js(old('_modal') === 'cancel-approval' ? (string) old('approval_id', '') : ''),
                folio: @js(old('_modal') === 'cancel-approval' ? (string) old('approval_folio', '') : ''),
                title: @js(old('_modal') === 'cancel-approval' ? (string) old('approval_title', '') : ''),
                decision_notes: @js(old('_modal') === 'cancel-approval' ? (string) old('decision_notes', '') : '')
            },
            openCancel(item) {
                this.cancelForm = {
                    id: String(item.id),
                    folio: item.folio,
                    title: item.title,
                    decision_notes: ''
                };
                $dispatch('open-modal', 'cancel-approval');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Indicadores rápidos -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-gray-800 rounded-xl p-4 shadow-xs">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Pendientes') }}</p>
                    <p class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $stats['pending'] }}</p>
                </div>
                <div class="bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-gray-800 rounded-xl p-4 shadow-xs">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Asignadas a mí') }}</p>
                    <p class="mt-1 text-2xl font-bold text-indigo-600 dark:text-indigo-400">{{ $stats['assigned_pending'] }}</p>
                </div>
                <div class="bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-gray-800 rounded-xl p-4 shadow-xs">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Aprobadas') }}</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $stats['approved'] }}</p>
                </div>
                <div class="bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-gray-800 rounded-xl p-4 shadow-xs">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Rechazadas') }}</p>
                    <p class="mt-1 text-2xl font-bold text-red-600 dark:text-red-400">{{ $stats['rejected'] }}</p>
                </div>
            </div>

            <!-- Buscador y Filtros -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('approvals.index') }}" x-on:submit="tableLoading = true" class="flex flex-col lg:flex-row gap-3">
                    <div class="flex-1">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar por folio (APR-...), asunto, colaborador o solicitante..."
                            class="w-full"
                        />
                    </div>

                    <div class="w-full lg:w-48">
                        <select
                            name="status"
                            aria-label="{{ __('Filtrar por estatus') }}"
                            class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                        >
                            <option value="">{{ __('Todos los estatus') }}</option>
                            @foreach (\App\Enums\ApprovalStatus::cases() as $case)
                                <option value="{{ $case->value }}" @selected($statusFilter === $case->value)>
                                    {{ $case->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full lg:w-52">
                        <select
                            name="scope"
                            aria-label="{{ __('Filtrar por bandeja') }}"
                            class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                        >
                            <option value="">{{ __('Todas las visibles') }}</option>
                            <option value="assigned_to_me" @selected($scopeFilter === 'assigned_to_me')>{{ __('Asignadas a mí') }}</option>
                            <option value="requested_by_me" @selected($scopeFilter === 'requested_by_me')>{{ __('Mis solicitudes') }}</option>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <x-primary-button type="submit" class="gap-1.5">
                            <svg class="group-data-[loading=true]:hidden w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <span>{{ __('Buscar') }}</span>
                        </x-primary-button>

                        @if ($hasFilters)
                            <a
                                href="{{ route('approvals.index') }}"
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

            <!-- Tabla de Solicitudes de Aprobación -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Folio / Tipo') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Asunto y Colaborador') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Solicitante / Aprobador') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Estatus') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Registro') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Acciones') }}</th>
                            </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="6" x-show="tableLoading" x-cloak />

                        <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($approvals as $approval)
                                @php
                                    $employeeLabel = $approval->employee
                                        ? $approval->employee->code.' — '.$approval->employee->full_name
                                        : '—';
                                    $requesterLabel = $approval->requester
                                        ? $approval->requester->name.' ('.'@'.$approval->requester->username.')'
                                        : '—';
                                    $assigneeLabel = $approval->assignee
                                        ? $approval->assignee->name
                                        : __('Cualquier aprobador autorizado');
                                    $deciderLabel = $approval->decider
                                        ? $approval->decider->name
                                        : '—';
                                    $rowBreakdown = $approval->dayBreakdown();
                                    $rowDaysCount = is_array($approval->metadata) ? ($approval->metadata['days_count'] ?? null) : null;
                                    $rowPdfUrl = ($approval->approvable_type === 'App\\Models\\LeaveRequest' && $approval->approvable_id)
                                        ? route('leaves.pdf', $approval->approvable_id)
                                        : '';
                                @endphp
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                            {{ $approval->folio }}
                                        </span>
                                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $approval->typeLabel() }}
                                        </div>
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $approval->title }}
                                        </div>
                                        @if ($approval->employee)
                                            <div class="mt-0.5 text-xs font-medium text-indigo-600 dark:text-indigo-400">
                                                {{ $employeeLabel }}
                                            </div>
                                        @endif
                                        @if ($approval->branch)
                                            <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                                {{ __('Sucursal:') }} {{ $approval->branch->name }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-xs text-gray-700 dark:text-gray-200">
                                            <span class="font-medium text-gray-500 dark:text-gray-400">{{ __('Solicitó:') }}</span>
                                            {{ $approval->requester?->name ?? '—' }}
                                        </div>
                                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            <span class="font-medium">{{ __('Asignado:') }}</span>
                                            {{ $assigneeLabel }}
                                        </div>
                                        @if ($approval->decider)
                                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                <span class="font-medium">{{ __('Resolvió:') }}</span>
                                                {{ $deciderLabel }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $approval->status->badgeColor() }}">
                                            {{ $approval->status->label() }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500 dark:text-gray-400">
                                        <div>{{ $approval->created_at?->format('d/m/Y H:i') }}</div>
                                        @if ($approval->decided_at)
                                            <div class="mt-0.5 text-[11px] text-gray-400 dark:text-gray-500">
                                                {{ __('Decisión:') }} {{ $approval->decided_at->format('d/m/Y H:i') }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <!-- Ver detalle -->
                                            <x-icon-button
                                                :label="__('Ver detalle de solicitud')"
                                                action="openDetail"
                                                :payload="[
                                                    'folio' => $approval->folio,
                                                    'type_label' => $approval->typeLabel(),
                                                    'title' => $approval->title,
                                                    'summary' => $approval->summary ?? '',
                                                    'status_label' => $approval->status->label(),
                                                    'status_badge' => $approval->status->badgeColor(),
                                                    'branch_name' => $approval->branch?->name ?? __('General'),
                                                    'employee_label' => $employeeLabel,
                                                    'requester_name' => $requesterLabel,
                                                    'assignee_name' => $assigneeLabel,
                                                    'decider_name' => $deciderLabel,
                                                    'created_at' => $approval->created_at?->format('d/m/Y H:i') ?? '',
                                                    'decided_at' => $approval->decided_at?->format('d/m/Y H:i') ?? '',
                                                    'decision_notes' => $approval->decision_notes ?? '',
                                                    'breakdown' => $rowBreakdown,
                                                    'days_count' => $rowDaysCount,
                                                    'pdf_url' => $rowPdfUrl,
                                                ]"
                                            >
                                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                </svg>
                                            </x-icon-button>

                                            <!-- Aprobar / Rechazar -->
                                            @if ($approval->canBeDecidedBy($actor))
                                                <x-icon-button
                                                    :label="__('Resolver solicitud')"
                                                    variant="primary"
                                                    action="openDecide"
                                                    :payload="[
                                                        'id' => $approval->id,
                                                        'folio' => $approval->folio,
                                                        'title' => $approval->title,
                                                        'summary' => $approval->summary ?? '',
                                                        'requester_name' => $requesterLabel,
                                                        'breakdown' => $rowBreakdown,
                                                        'days_count' => $rowDaysCount,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                    </svg>
                                                </x-icon-button>
                                            @endif

                                            <!-- Cancelar -->
                                            @if ($approval->canBeCancelledBy($actor))
                                                <x-icon-button
                                                    :label="__('Cancelar solicitud')"
                                                    variant="danger"
                                                    action="openCancel"
                                                    :payload="[
                                                        'id' => $approval->id,
                                                        'folio' => $approval->folio,
                                                        'title' => $approval->title,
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
                                    <td colspan="6">
                                        <x-empty-state
                                            :title="$hasFilters ? __('Sin coincidencias en la bandeja') : __('No hay solicitudes de aprobación')"
                                            :description="$hasFilters
                                                ? __('No encontramos solicitudes con los criterios seleccionados.')
                                                : __('Aquí aparecerán las solicitudes de vacaciones, permisos y autorizaciones internas de la empresa activa.')"
                                        >
                                            @if ($hasFilters)
                                                <x-slot name="action">
                                                    <a
                                                        href="{{ route('approvals.index') }}"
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

                @if ($approvals->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $approvals->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: NUEVA SOLICITUD DE AUTORIZACIÓN -->
        @can('approvals.create')
            <x-modal name="create-approval" maxWidth="xl" :show="$errors->any() && old('_modal') === 'create-approval'" focusable>
                <form method="POST" action="{{ route('approvals.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-approval">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nueva Solicitud de Autorización') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Registra una solicitud interna para revisión. Si vinculas un colaborador y dejas vacío el aprobador, se canalizará automáticamente a su jefe directo si tiene usuario activo.') }}
                    </p>

                    <div class="mt-6 space-y-4">
                        <div>
                            <x-input-label for="create_title" :value="__('Asunto de la solicitud')" />
                            <x-text-input
                                id="create_title"
                                name="title"
                                type="text"
                                maxlength="160"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-approval' ? old('title') : ''"
                                placeholder="Ej. Autorización de salida anticipada o cambio de guardia"
                                required
                            />
                            @if (old('_modal') === 'create-approval')
                                <x-input-error :messages="$errors->get('title')" class="mt-2" />
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="create_employee_id" :value="__('Colaborador relacionado (opcional)')" />
                                <select
                                    id="create_employee_id"
                                    name="employee_id"
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                >
                                    <option value="">{{ __('— Sin colaborador específico —') }}</option>
                                    @foreach ($employees as $emp)
                                        <option
                                            value="{{ $emp->id }}"
                                            @selected(old('_modal') === 'create-approval' && (int) old('employee_id') === $emp->id)
                                        >
                                            {{ $emp->code }} — {{ $emp->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if (old('_modal') === 'create-approval')
                                    <x-input-error :messages="$errors->get('employee_id')" class="mt-2" />
                                @endif
                            </div>

                            <div>
                                <x-input-label for="create_branch_id" :value="__('Sucursal (opcional)')" />
                                <select
                                    id="create_branch_id"
                                    name="branch_id"
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                                >
                                    <option value="">{{ __('Sucursal en contexto / General') }}</option>
                                    @foreach ($branches as $br)
                                        <option
                                            value="{{ $br->id }}"
                                            @selected(old('_modal') === 'create-approval' && (int) old('branch_id') === $br->id)
                                        >
                                            {{ $br->code }} — {{ $br->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if (old('_modal') === 'create-approval')
                                    <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                                @endif
                            </div>
                        </div>

                        <div>
                            <x-input-label for="create_assigned_to" :value="__('Aprobador específico (opcional)')" />
                            <select
                                id="create_assigned_to"
                                name="assigned_to"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('— Jefe directo o cualquier aprobador autorizado —') }}</option>
                                @foreach ($approvers as $usr)
                                    <option
                                        value="{{ $usr->id }}"
                                        @selected(old('_modal') === 'create-approval' && (int) old('assigned_to') === $usr->id)
                                    >
                                        {{ $usr->name }} ({{ '@'.$usr->username }})
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-approval')
                                <x-input-error :messages="$errors->get('assigned_to')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="create_summary" :value="__('Detalle o justificación')" />
                            <textarea
                                id="create_summary"
                                name="summary"
                                rows="3"
                                maxlength="1500"
                                placeholder="Describe las fechas, motivo o condiciones que requieren visto bueno..."
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >{{ old('_modal') === 'create-approval' ? old('summary') : '' }}</textarea>
                            @if (old('_modal') === 'create-approval')
                                <x-input-error :messages="$errors->get('summary')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Enviar solicitud') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: DETALLE DE SOLICITUD -->
        <x-modal name="detail-approval" maxWidth="lg" focusable>
            <div class="p-6 space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300" x-text="detailApproval.folio"></span>
                        <h2 class="mt-2 text-lg font-semibold text-gray-900 dark:text-gray-100" x-text="detailApproval.title"></h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400" x-text="detailApproval.type_label"></p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" :class="detailApproval.status_badge" x-text="detailApproval.status_label"></span>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm bg-gray-50 dark:bg-gray-800/60 border border-gray-200/80 dark:border-gray-800 rounded-lg p-4">
                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('Colaborador') }}</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100" x-text="detailApproval.employee_label"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('Sucursal') }}</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100" x-text="detailApproval.branch_name"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('Solicitado por') }}</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100" x-text="detailApproval.requester_name"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('Asignado a') }}</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100" x-text="detailApproval.assignee_name"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('Fecha de registro') }}</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100" x-text="detailApproval.created_at"></dd>
                    </div>
                    <div x-show="detailApproval.decided_at !== ''">
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('Resuelto por / Fecha') }}</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100">
                            <span x-text="detailApproval.decider_name"></span>
                            <span class="text-xs text-gray-500 dark:text-gray-400" x-text="'(' + detailApproval.decided_at + ')'"></span>
                        </dd>
                    </div>
                </dl>

                <div x-show="detailApproval.summary !== ''">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ __('Detalle / Justificación') }}</h3>
                    <p class="mt-1 text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-3" x-text="detailApproval.summary"></p>
                </div>

                <!-- Desglose visual día por día en detalle de aprobación -->
                <div
                    x-show="detailApproval.breakdown && detailApproval.breakdown.length > 0"
                    x-cloak
                    class="rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/80 dark:bg-gray-800/50 p-3.5 space-y-2"
                >
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ __('Desglose de días del rango solicitado') }}</span>
                        <span x-show="detailApproval.days_count !== null" class="font-bold text-indigo-600 dark:text-indigo-400" x-text="'Hábiles: ' + detailApproval.days_count"></span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto">
                        <template x-for="d in detailApproval.breakdown" :key="'det-' + d.date">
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

                <div x-show="detailApproval.decision_notes !== ''">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ __('Comentarios de resolución') }}</h3>
                    <p class="mt-1 text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-3" x-text="detailApproval.decision_notes"></p>
                </div>

                <div class="pt-2 flex items-center justify-between gap-3">
                    <div>
                        <a
                            x-show="detailApproval.pdf_url !== ''"
                            :href="detailApproval.pdf_url"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 rounded-md font-semibold text-xs uppercase tracking-wider hover:bg-indigo-100 dark:hover:bg-indigo-500/25 transition"
                        >
                            {{ __('Ver formato PDF') }}
                        </a>
                    </div>
                    <x-secondary-button x-on:click="$dispatch('close')">
                        {{ __('Cerrar') }}
                    </x-secondary-button>
                </div>
            </div>
        </x-modal>

        <!-- MODAL: APROBAR O RECHAZAR SOLICITUD -->
        @can('approvals.approve')
            <x-modal name="decide-approval" maxWidth="lg" :show="$errors->any() && old('_modal') === 'decide-approval'" focusable>
                <form
                    method="POST"
                    :action="@js(url('/approvals')) + '/' + decideForm.id + '/decide'"
                    class="p-6"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="decide-approval">
                    <input type="hidden" name="approval_id" :value="decideForm.id">
                    <input type="hidden" name="approval_folio" :value="decideForm.folio">
                    <input type="hidden" name="approval_title" :value="decideForm.title">
                    <input type="hidden" name="approval_summary" :value="decideForm.summary">
                    <input type="hidden" name="approval_requester" :value="decideForm.requester_name">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Resolver Solicitud') }}
                        <span class="font-mono text-sm text-indigo-600 dark:text-indigo-400" x-text="decideForm.folio"></span>
                    </h2>
                    <p class="mt-1 text-sm font-medium text-gray-800 dark:text-gray-200" x-text="decideForm.title"></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Solicitante:') }} <span x-text="decideForm.requester_name"></span>
                    </p>

                    <div x-show="decideForm.summary !== ''" class="mt-3 text-xs text-gray-600 dark:text-gray-300 bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-800 rounded-lg p-3 whitespace-pre-line" x-text="decideForm.summary"></div>

                    <!-- Desglose visual día por día al aprobar o rechazar -->
                    <div
                        x-show="decideForm.breakdown && decideForm.breakdown.length > 0"
                        x-cloak
                        class="mt-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/80 dark:bg-gray-800/50 p-3.5 space-y-2"
                    >
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-gray-700 dark:text-gray-200">{{ __('Desglose de días a autorizar') }}</span>
                            <span x-show="decideForm.days_count !== null" class="font-bold text-indigo-600 dark:text-indigo-400" x-text="'Total hábil: ' + decideForm.days_count"></span>
                        </div>
                        <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto">
                            <template x-for="d in decideForm.breakdown" :key="'dec-' + d.date">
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

                    <div class="mt-5 space-y-4">
                        <div>
                            <x-input-label :value="__('Decisión')" />
                            <div class="mt-2 grid grid-cols-2 gap-3">
                                <label
                                    :class="decideForm.decision === 'approve'
                                        ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-500/10 text-emerald-800 dark:text-emerald-300 ring-1 ring-emerald-500'
                                        : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800'"
                                    class="cursor-pointer flex items-center justify-center gap-2 rounded-lg border px-4 py-2.5 text-sm font-semibold transition"
                                >
                                    <input type="radio" name="decision" value="approve" x-model="decideForm.decision" class="sr-only">
                                    <span>{{ __('Aprobar') }}</span>
                                </label>

                                <label
                                    :class="decideForm.decision === 'reject'
                                        ? 'border-red-500 bg-red-50/70 dark:bg-red-500/10 text-red-800 dark:text-red-300 ring-1 ring-red-500'
                                        : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800'"
                                    class="cursor-pointer flex items-center justify-center gap-2 rounded-lg border px-4 py-2.5 text-sm font-semibold transition"
                                >
                                    <input type="radio" name="decision" value="reject" x-model="decideForm.decision" class="sr-only">
                                    <span>{{ __('Rechazar') }}</span>
                                </label>
                            </div>
                            @if (old('_modal') === 'decide-approval')
                                <x-input-error :messages="$errors->get('decision')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <label for="decide_notes" class="block font-medium text-sm text-gray-700 dark:text-gray-300">
                                <span x-text="decideForm.decision === 'reject' ? @js(__('Motivo del rechazo (obligatorio)')) : @js(__('Comentarios (opcional)'))"></span>
                            </label>
                            <textarea
                                id="decide_notes"
                                name="decision_notes"
                                rows="3"
                                maxlength="500"
                                x-model="decideForm.decision_notes"
                                :required="decideForm.decision === 'reject'"
                                placeholder="Escribe una observación o el motivo de tu resolución..."
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            ></textarea>
                            @if (old('_modal') === 'decide-approval')
                                <x-input-error :messages="$errors->get('decision_notes')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cerrar') }}
                        </x-secondary-button>
                        <x-primary-button x-show="decideForm.decision === 'approve'">
                            {{ __('Confirmar aprobación') }}
                        </x-primary-button>
                        <x-danger-button x-show="decideForm.decision === 'reject'" x-cloak>
                            {{ __('Confirmar rechazo') }}
                        </x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: CANCELAR SOLICITUD PENDIENTE -->
        <x-modal name="cancel-approval" maxWidth="md" :show="$errors->any() && old('_modal') === 'cancel-approval'" focusable>
            <form
                method="POST"
                :action="@js(url('/approvals')) + '/' + cancelForm.id + '/cancel'"
                class="p-6"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="cancel-approval">
                <input type="hidden" name="approval_id" :value="cancelForm.id">
                <input type="hidden" name="approval_folio" :value="cancelForm.folio">
                <input type="hidden" name="approval_title" :value="cancelForm.title">

                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                    {{ __('¿Cancelar solicitud pendiente?') }}
                </h2>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('La solicitud') }}
                    <span class="font-mono font-semibold text-gray-900 dark:text-gray-100" x-text="cancelForm.folio"></span>
                    — <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="cancelForm.title"></span>
                    {{ __('pasará a estatus Cancelada y ya no podrá aprobarse.') }}
                </p>

                <div class="mt-4">
                    <x-input-label for="cancel_notes" :value="__('Motivo de cancelación (opcional)')" />
                    <textarea
                        id="cancel_notes"
                        name="decision_notes"
                        rows="2"
                        maxlength="500"
                        x-model="cancelForm.decision_notes"
                        class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                    ></textarea>
                    @if (old('_modal') === 'cancel-approval')
                        <x-input-error :messages="$errors->get('decision_notes')" class="mt-2" />
                    @endif
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">
                        {{ __('Volver') }}
                    </x-secondary-button>
                    <x-danger-button>
                        {{ __('Cancelar solicitud') }}
                    </x-danger-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
