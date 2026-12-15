<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkScheduleRequest;
use App\Http\Requests\UpdateWorkScheduleRequest;
use App\Models\Company;
use App\Models\WorkSchedule;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        WorkSchedule::ensureDefaultsForCompany($company);

        $search = trim((string) $request->input('search'));
        $escapedSearch = addcslashes($search, '%_\\');

        $schedules = WorkSchedule::query()
            ->withCount('employees')
            ->where('company_id', $company->id)
            ->when($search !== '', static function ($query) use ($escapedSearch): void {
                $query->where(static function ($q) use ($escapedSearch): void {
                    $q->whereLike('code', "%{$escapedSearch}%")
                        ->orWhereLike('name', "%{$escapedSearch}%");
                });
            })
            ->orderByDesc('is_default')
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        $weekdays = WorkSchedule::weekdays();

        return view('schedules.index', compact(
            'company',
            'schedules',
            'weekdays',
            'search',
        ));
    }

    public function store(StoreWorkScheduleRequest $request): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $actorId = $request->user()->id;
        $validated = $request->validated();
        $isDefault = (bool) $validated['is_default'] && (bool) $validated['is_active'];

        DB::transaction(static function () use ($company, $actorId, $validated, $isDefault): void {
            if ($isDefault) {
                WorkSchedule::query()
                    ->where('company_id', $company->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            WorkSchedule::create([
                ...$validated,
                'company_id' => $company->id,
                'is_default' => $isDefault,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        });

        return redirect()
            ->route('schedules.index')
            ->with('success', trans('schedules.created'));
    }

    public function update(UpdateWorkScheduleRequest $request, WorkSchedule $schedule): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $schedule->company_id !== $company->id, 404);

        $actorId = $request->user()->id;
        $validated = $request->validated();
        $isDefault = (bool) $validated['is_default'] && (bool) $validated['is_active'];

        DB::transaction(static function () use ($company, $schedule, $actorId, $validated, $isDefault): void {
            if ($isDefault) {
                WorkSchedule::query()
                    ->where('company_id', $company->id)
                    ->where('id', '!=', $schedule->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $schedule->update([
                ...$validated,
                'is_default' => $isDefault,
                'updated_by' => $actorId,
            ]);
        });

        return redirect()
            ->route('schedules.index')
            ->with('success', trans('schedules.updated'));
    }

    public function destroy(WorkSchedule $schedule): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $schedule->company_id !== $company->id, 404);

        try {
            $schedule->delete();
        } catch (QueryException) {
            return redirect()
                ->route('schedules.index')
                ->with('error', trans('schedules.cannot_delete_linked'));
        }

        return redirect()
            ->route('schedules.index')
            ->with('success', trans('schedules.deleted'));
    }
}
