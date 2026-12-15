<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\DocumentType;
use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Enums\LeaveType;
use App\Enums\VacationMovementType;
use App\Http\Requests\StoreLeaveRequest;
use App\Http\Requests\UpdateVacationBalanceRequest;
use App\Models\ApprovalRequest;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\VacationBalance;
use App\Models\WorkSchedule;
use App\Support\PrivilegeGuard;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        WorkSchedule::ensureDefaultsForCompany($company);

        $actor = $request->user();
        $rawTab = (string) $request->input('tab', 'requests');
        $tab = in_array($rawTab, ['requests', 'balances', 'calendar'], true) ? $rawTab : 'requests';
        $search = trim((string) $request->input('search'));
        $statusInput = trim((string) $request->input('status'));
        $statusFilter = ApprovalStatus::tryFrom($statusInput)?->value ?? '';
        $typeInput = trim((string) $request->input('type'));
        $typeFilter = LeaveType::tryFrom($typeInput)?->value ?? '';
        $escapedSearch = addcslashes($search, '%_\\');

        $canManageOthers = $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE) || $actor->can('leaves.manage_all');
        $canAdjustBalances = $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE) || $actor->can('leaves.adjust_balance');

        // Empleados elegibles (si no tiene leaves.manage_all, estrictamente su propio expediente)
        $eligibleEmployeesQuery = Employee::query()
            ->with(['branch', 'workSchedule'])
            ->where('company_id', $company->id)
            ->where('type', EmployeeType::Empleado)
            ->where('status', EmployeeStatus::Activo);

        $this->applyEmployeeScope($eligibleEmployeesQuery, $actor, $company, $canManageOthers);

        $eligibleEmployees = (clone $eligibleEmployeesQuery)
            ->orderBy('paternal_surname')
            ->orderBy('first_name')
            ->get();

        // Sincronizar todos los periodos anuales devengados y preparar metadatos para vista previa reactiva
        $employeesMeta = [];
        $visibleEmployeeIds = [];

        foreach ($eligibleEmployees as $emp) {
            $visibleEmployeeIds[] = $emp->id;
            $periods = VacationBalance::syncPeriodsForEmployee($emp);
            $restDays = $emp->effectiveRestDays();
            $scheduleLabel = $emp->workSchedule instanceof WorkSchedule && $emp->workSchedule->is_active
                ? $emp->workSchedule->name.' (Descansa: '.$emp->workSchedule->restDaysLabel().')'
                : 'Jornada predeterminada (Descansa: '.$this->formatRestDays($restDays).')';

            $periodsForJs = $periods
                ->map(static fn (VacationBalance $b): array => [
                    'id' => (string) $b->id,
                    'service_year' => $b->service_year,
                    'label' => $b->periodLabel().' — '.number_format($b->availableDays(), 2).' días disp.',
                    'available_days' => $b->availableDays(),
                ])
                ->values()
                ->all();

            $defaultPeriod = collect($periodsForJs)->first(static fn (array $p): bool => $p['available_days'] > 0)
                ?? collect($periodsForJs)->last();

            $employeesMeta[(string) $emp->id] = [
                'branch_id' => $emp->branch_id !== null ? (string) $emp->branch_id : '',
                'rest_days' => $restDays,
                'schedule_label' => $scheduleLabel,
                'default_period_id' => $defaultPeriod['id'] ?? '',
                'periods' => $periodsForJs,
            ];
        }

        // Festivos de la empresa activa para el desglose día por día en modal y calendario
        $holidaysForJs = Holiday::query()
            ->where('company_id', $company->id)
            ->orderBy('holiday_date')
            ->get(['holiday_date', 'name', 'branch_id'])
            ->map(static fn (Holiday $h): array => [
                'date' => $h->holiday_date->format('Y-m-d'),
                'name' => $h->name,
                'branch_id' => $h->branch_id !== null ? (string) $h->branch_id : '',
            ])
            ->values()
            ->all();

        // Listado de solicitudes
        $leaveRequests = LeaveRequest::query()
            ->with(['employee.branch', 'vacationBalance', 'approvalRequest', 'requester', 'decider'])
            ->where('company_id', $company->id)
            ->when(! $canManageOthers, static function (Builder $query) use ($actor): void {
                $query->whereHas('employee', static function (Builder $eq) use ($actor): void {
                    $eq->where('user_id', $actor->id);
                });
            })
            ->when(
                $canManageOthers && ! $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE) && $actor->branches()->exists(),
                static function (Builder $query) use ($actor, $company): void {
                    $branchIds = $actor->accessibleBranches()
                        ->where('company_id', $company->id)
                        ->pluck('id')
                        ->all();

                    $query->where(static function (Builder $q) use ($branchIds, $actor): void {
                        $q->whereNull('branch_id')
                            ->orWhereIn('branch_id', $branchIds)
                            ->orWhere('requested_by', $actor->id);
                    });
                }
            )
            ->when($statusFilter !== '', static function (Builder $query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->when($typeFilter !== '', static function (Builder $query) use ($typeFilter): void {
                $query->where('type', $typeFilter);
            })
            ->when($search !== '' && $tab === 'requests', static function (Builder $query) use ($escapedSearch): void {
                $query->where(static function (Builder $q) use ($escapedSearch): void {
                    $q->whereLike('reason', "%{$escapedSearch}%")
                        ->orWhereHas('employee', static function (Builder $eq) use ($escapedSearch): void {
                            $eq->whereLike('code', "%{$escapedSearch}%")
                                ->orWhereLike('first_name', "%{$escapedSearch}%")
                                ->orWhereLike('paternal_surname', "%{$escapedSearch}%")
                                ->orWhereLike('maternal_surname', "%{$escapedSearch}%");
                        })
                        ->orWhereHas('approvalRequest', static function (Builder $aq) use ($escapedSearch): void {
                            $aq->whereLike('folio', "%{$escapedSearch}%");
                        });
                });
            })
            ->orderByRaw("CASE WHEN status = 'pendiente' THEN 0 ELSE 1 END")
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'requests_page')
            ->withQueryString();

        // Listado completo de periodos anuales por colaborador con Kardex precargado
        $vacationBalances = VacationBalance::query()
            ->with(['employee.branch', 'movements.creator'])
            ->where('company_id', $company->id)
            ->whereIn('employee_id', $visibleEmployeeIds !== [] ? $visibleEmployeeIds : [0])
            ->when($search !== '' && $tab === 'balances', static function (Builder $query) use ($escapedSearch): void {
                $query->whereHas('employee', static function (Builder $eq) use ($escapedSearch): void {
                    $eq->whereLike('code', "%{$escapedSearch}%")
                        ->orWhereLike('first_name', "%{$escapedSearch}%")
                        ->orWhereLike('paternal_surname', "%{$escapedSearch}%")
                        ->orWhereLike('maternal_surname', "%{$escapedSearch}%");
                });
            })
            ->orderBy('employee_id')
            ->orderByDesc('service_year')
            ->paginate(12, ['*'], 'balances_page')
            ->withQueryString();

        // Datos del Calendario Mensual (pestaña calendar)
        $calendarData = $this->buildCalendarData($request, $company, $eligibleEmployees);

        return view('leaves.index', compact(
            'company',
            'tab',
            'leaveRequests',
            'vacationBalances',
            'eligibleEmployees',
            'employeesMeta',
            'holidaysForJs',
            'canManageOthers',
            'canAdjustBalances',
            'calendarData',
            'search',
            'statusFilter',
            'typeFilter',
        ));
    }

    public function store(StoreLeaveRequest $request): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $actor = $request->user();
        $validated = $request->validated();

        $folio = DB::transaction(static function () use ($company, $actor, $validated): string {
            $employee = Employee::query()
                ->with(['manager.user', 'workSchedule'])
                ->where('company_id', $company->id)
                ->findOrFail((int) $validated['employee_id']);

            $leaveType = LeaveType::from($validated['type']);
            $startDate = CarbonImmutable::parse($validated['start_date'])->startOfDay();
            $endDate = CarbonImmutable::parse($validated['end_date'])->startOfDay();

            $restDays = $employee->effectiveRestDays();
            $daysCount = LeaveRequest::calculateBusinessDays(
                $company->id,
                $employee->branch_id,
                $startDate,
                $endDate,
                $restDays,
            );
            $breakdown = LeaveRequest::buildBreakdownItems(
                $company->id,
                $employee->branch_id,
                $startDate,
                $endDate,
                $restDays,
            );

            $balance = null;

            if ($leaveType->deductsVacation()) {
                VacationBalance::syncPeriodsForEmployee($employee, $actor->id);

                $targetBalance = isset($validated['vacation_balance_id']) && $validated['vacation_balance_id'] !== null
                    ? VacationBalance::query()
                        ->where('company_id', $company->id)
                        ->where('employee_id', $employee->id)
                        ->findOrFail((int) $validated['vacation_balance_id'])
                    : VacationBalance::ensureCurrentForEmployee($employee, $actor->id);

                $balance = VacationBalance::query()
                    ->lockForUpdate()
                    ->findOrFail($targetBalance->id);

                if ($daysCount > $balance->availableDays()) {
                    throw ValidationException::withMessages([
                        'end_date' => 'El saldo disponible del periodo seleccionado cambió y ya no cubre los días solicitados.',
                    ]);
                }

                $balance->update([
                    'pending_days' => round((float) $balance->pending_days + $daysCount, 2),
                    'updated_by' => $actor->id,
                ]);
                $balance->refresh();
            }

            $leaveRequest = LeaveRequest::create([
                'company_id' => $company->id,
                'branch_id' => $employee->branch_id,
                'employee_id' => $employee->id,
                'vacation_balance_id' => $balance?->id,
                'type' => $leaveType,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'days_count' => $daysCount,
                'reason' => $validated['reason'] ?? null,
                'status' => ApprovalStatus::Pendiente,
                'requested_by' => $actor->id,
            ]);

            $assignedTo = null;
            if ($employee->manager?->user instanceof User) {
                $managerUser = $employee->manager->user;

                if (
                    $managerUser->isActive()
                    && ! $managerUser->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)
                    && $managerUser->id !== $actor->id
                ) {
                    $assignedTo = $managerUser->id;
                }
            }

            $daysWord = $daysCount === 1 ? 'día hábil' : 'días hábiles';
            $title = sprintf('%s (%d %s): %s', $leaveType->label(), $daysCount, $daysWord, $employee->full_name);

            $summaryLines = [
                sprintf('Periodo solicitado: %s al %s (%d %s).', $startDate->format('d/m/Y'), $endDate->format('d/m/Y'), $daysCount, $daysWord),
            ];

            if ($balance instanceof VacationBalance) {
                $summaryLines[] = 'Ciclo de vacaciones: '.$balance->periodLabel();
            }

            if (! empty($validated['reason'])) {
                $summaryLines[] = 'Motivo: '.$validated['reason'];
            }

            $approval = ApprovalRequest::openForModel($leaveRequest, [
                'company_id' => $company->id,
                'branch_id' => $employee->branch_id,
                'employee_id' => $employee->id,
                'module_key' => 'hr',
                'document_type' => DocumentType::Leaves,
                'title' => mb_substr($title, 0, 160),
                'summary' => implode("\n", $summaryLines),
                'metadata' => [
                    'leave_type' => $leaveType->value,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'days_count' => $daysCount,
                    'service_year' => $balance?->service_year,
                    'breakdown' => $breakdown,
                ],
                'requested_by' => $actor->id,
                'assigned_to' => $assignedTo,
            ]);

            if ($balance instanceof VacationBalance) {
                $balance->recordMovement(
                    VacationMovementType::ReservaSolicitud,
                    -$daysCount,
                    sprintf(
                        'Reserva por solicitud %s (%s al %s).',
                        $approval->folio,
                        $startDate->format('d/m/Y'),
                        $endDate->format('d/m/Y')
                    ),
                    $actor->id,
                    $leaveRequest->id,
                );
            }

            return $approval->folio;
        });

        return redirect()
            ->route('leaves.index')
            ->with('success', trans('leaves.created', ['folio' => $folio]));
    }

    public function cancel(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $leave->company_id !== $company->id, 404);

        $actor = $request->user();
        $leave->loadMissing(['employee', 'approvalRequest']);

        $isOwner = (int) $leave->requested_by === $actor->id
            || ($leave->employee !== null && $leave->employee->user_id !== null && (int) $leave->employee->user_id === $actor->id);

        $canCancelOthers = $actor->can('leaves.cancel') && $actor->can('leaves.manage_all');

        $canCancel = $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)
            || ($isOwner && $actor->can('leaves.cancel'))
            || $isOwner
            || (
                $canCancelOthers
                && (
                    ! $actor->branches()->exists()
                    || $leave->branch_id === null
                    || $actor->canAccessBranch((int) $leave->branch_id)
                )
            );

        abort_unless($canCancel, 403);

        if (! $leave->status->isPending()) {
            return redirect()
                ->route('leaves.index')
                ->with('error', trans('leaves.already_processed'));
        }

        $validated = $request->validate([
            'decision_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $notes = isset($validated['decision_notes']) && trim((string) $validated['decision_notes']) !== ''
            ? trim((string) $validated['decision_notes'])
            : null;

        DB::transaction(static function () use ($leave, $actor, $notes): void {
            if ($leave->approvalRequest instanceof ApprovalRequest && $leave->approvalRequest->status->isPending()) {
                $leave->approvalRequest->cancel($actor, $notes);

                return;
            }

            $dummyApproval = new ApprovalRequest([
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_notes' => $notes,
            ]);
            $leave->onApprovalCancelled($dummyApproval);
        });

        return redirect()
            ->route('leaves.index')
            ->with('success', trans('leaves.cancelled'));
    }

    public function syncBalances(Request $request): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $actorId = $request->user()->id;

        DB::transaction(static function () use ($company, $actorId): void {
            $employees = Employee::query()
                ->where('company_id', $company->id)
                ->where('type', EmployeeType::Empleado)
                ->where('status', EmployeeStatus::Activo)
                ->get();

            foreach ($employees as $employee) {
                VacationBalance::syncPeriodsForEmployee($employee, $actorId);
            }
        });

        return redirect()
            ->route('leaves.index', ['tab' => 'balances'])
            ->with('success', trans('leaves.balances_synced'));
    }

    public function updateBalance(UpdateVacationBalanceRequest $request, VacationBalance $balance): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $balance->company_id !== $company->id, 404);

        $actorId = $request->user()->id;
        $validated = $request->validated();

        DB::transaction(static function () use ($balance, $actorId, $validated): void {
            $locked = VacationBalance::query()->lockForUpdate()->findOrFail($balance->id);
            $previousAvailable = $locked->availableDays();
            $newAdjustment = round((float) $validated['adjustment_days'], 2);

            $locked->update([
                'adjustment_days' => $newAdjustment,
                'notes' => $validated['notes'],
                'updated_by' => $actorId,
            ]);
            $locked->refresh();

            $delta = round($locked->availableDays() - $previousAvailable, 2);

            $locked->recordMovement(
                VacationMovementType::AjusteManual,
                $delta,
                sprintf('Ajuste manual (nuevo ajuste total %s%s): %s', $newAdjustment > 0 ? '+' : '', number_format($newAdjustment, 2), $validated['notes']),
                $actorId,
            );
        });

        return redirect()
            ->route('leaves.index', ['tab' => 'balances'])
            ->with('success', trans('leaves.balance_updated'));
    }

    public function downloadPdf(Request $request, LeaveRequest $leave): Response
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $leave->company_id !== $company->id, 404);

        $actor = $request->user();
        $leave->load([
            'branch',
            'employee.department',
            'employee.workSchedule',
            'employee.manager',
            'vacationBalance',
            'approvalRequest',
            'requester',
            'decider',
        ]);

        $isOwner = (int) $leave->requested_by === $actor->id
            || ($leave->employee !== null && $leave->employee->user_id !== null && (int) $leave->employee->user_id === $actor->id);

        $hasBranchScope = ! $actor->branches()->exists()
            || $leave->branch_id === null
            || $actor->canAccessBranch((int) $leave->branch_id);

        $canViewPdf = $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)
            || $isOwner
            || ($actor->can('leaves.manage_all') && $hasBranchScope)
            || ($actor->can('approvals.approve') && $hasBranchScope);

        abort_unless($canViewPdf, 403);

        $folio = $leave->approvalRequest?->folio ?? ('SOL-'.$leave->id);
        $restDays = $leave->employee instanceof Employee ? $leave->employee->effectiveRestDays() : [0];
        $restDaysLabel = $this->formatRestDays($restDays);
        $breakdown = LeaveRequest::buildBreakdownItems(
            $company->id,
            $leave->branch_id,
            $leave->start_date,
            $leave->end_date,
            $restDays,
        );
        $logoDataUri = $company->logoDataUri();

        $safeFilename = preg_replace('/[^A-Za-z0-9_-]+/', '-', $folio) ?: 'solicitud';

        return Pdf::loadView('leaves.pdf', compact(
            'company',
            'leave',
            'folio',
            'restDaysLabel',
            'breakdown',
            'logoDataUri',
        ))
            ->setPaper('letter')
            ->stream('Solicitud-'.$safeFilename.'.pdf');
    }

    /**
     * Construye la matriz del calendario mensual mostrando descansos, días festivos y ausencias del colaborador elegido.
     *
     * @param  Collection<int, Employee>  $eligibleEmployees
     * @return array<string, mixed>
     */
    private function buildCalendarData(Request $request, Company $company, $eligibleEmployees): array
    {
        $monthParam = trim((string) $request->input('month'));
        $monthDate = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam) === 1
            ? CarbonImmutable::createFromFormat('Y-m-d', $monthParam.'-01')->startOfMonth()
            : CarbonImmutable::today()->startOfMonth();

        $selectedEmpId = $request->filled('calendar_employee_id') ? (int) $request->input('calendar_employee_id') : null;
        $calendarEmployee = $selectedEmpId !== null
            ? ($eligibleEmployees->firstWhere('id', $selectedEmpId) ?? $eligibleEmployees->first())
            : $eligibleEmployees->first();

        $restDays = $calendarEmployee instanceof Employee ? $calendarEmployee->effectiveRestDays() : [0];
        $branchId = $calendarEmployee instanceof Employee ? $calendarEmployee->branch_id : null;

        $monthStart = $monthDate->startOfMonth();
        $monthEnd = $monthDate->endOfMonth();

        $holidaysByDate = Holiday::query()
            ->where('company_id', $company->id)
            ->whereBetween('holiday_date', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
            ->where(static function ($q) use ($branchId): void {
                $q->whereNull('branch_id');
                if ($branchId !== null) {
                    $q->orWhere('branch_id', $branchId);
                }
            })
            ->get()
            ->keyBy(static fn (Holiday $h): string => $h->holiday_date->format('Y-m-d'));

        $leavesInMonth = $calendarEmployee instanceof Employee
            ? LeaveRequest::query()
                ->where('employee_id', $calendarEmployee->id)
                ->whereIn('status', [ApprovalStatus::Pendiente->value, ApprovalStatus::Aprobada->value])
                ->whereDate('start_date', '<=', $monthEnd->format('Y-m-d'))
                ->whereDate('end_date', '>=', $monthStart->format('Y-m-d'))
                ->get()
            : collect();

        // Alinear cuadrícula de Lunes (ISO 1) a Domingo (ISO 7)
        $gridStart = $monthStart->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $monthEnd->endOfWeek(CarbonImmutable::SUNDAY);

        $days = [];
        $cursor = $gridStart;
        $todayStr = CarbonImmutable::today()->format('Y-m-d');

        while ($cursor->lessThanOrEqualTo($gridEnd)) {
            $dateStr = $cursor->format('Y-m-d');
            $inMonth = $cursor->month === $monthDate->month;
            $isRest = in_array($cursor->dayOfWeek, $restDays, true);
            /** @var Holiday|null $holiday */
            $holiday = $holidaysByDate->get($dateStr);

            $dayLeaves = [];
            foreach ($leavesInMonth as $lv) {
                if ($dateStr >= $lv->start_date->format('Y-m-d') && $dateStr <= $lv->end_date->format('Y-m-d')) {
                    $dayLeaves[] = [
                        'label' => $lv->type->label(),
                        'status' => $lv->status->label(),
                        'is_pending' => $lv->status === ApprovalStatus::Pendiente,
                    ];
                }
            }

            $days[] = [
                'date' => $dateStr,
                'day_number' => $cursor->day,
                'in_month' => $inMonth,
                'is_today' => $dateStr === $todayStr,
                'is_rest' => $isRest,
                'holiday_name' => $holiday?->name,
                'leaves' => $dayLeaves,
            ];

            $cursor = $cursor->addDay();
        }

        return [
            'month_param' => $monthDate->format('Y-m'),
            'month_label' => ucfirst($monthDate->locale('es')->isoFormat('MMMM YYYY')),
            'prev_month' => $monthDate->subMonth()->format('Y-m'),
            'next_month' => $monthDate->addMonth()->format('Y-m'),
            'employee' => $calendarEmployee,
            'rest_label' => $this->formatRestDays($restDays),
            'days' => $days,
        ];
    }

    /**
     * @param  list<int>  $restDays
     */
    private function formatRestDays(array $restDays): string
    {
        $short = WorkSchedule::shortWeekdays();
        $labels = [];

        foreach ($short as $dayInt => $label) {
            if (in_array($dayInt, $restDays, true)) {
                $labels[] = $label;
            }
        }

        return $labels !== [] ? implode(', ', $labels) : 'Dom';
    }

    /**
     * @param  Builder<Employee>  $query
     */
    private function applyEmployeeScope(Builder $query, User $actor, Company $company, bool $canManageOthers): void
    {
        if (! $canManageOthers) {
            $query->where('user_id', $actor->id);

            return;
        }

        if (! $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE) && $actor->branches()->exists()) {
            $branchIds = $actor->accessibleBranches()
                ->where('company_id', $company->id)
                ->pluck('id')
                ->all();

            $query->where(static function (Builder $q) use ($branchIds): void {
                $q->whereNull('branch_id')
                    ->orWhereIn('branch_id', $branchIds);
            });
        }
    }
}
