<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\EmployeeStatus;
use App\Enums\UserStatus;
use App\Http\Requests\CancelApprovalRequest;
use App\Http\Requests\DecideApprovalRequest;
use App\Http\Requests\StoreApprovalRequest;
use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\PrivilegeGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApprovalRequestController extends Controller
{
    public function index(Request $request): View
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $actor = $request->user();
        $search = trim((string) $request->input('search'));
        $statusInput = trim((string) $request->input('status'));
        $statusFilter = ApprovalStatus::tryFrom($statusInput)?->value ?? '';
        $scopeInput = trim((string) $request->input('scope'));
        $scopeFilter = in_array($scopeInput, ['assigned_to_me', 'requested_by_me'], true) ? $scopeInput : '';
        $escapedSearch = addcslashes($search, '%_\\');

        $baseQuery = ApprovalRequest::query()->where('company_id', $company->id);
        $this->applyVisibilityScope($baseQuery, $actor, $company);

        $stats = [
            'pending' => (clone $baseQuery)->where('status', ApprovalStatus::Pendiente)->count(),
            'assigned_pending' => (clone $baseQuery)
                ->where('status', ApprovalStatus::Pendiente)
                ->where('assigned_to', $actor->id)
                ->count(),
            'approved' => (clone $baseQuery)->where('status', ApprovalStatus::Aprobada)->count(),
            'rejected' => (clone $baseQuery)->where('status', ApprovalStatus::Rechazada)->count(),
        ];

        $approvals = (clone $baseQuery)
            ->with(['branch', 'employee.workSchedule', 'requester', 'assignee', 'decider'])
            ->when($statusFilter !== '', static function (Builder $query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->when($scopeFilter === 'assigned_to_me', static function (Builder $query) use ($actor): void {
                $query->where('assigned_to', $actor->id);
            })
            ->when($scopeFilter === 'requested_by_me', static function (Builder $query) use ($actor): void {
                $query->where('requested_by', $actor->id);
            })
            ->when($search !== '', static function (Builder $query) use ($escapedSearch): void {
                $query->where(static function (Builder $q) use ($escapedSearch): void {
                    $q->whereLike('folio', "%{$escapedSearch}%")
                        ->orWhereLike('title', "%{$escapedSearch}%")
                        ->orWhereLike('summary', "%{$escapedSearch}%")
                        ->orWhereHas('requester', static function (Builder $rq) use ($escapedSearch): void {
                            $rq->whereLike('name', "%{$escapedSearch}%")
                                ->orWhereLike('username', "%{$escapedSearch}%");
                        })
                        ->orWhereHas('employee', static function (Builder $eq) use ($escapedSearch): void {
                            $eq->whereLike('code', "%{$escapedSearch}%")
                                ->orWhereLike('first_name', "%{$escapedSearch}%")
                                ->orWhereLike('paternal_surname', "%{$escapedSearch}%")
                                ->orWhereLike('maternal_surname', "%{$escapedSearch}%");
                        });
                });
            })
            ->orderByRaw("CASE WHEN status = 'pendiente' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $branches = Branch::query()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->when(
                ! $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE) && $actor->branches()->exists(),
                static function (Builder $query) use ($actor): void {
                    $query->whereIn('id', $actor->accessibleBranches()->pluck('id'));
                }
            )
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $employees = Employee::query()
            ->where('company_id', $company->id)
            ->where('status', EmployeeStatus::Activo)
            ->orderBy('paternal_surname')
            ->orderBy('first_name')
            ->get(['id', 'branch_id', 'code', 'first_name', 'paternal_surname', 'maternal_surname']);

        $approvers = User::withoutRole(PrivilegeGuard::SUPERADMIN_ROLE)
            ->where('status', UserStatus::Activo)
            ->when(! $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE), static function (Builder $query) use ($actor): void {
                $query->where('id', '!=', $actor->id);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'username']);

        return view('approvals.index', compact(
            'company',
            'approvals',
            'stats',
            'branches',
            'employees',
            'approvers',
            'search',
            'statusFilter',
            'scopeFilter',
        ));
    }

    public function store(StoreApprovalRequest $request): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $actor = $request->user();
        $validated = $request->validated();

        DB::transaction(static function () use ($company, $actor, $validated): void {
            $employee = isset($validated['employee_id']) && $validated['employee_id'] !== null
                ? Employee::query()
                    ->with('manager.user')
                    ->where('company_id', $company->id)
                    ->find((int) $validated['employee_id'])
                : null;

            $branchId = $validated['branch_id'] ?? $employee?->branch_id;

            if ($branchId === null) {
                $activeBranch = BranchContext::current();

                if ($activeBranch instanceof Branch && $activeBranch->company_id === $company->id) {
                    $branchId = $activeBranch->id;
                }
            }

            $assignedTo = $validated['assigned_to'] ?? null;

            if ($assignedTo === null && $employee?->manager?->user instanceof User) {
                $managerUser = $employee->manager->user;

                if (
                    $managerUser->isActive()
                    && ! $managerUser->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)
                    && $managerUser->id !== $actor->id
                ) {
                    $assignedTo = $managerUser->id;
                }
            }

            ApprovalRequest::create([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'employee_id' => $employee?->id,
                'approvable_type' => null,
                'approvable_id' => null,
                'module_key' => 'hr',
                'folio' => ApprovalRequest::nextFolioForCompany($company->id, $branchId),
                'title' => $validated['title'],
                'summary' => $validated['summary'] ?? null,
                'metadata' => null,
                'status' => ApprovalStatus::Pendiente,
                'requested_by' => $actor->id,
                'assigned_to' => $assignedTo,
            ]);
        });

        return redirect()
            ->route('approvals.index')
            ->with('success', trans('approvals.created'));
    }

    public function decide(DecideApprovalRequest $request, ApprovalRequest $approval): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $approval->company_id !== $company->id, 404);

        if (! $approval->status->isPending()) {
            return redirect()
                ->route('approvals.index')
                ->with('error', trans('approvals.already_processed'));
        }

        $validated = $request->validated();

        if ($validated['decision'] === 'approve') {
            $approval->approve($request->user(), $validated['decision_notes'] ?? null);

            return redirect()
                ->route('approvals.index')
                ->with('success', trans('approvals.approved'));
        }

        $approval->reject($request->user(), (string) $validated['decision_notes']);

        return redirect()
            ->route('approvals.index')
            ->with('success', trans('approvals.rejected'));
    }

    public function cancel(CancelApprovalRequest $request, ApprovalRequest $approval): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $approval->company_id !== $company->id, 404);

        if (! $approval->status->isPending()) {
            return redirect()
                ->route('approvals.index')
                ->with('error', trans('approvals.already_processed'));
        }

        $approval->cancel($request->user(), $request->validated('decision_notes'));

        return redirect()
            ->route('approvals.index')
            ->with('success', trans('approvals.cancelled'));
    }

    /**
     * Restringe la visibilidad según permisos y sucursales asignadas al usuario.
     *
     * @param  Builder<ApprovalRequest>  $query
     */
    private function applyVisibilityScope(Builder $query, User $actor, Company $company): void
    {
        if ($actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)) {
            return;
        }

        if (! $actor->can('approvals.approve')) {
            $query->where(static function (Builder $q) use ($actor): void {
                $q->where('requested_by', $actor->id)
                    ->orWhere('assigned_to', $actor->id)
                    ->orWhereHas('employee', static function (Builder $eq) use ($actor): void {
                        $eq->where('user_id', $actor->id);
                    });
            });

            return;
        }

        if ($actor->branches()->exists()) {
            $accessibleBranchIds = $actor->accessibleBranches()
                ->where('company_id', $company->id)
                ->pluck('id')
                ->all();

            $query->where(static function (Builder $q) use ($accessibleBranchIds, $actor): void {
                $q->whereNull('branch_id')
                    ->orWhereIn('branch_id', $accessibleBranchIds)
                    ->orWhere('requested_by', $actor->id)
                    ->orWhere('assigned_to', $actor->id);
            });
        }
    }
}
