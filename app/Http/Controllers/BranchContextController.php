<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchContextController extends Controller
{
    public function switch(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer'],
        ]);

        $branch = Branch::query()
            ->with('company')
            ->findOrFail((int) $validated['branch_id']);

        abort_unless($request->user()->canAccessBranch($branch), 403);

        session([
            'active_branch_user_id' => $request->user()->id,
            'active_branch_id' => $branch->id,
            'active_company_id' => $branch->company_id,
        ]);

        $branchContext->reset();

        return redirect()
            ->back(fallback: route('dashboard'))
            ->with('success', trans('branches.context_switched', ['name' => $branch->name]));
    }
}
