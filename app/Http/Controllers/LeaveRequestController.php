<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Enums\LeaveType;
use App\Http\Requests\StoreLeaveRequest;
use App\Http\Requests\UpdateVacationBalanceRequest;
use App\Models\ApprovalRequest;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\VacationBalance;
use App\Support\PrivilegeGuard;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $actor = $request->user();
        $tab = $request->input('tab') === 'balances' ? 'balances' : 'requests';
        $search = trim((string) $request->input('search'));
        $statusInput = trim((string) $request->input('status'));
        $statusFilter = ApprovalStatus::tryFrom($statusInput)?->value ?? '';
        $typeInput = trim((string) $request->input('type'));
        $typeFilter = LeaveType::tryFrom($typeInput)?->value ?? '';
        $escapedSearch = addcslashes($search, '%_\\');

        $canManageOthers = $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE) || $actor->can('leaves.edit');

        // Empleados elegibles para el selector de alta y cálculo de saldos
        $eligibleEmployeesQuery = Employee::query()
            ->with(['branch'])
            ->where('company_id', $company->id)
            ->where('type', EmployeeType::Empleado)
            ->where('status', EmployeeStatus::Activo);

        $this->applyEmployeeScope($eligibleEmployeesQuery, $actor, $company, $canManageOthers);

        $eligibleEmployees = (clone $eligibleEmployeesQuery)
            ->orderBy('paternal_surname')
            ->orderBy('first_name')
            ->get();

        // Sincronizar en lectura los saldos vigentes de los empleados visibles para mostrar disponibilidad exacta
        $employeeBalancesMap = [];
        foreach ($eligibleEmployees as $emp) {
            $balance = VacationBalance::ensureCurrentForEmployee($emp);
            $employeeBalancesMap[$emp->id] = [
                'service_year' => $balance->service_year,
                'available_days' => $balance->availableDays(),
                'granted_days' => $balance->grantedDays(),
            ];
        }

        // Listado de solicitudes
        $leaveRequests = LeaveRequest::query()
            ->with(['employee.branch', 'approvalRequest', 'requester', 'decider'])
            ->where('company_id', $company->id)
            ->when(! $canManageOthers, static function (Builder $query) use ($actor): void {
                $query->where(static function (Builder $q) use ($actor): void {
                    $q->where('requested_by', $actor->id)
                        ->orWhereHas('employee', static function (Builder $eq) use ($actor): void {
                            $eq->where('user_id', $actor->id);
                        });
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

        // Listado de saldos por antigüedad (solo el ciclo vigente de cada empleado elegible)
        $currentBalanceIds = [];
        foreach ($eligibleEmployees as $emp) {
            $cycle = VacationBalance::resolveCycleForEmployee($emp);
            $matchedId = VacationBalance::query()
                ->where('employee_id', $emp->id)
                ->where('service_year', $cycle['service_year'])
                ->value('id');

            if ($matchedId !== null) {
                $currentBalanceIds[] = (int) $matchedId;
            }
        }

        $vacationBalances = VacationBalance::query()
            ->with(['employee.branch', 'employee.department'])
            ->where('company_id', $company->id)
            ->whereIn('id', $currentBalanceIds)
            ->when($search !== '' && $tab === 'balances', static function (Builder $query) use ($escapedSearch): void {
                $query->whereHas('employee', static function (Builder $eq) use ($escapedSearch): void {
                    $eq->whereLike('code', "%{$escapedSearch}%")
                        ->orWhereLike('first_name', "%{$escapedSearch}%")
                        ->orWhereLike('paternal_surname', "%{$escapedSearch}%")
                        ->orWhereLike('maternal_surname', "%{$escapedSearch}%");
                });
            })
            ->orderByDesc('service_year')
            ->orderBy('employee_id')
            ->paginate(10, ['*'], 'balances_page')
            ->withQueryString();

        return view('leaves.index', compact(
            'company',
            'tab',
            'leaveRequests',
            'vacationBalances',
            'eligibleEmployees',
            'employeeBalancesMap',
            'canManageOthers',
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
                ->with('manager.user')
                ->where('company_id', $company->id)
                ->findOrFail((int) $validated['employee_id']);

            $leaveType = LeaveType::from($validated['type']);
            $startDate = CarbonImmutable::parse($validated['start_date'])->startOfDay();
            $endDate = CarbonImmutable::parse($validated['end_date'])->startOfDay();

            $daysCount = LeaveRequest::calculateBusinessDays(
                $company->id,
                $employee->branch_id,
                $startDate,
                $endDate,
            );

            $balance = null;

            if ($leaveType->deductsVacation()) {
                $ensured = VacationBalance::ensureCurrentForEmployee($employee, $actor->id);
                $balance = VacationBalance::query()
                    ->lockForUpdate()
                    ->findOrFail($ensured->id);

                if ($daysCount > $balance->availableDays()) {
                    throw ValidationException::withMessages([
                        'end_date' => 'El saldo disponible de vacaciones cambió y ya no cubre los días solicitados.',
                    ]);
                }

                $balance->update([
                    'pending_days' => round((float) $balance->pending_days + $daysCount, 2),
                    'updated_by' => $actor->id,
                ]);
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
                sprintf('Periodo: %s al %s (%d %s).', $startDate->format('d/m/Y'), $endDate->format('d/m/Y'), $daysCount, $daysWord),
            ];

            if (! empty($validated['reason'])) {
                $summaryLines[] = 'Motivo: '.$validated['reason'];
            }

            $approval = ApprovalRequest::openForModel($leaveRequest, [
                'company_id' => $company->id,
                'branch_id' => $employee->branch_id,
                'employee_id' => $employee->id,
                'module_key' => 'hr',
                'title' => mb_substr($title, 0, 160),
                'summary' => implode("\n", $summaryLines),
                'metadata' => [
                    'leave_type' => $leaveType->value,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'days_count' => $daysCount,
                ],
                'requested_by' => $actor->id,
                'assigned_to' => $assignedTo,
            ]);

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

        $canCancel = $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)
            || $isOwner
            || (
                $actor->can('leaves.cancel')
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
                VacationBalance::ensureCurrentForEmployee($employee, $actorId);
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

        $validated = $request->validated();

        $balance->update([
            'adjustment_days' => round((float) $validated['adjustment_days'], 2),
            'notes' => $validated['notes'] ?? null,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('leaves.index', ['tab' => 'balances'])
            ->with('success', trans('leaves.balance_updated'));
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
