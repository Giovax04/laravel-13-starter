<?php

namespace App\Http\Controllers;

use App\Enums\AnnouncementLevel;
use App\Http\Requests\StoreAnnouncementRequest;
use App\Http\Requests\UpdateAnnouncementRequest;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\Company;
use App\Support\PrivilegeGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $actor = $request->user();
        $search = trim((string) $request->input('search'));
        $levelInput = trim((string) $request->input('level'));
        $levelFilter = AnnouncementLevel::tryFrom($levelInput)?->value ?? '';
        $escapedSearch = addcslashes($search, '%_\\');

        $canManage = $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)
            || $actor->can('announcements.create')
            || $actor->can('announcements.edit')
            || $actor->can('announcements.delete');

        $baseQuery = $canManage
            ? Announcement::query()
                ->with(['branch', 'createdBy'])
                ->where('company_id', $company->id)
                ->orderByDesc('is_pinned')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
            : Announcement::visibleQueryForContext($company);

        $announcements = $baseQuery
            ->when($levelFilter !== '', static function (Builder $query) use ($levelFilter): void {
                $query->where('level', $levelFilter);
            })
            ->when($search !== '', static function (Builder $query) use ($escapedSearch): void {
                $query->where(static function (Builder $q) use ($escapedSearch): void {
                    $q->whereLike('title', "%{$escapedSearch}%")
                        ->orWhereLike('body', "%{$escapedSearch}%");
                });
            })
            ->paginate(10)
            ->withQueryString();

        $branches = Branch::query()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return view('announcements.index', compact(
            'company',
            'announcements',
            'branches',
            'canManage',
            'search',
            'levelFilter',
        ));
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company, 404);

        $actorId = $request->user()->id;

        Announcement::create([
            ...$request->validated(),
            'company_id' => $company->id,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        return redirect()
            ->route('announcements.index')
            ->with('success', trans('announcements.created'));
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $announcement->company_id !== $company->id, 404);

        $announcement->update([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('announcements.index')
            ->with('success', trans('announcements.updated'));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $company = Company::current();
        abort_if(! $company instanceof Company || (int) $announcement->company_id !== $company->id, 404);

        try {
            $announcement->delete();
        } catch (QueryException) {
            return redirect()
                ->route('announcements.index')
                ->with('error', trans('announcements.cannot_delete_linked'));
        }

        return redirect()
            ->route('announcements.index')
            ->with('success', trans('announcements.deleted'));
    }
}
