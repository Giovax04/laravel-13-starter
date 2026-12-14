<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHolidayRequest;
use App\Http\Requests\UpdateHolidayRequest;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Holiday;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(Request $request): View
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $search = trim((string) $request->input('search'));
        $yearFilter = $request->filled('year') ? (int) $request->input('year') : null;
        $escapedSearch = addcslashes($search, '%_\\');

        $holidays = Holiday::query()
            ->with('branch')
            ->where('company_id', $company->id)
            ->when($yearFilter !== null && $yearFilter >= 2000 && $yearFilter <= 2100, static function ($query) use ($yearFilter): void {
                $query->whereBetween('holiday_date', [
                    sprintf('%04d-01-01', $yearFilter),
                    sprintf('%04d-12-31', $yearFilter),
                ]);
            })
            ->when($search !== '', static function ($query) use ($escapedSearch): void {
                $query->where(static function ($q) use ($escapedSearch): void {
                    $q->whereLike('name', "%{$escapedSearch}%")
                        ->orWhereLike('notes', "%{$escapedSearch}%");
                });
            })
            ->orderBy('holiday_date')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $branches = Branch::query()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $currentYear = (int) today()->year;
        $yearOptions = [$currentYear - 1, $currentYear, $currentYear + 1];

        return view('holidays.index', compact(
            'company',
            'holidays',
            'branches',
            'search',
            'yearFilter',
            'currentYear',
            'yearOptions',
        ));
    }

    public function store(StoreHolidayRequest $request): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $actorId = $request->user()->id;

        Holiday::create([
            ...$request->validated(),
            'company_id' => $company->id,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        return redirect()
            ->route('holidays.index')
            ->with('success', trans('holidays.created'));
    }

    public function seedOfficial(Request $request): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
        ]);

        $year = (int) $validated['year'];
        $actorId = $request->user()->id;

        DB::transaction(static function () use ($company, $year, $actorId): void {
            foreach (Holiday::officialMexicanHolidaysForYear($year) as $item) {
                $exists = Holiday::query()
                    ->where('company_id', $company->id)
                    ->whereNull('branch_id')
                    ->whereDate('holiday_date', $item['date'])
                    ->exists();

                if (! $exists) {
                    Holiday::create([
                        'company_id' => $company->id,
                        'branch_id' => null,
                        'holiday_date' => $item['date'],
                        'name' => $item['name'],
                        'is_mandatory' => true,
                        'notes' => 'Descanso oficial Art. 74 LFT',
                        'created_by' => $actorId,
                        'updated_by' => $actorId,
                    ]);
                }
            }
        });

        return redirect()
            ->route('holidays.index', ['year' => $year])
            ->with('success', trans('holidays.official_seeded', ['year' => $year]));
    }

    public function update(UpdateHolidayRequest $request, Holiday $holiday): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $holiday->company_id !== $company->id, 404);

        $holiday->update([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('holidays.index')
            ->with('success', trans('holidays.updated'));
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $holiday->company_id !== $company->id, 404);

        try {
            $holiday->delete();
        } catch (QueryException) {
            return redirect()
                ->route('holidays.index')
                ->with('error', trans('holidays.cannot_delete_linked'));
        }

        return redirect()
            ->route('holidays.index')
            ->with('success', trans('holidays.deleted'));
    }
}
