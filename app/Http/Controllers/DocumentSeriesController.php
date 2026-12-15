<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Http\Requests\StoreDocumentSeriesRequest;
use App\Http\Requests\UpdateDocumentSeriesRequest;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DocumentSeries;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentSeriesController extends Controller
{
    public function index(Request $request): View
    {
        $companies = Company::query()
            ->orderBy('code')
            ->get();

        foreach ($companies as $comp) {
            DocumentSeries::ensureDefaultsForCompany($comp);
        }

        $search = trim((string) $request->input('search'));
        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $escapedSearch = addcslashes($search, '%_\\');

        $seriesList = DocumentSeries::query()
            ->with(['company', 'branch'])
            ->when($companyId !== null, static function ($query) use ($companyId): void {
                $query->where('company_id', $companyId);
            })
            ->when($search !== '', static function ($query) use ($escapedSearch): void {
                $query->where(static function ($q) use ($escapedSearch): void {
                    $q->whereLike('prefix', "%{$escapedSearch}%")
                        ->orWhereLike('document_type', "%{$escapedSearch}%")
                        ->orWhereHas('branch', static function ($bq) use ($escapedSearch): void {
                            $bq->whereLike('name', "%{$escapedSearch}%")
                                ->orWhereLike('code', "%{$escapedSearch}%");
                        });
                });
            })
            ->orderBy('company_id')
            ->orderBy('document_type')
            ->orderByRaw('CASE WHEN branch_id IS NULL THEN 0 ELSE 1 END')
            ->paginate(10)
            ->withQueryString();

        $branches = Branch::query()
            ->orderBy('company_id')
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get(['id', 'company_id', 'code', 'name']);

        $documentTypes = DocumentType::cases();
        $separators = DocumentSeries::separators();
        $yearFormats = DocumentSeries::yearFormats();
        $activeCompanyId = Company::current()?->id;

        return view('series.index', compact(
            'seriesList',
            'companies',
            'branches',
            'documentTypes',
            'separators',
            'yearFormats',
            'activeCompanyId',
            'search',
            'companyId',
        ));
    }

    public function store(StoreDocumentSeriesRequest $request): RedirectResponse
    {
        $actorId = $request->user()->id;

        DocumentSeries::create([
            ...$request->validated(),
            'separator' => (string) ($request->validated()['separator'] ?? ''),
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        return redirect()
            ->route('series.index')
            ->with('success', trans('series.created'));
    }

    public function update(UpdateDocumentSeriesRequest $request, DocumentSeries $series): RedirectResponse
    {
        $series->update([
            ...$request->validated(),
            'separator' => (string) ($request->validated()['separator'] ?? ''),
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('series.index')
            ->with('success', trans('series.updated'));
    }

    public function destroy(DocumentSeries $series): RedirectResponse
    {
        try {
            $series->delete();
        } catch (QueryException) {
            return redirect()
                ->route('series.index')
                ->with('error', trans('series.cannot_delete_linked'));
        }

        return redirect()
            ->route('series.index')
            ->with('success', trans('series.deleted'));
    }
}
