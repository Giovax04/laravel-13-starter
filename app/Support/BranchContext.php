<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class BranchContext
{
    private bool $resolved = false;

    private ?Branch $activeBranch = null;

    /** @var Collection<int, Branch> */
    private Collection $accessibleBranches;

    public function __construct()
    {
        $this->accessibleBranches = new Collection;
    }

    public function resolveFor(User $user): void
    {
        $accessible = $user->accessibleBranches();
        $sameSessionOwner = (int) session('active_branch_user_id') === $user->id;
        $sessionBranchId = $sameSessionOwner ? session('active_branch_id') : null;

        $active = $sessionBranchId !== null
            ? $accessible->firstWhere('id', (int) $sessionBranchId)
            : null;

        if (! $active instanceof Branch && $accessible->isNotEmpty()) {
            $active = $accessible->first();
        }

        if ($active instanceof Branch) {
            if (
                ! $sameSessionOwner
                || (int) session('active_branch_id') !== $active->id
                || (int) session('active_company_id') !== $active->company_id
            ) {
                session([
                    'active_branch_user_id' => $user->id,
                    'active_branch_id' => $active->id,
                    'active_company_id' => $active->company_id,
                ]);
            }
        } elseif (session()->has('active_branch_id')) {
            session()->forget(['active_branch_user_id', 'active_branch_id']);
        }

        $this->accessibleBranches = $accessible;
        $this->activeBranch = $active;
        $this->resolved = true;
    }

    public function reset(): void
    {
        $this->resolved = false;
        $this->activeBranch = null;
        $this->accessibleBranches = new Collection;
    }

    public function getActiveBranch(): ?Branch
    {
        $this->ensureResolved();

        return $this->activeBranch;
    }

    /**
     * @return Collection<int, Branch>
     */
    public function getAccessibleBranches(): Collection
    {
        $this->ensureResolved();

        return $this->accessibleBranches;
    }

    private function ensureResolved(): void
    {
        if ($this->resolved) {
            return;
        }

        $user = Auth::user();

        if ($user instanceof User) {
            $this->resolveFor($user);
        }
    }

    public static function current(): ?Branch
    {
        return app(self::class)->getActiveBranch();
    }

    public static function currentId(): ?int
    {
        return static::current()?->id;
    }

    /**
     * @return Collection<int, Branch>
     */
    public static function accessible(): Collection
    {
        return app(self::class)->getAccessibleBranches();
    }
}
