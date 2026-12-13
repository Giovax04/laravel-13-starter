<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBranchRequest;
use App\Http\Requests\UpdateBranchRequest;
use App\Models\Branch;
use App\Models\Company;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $escapedSearch = addcslashes($search, '%_\\');

        $branches = Branch::query()
            ->with('company')
            ->withCount('users')
            ->when($companyId !== null, static function ($query) use ($companyId): void {
                $query->where('company_id', $companyId);
            })
            ->when($search !== '', static function ($query) use ($escapedSearch): void {
                $query->where(static function ($q) use ($escapedSearch): void {
                    $q->whereLike('code', "%{$escapedSearch}%")
                        ->orWhereLike('name', "%{$escapedSearch}%")
                        ->orWhereLike('city', "%{$escapedSearch}%")
                        ->orWhereLike('state', "%{$escapedSearch}%");
                });
            })
            ->orderBy('company_id')
            ->orderByDesc('is_main')
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        $companies = Company::query()
            ->orderBy('code')
            ->get(['id', 'code', 'trade_name', 'is_active']);

        return view('branches.index', compact(
            'branches',
            'companies',
            'search',
            'companyId',
        ));
    }

    public function store(StoreBranchRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $actorId = $request->user()->id;

        DB::transaction(static function () use ($validated, $actorId): void {
            if ($validated['is_main']) {
                Branch::query()
                    ->where('company_id', $validated['company_id'])
                    ->where('is_main', true)
                    ->update(['is_main' => false]);
            }

            Branch::create([
                ...$validated,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        });

        return redirect()
            ->route('branches.index')
            ->with('success', trans('branches.created'));
    }

    public function update(UpdateBranchRequest $request, Branch $branch): RedirectResponse
    {
        $validated = $request->validated();
        $actorId = $request->user()->id;

        DB::transaction(static function () use ($branch, $validated, $actorId): void {
            if ($validated['is_main']) {
                Branch::query()
                    ->where('company_id', $validated['company_id'])
                    ->where('id', '!=', $branch->id)
                    ->where('is_main', true)
                    ->update(['is_main' => false]);
            }

            $branch->update([
                ...$validated,
                'updated_by' => $actorId,
            ]);
        });

        return redirect()
            ->route('branches.index')
            ->with('success', trans('branches.updated'));
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        try {
            $deletedId = $branch->id;
            $branch->delete();

            if ((int) session('active_branch_id') === $deletedId) {
                session()->forget('active_branch_id');
            }
        } catch (QueryException) {
            return redirect()
                ->route('branches.index')
                ->with('error', trans('branches.cannot_delete_linked'));
        }

        return redirect()
            ->route('branches.index')
            ->with('success', trans('branches.deleted'));
    }
}
