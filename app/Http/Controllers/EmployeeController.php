<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeBeneficiariesRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\VacationBalance;
use App\Models\WorkSchedule;
use App\Support\PrivilegeGuard;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $type = $request->filled('type') ? trim((string) $request->input('type')) : '';
        $status = $request->filled('status') ? trim((string) $request->input('status')) : '';
        $escapedSearch = addcslashes($search, '%_\\');

        $employees = Employee::query()
            ->with(['company', 'branch', 'department', 'user'])
            ->when($companyId !== null, static function ($query) use ($companyId): void {
                $query->where('company_id', $companyId);
            })
            ->when(EmployeeType::tryFrom($type) !== null, static function ($query) use ($type): void {
                $query->where('type', $type);
            })
            ->when(EmployeeStatus::tryFrom($status) !== null, static function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($search !== '', static function ($query) use ($escapedSearch): void {
                $query->where(static function ($q) use ($escapedSearch): void {
                    $q->whereLike('code', "%{$escapedSearch}%")
                        ->orWhereLike('first_name', "%{$escapedSearch}%")
                        ->orWhereLike('paternal_surname', "%{$escapedSearch}%")
                        ->orWhereLike('maternal_surname', "%{$escapedSearch}%")
                        ->orWhereLike('rfc', "%{$escapedSearch}%")
                        ->orWhereLike('curp', "%{$escapedSearch}%")
                        ->orWhereLike('position', "%{$escapedSearch}%")
                        ->orWhereLike('email', "%{$escapedSearch}%");
                });
            })
            ->orderBy('company_id')
            ->orderBy('paternal_surname')
            ->orderBy('maternal_surname')
            ->orderBy('first_name')
            ->paginate(10)
            ->withQueryString();

        $companies = Company::query()
            ->orderBy('code')
            ->get(['id', 'code', 'trade_name']);

        $branches = Branch::query()
            ->orderBy('company_id')
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get(['id', 'company_id', 'code', 'name']);

        $departments = Department::query()
            ->where('is_active', true)
            ->orderBy('company_id')
            ->orderBy('name')
            ->get(['id', 'company_id', 'branch_id', 'code', 'name']);

        $types = EmployeeType::cases();
        $statuses = EmployeeStatus::cases();

        return view('employees.index', compact(
            'employees',
            'companies',
            'branches',
            'departments',
            'types',
            'statuses',
            'search',
            'companyId',
            'type',
            'status',
        ));
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $actorId = $request->user()->id;

        $employee = Employee::create([
            ...$validated,
            'seniority_date' => $validated['hire_date'] ?? null,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        return redirect()
            ->route('employees.edit', $employee)
            ->with('success', trans('employees.created'));
    }

    public function edit(Employee $employee): View
    {
        $employee->load(['company', 'branch', 'department', 'workSchedule', 'manager', 'user', 'beneficiaries', 'createdBy', 'updatedBy']);

        if ($employee->company instanceof Company) {
            WorkSchedule::ensureDefaultsForCompany($employee->company);
        }

        $companies = Company::query()
            ->orderBy('code')
            ->get(['id', 'code', 'trade_name']);

        $branches = Branch::query()
            ->orderBy('company_id')
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get(['id', 'company_id', 'code', 'name']);

        $departments = Department::query()
            ->orderBy('company_id')
            ->orderBy('name')
            ->get(['id', 'company_id', 'branch_id', 'code', 'name']);

        $workSchedules = WorkSchedule::query()
            ->where('is_active', true)
            ->orderBy('company_id')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'company_id', 'code', 'name', 'rest_days']);

        $managers = Employee::query()
            ->where('id', '!=', $employee->id)
            ->where('type', EmployeeType::Empleado)
            ->orderBy('paternal_surname')
            ->orderBy('first_name')
            ->get(['id', 'company_id', 'code', 'first_name', 'paternal_surname', 'maternal_surname', 'position']);

        $linkableUsers = User::query()
            ->withoutRole(PrivilegeGuard::SUPERADMIN_ROLE)
            ->where(static function ($query) use ($employee): void {
                $query->whereDoesntHave('employee');

                if ($employee->user_id !== null) {
                    $query->orWhere('id', $employee->user_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email']);

        $types = EmployeeType::cases();
        $statuses = EmployeeStatus::cases();
        $genders = Employee::genders();
        $maritalStatuses = Employee::maritalStatuses();
        $contractTypes = Employee::contractTypes();
        $workdayTypes = Employee::workdayTypes();
        $periodTypes = Employee::periodTypes();
        $paymentMethods = Company::paymentMethods();
        $beneficiaryRelationships = Employee::beneficiaryRelationships();

        return view('employees.edit', compact(
            'employee',
            'companies',
            'branches',
            'departments',
            'workSchedules',
            'managers',
            'linkableUsers',
            'types',
            'statuses',
            'genders',
            'maritalStatuses',
            'contractTypes',
            'workdayTypes',
            'periodTypes',
            'paymentMethods',
            'beneficiaryRelationships',
        ));
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $actorId = $request->user()->id;

        $employee->update([
            ...$request->validated(),
            'updated_by' => $actorId,
        ]);

        if (
            ($employee->type === EmployeeType::Empleado && $employee->status === EmployeeStatus::Activo)
            || $employee->vacationBalances()->exists()
        ) {
            VacationBalance::syncPeriodsForEmployee($employee->fresh(), $actorId);
        }

        return redirect()
            ->route('employees.edit', $employee)
            ->with('success', trans('employees.updated'));
    }

    public function updateBeneficiaries(UpdateEmployeeBeneficiariesRequest $request, Employee $employee): RedirectResponse
    {
        /** @var list<array{name: string, relationship: string, birth_date: ?string, percentage: float|int|string}> $rows */
        $rows = $request->validated('beneficiaries', []);

        DB::transaction(static function () use ($request, $employee, $rows): void {
            $employee->beneficiaries()->delete();

            foreach (array_values($rows) as $index => $row) {
                $employee->beneficiaries()->create([
                    'sequence' => $index + 1,
                    'name' => $row['name'],
                    'relationship' => $row['relationship'],
                    'birth_date' => $row['birth_date'] ?? null,
                    'percentage' => $row['percentage'],
                ]);
            }

            $employee->update([
                'updated_by' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('employees.edit', $employee)
            ->with('success', trans('employees.beneficiaries_updated'));
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        try {
            $employee->delete();
        } catch (QueryException) {
            return redirect()
                ->route('employees.index')
                ->with('error', trans('employees.cannot_delete_linked'));
        }

        return redirect()
            ->route('employees.index')
            ->with('success', trans('employees.deleted'));
    }
}
