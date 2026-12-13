<?php

namespace App\Http\Controllers;

use App\Enums\SystemModule;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyModulesRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Models\Company;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $escapedSearch = addcslashes($search, '%_\\');

        $companies = Company::query()
            ->when($search !== '', function ($query) use ($escapedSearch): void {
                $query->where(function ($q) use ($escapedSearch): void {
                    $q->whereLike('code', "%{$escapedSearch}%")
                        ->orWhereLike('trade_name', "%{$escapedSearch}%")
                        ->orWhereLike('legal_name', "%{$escapedSearch}%")
                        ->orWhereLike('tax_id', "%{$escapedSearch}%");
                });
            })
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        $activeCompanyId = Company::current()?->id;
        $currencies = Company::currencies();
        $timezones = Company::timezones();
        $paymentMethods = Company::paymentMethods();

        return view('companies.index', compact(
            'companies',
            'search',
            'activeCompanyId',
            'currencies',
            'timezones',
            'paymentMethods',
        ));
    }

    public function store(StoreCompanyRequest $request): RedirectResponse
    {
        $actorId = $request->user()->id;

        Company::create([
            ...$request->validated(),
            'enabled_modules' => SystemModule::defaultEnabledMap(),
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        return redirect()
            ->route('companies.index')
            ->with('success', trans('companies.created'));
    }

    public function edit(Company $company): View
    {
        $company->load(['createdBy', 'updatedBy']);

        $modules = SystemModule::cases();
        $enabledModules = $company->normalizedModules();
        $currencies = Company::currencies();
        $timezones = Company::timezones();
        $paymentMethods = Company::paymentMethods();

        if (! array_key_exists($company->timezone, $timezones)) {
            $timezones[$company->timezone] = $company->timezone;
        }

        if ($company->default_payment_method !== null && ! array_key_exists($company->default_payment_method, $paymentMethods)) {
            $paymentMethods[$company->default_payment_method] = $company->default_payment_method;
        }

        return view('companies.edit', compact(
            'company',
            'modules',
            'enabledModules',
            'currencies',
            'timezones',
            'paymentMethods',
        ));
    }

    public function update(UpdateCompanyRequest $request, Company $company): RedirectResponse
    {
        $company->update([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('companies.edit', $company)
            ->with('success', trans('companies.updated'));
    }

    public function updateModules(UpdateCompanyModulesRequest $request, Company $company): RedirectResponse
    {
        /** @var list<string> $selected */
        $selected = $request->validated('modules', []);

        $normalized = [];
        foreach (SystemModule::cases() as $module) {
            $normalized[$module->value] = in_array($module->value, $selected, true);
        }

        $company->update([
            'enabled_modules' => $normalized,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('companies.edit', $company)
            ->with('success', trans('companies.modules_updated'));
    }

    public function destroy(Company $company): RedirectResponse
    {
        try {
            $deletedId = $company->id;
            $company->delete();

            if ((int) session('active_company_id') === $deletedId) {
                session()->forget('active_company_id');
            }
        } catch (QueryException) {
            return redirect()
                ->route('companies.index')
                ->with('error', trans('companies.cannot_delete_linked'));
        }

        return redirect()
            ->route('companies.index')
            ->with('success', trans('companies.deleted'));
    }
}
