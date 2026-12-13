<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $escapedSearch = addcslashes($search, '%_\\');

        $departments = Department::query()
            ->with(['company', 'branch'])
            ->when($companyId !== null, static function ($query) use ($companyId): void {
                $query->where('company_id', $companyId);
            })
            ->when($search !== '', static function ($query) use ($escapedSearch): void {
                $query->where(static function ($q) use ($escapedSearch): void {
                    $q->whereLike('code', "%{$escapedSearch}%")
                        ->orWhereLike('name', "%{$escapedSearch}%")
                        ->orWhereLike('description', "%{$escapedSearch}%");
                });
            })
            ->orderBy('company_id')
            ->orderBy('code')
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

        return view('departments.index', compact(
            'departments',
            'companies',
            'branches',
            'search',
            'companyId',
        ));
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $actorId = $request->user()->id;

        Department::create([
            ...$request->validated(),
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        return redirect()
            ->route('departments.index')
            ->with('success', trans('departments.created'));
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('departments.index')
            ->with('success', trans('departments.updated'));
    }

    public function destroy(Department $department): RedirectResponse
    {
        try {
            $department->delete();
        } catch (QueryException) {
            return redirect()
                ->route('departments.index')
                ->with('error', trans('departments.cannot_delete_linked'));
        }

        return redirect()
            ->route('departments.index')
            ->with('success', trans('departments.deleted'));
    }
}
