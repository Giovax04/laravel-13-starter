<?php

namespace App\Models;

use App\Enums\AnnouncementLevel;
use App\Support\BranchContext;
use Carbon\CarbonImmutable;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'branch_id',
    'title',
    'body',
    'level',
    'is_pinned',
    'is_active',
    'published_at',
    'expires_at',
    'created_by',
    'updated_by',
])]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => AnnouncementLevel::class,
            'is_pinned' => 'boolean',
            'is_active' => 'boolean',
            'published_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Estado operativo del comunicado considerando fecha de publicación, vencimiento y estatus activo.
     */
    public function validityState(): string
    {
        if (! $this->is_active) {
            return 'inactivo';
        }

        $today = CarbonImmutable::today();

        if ($this->published_at->greaterThan($today)) {
            return 'programado';
        }

        if ($this->expires_at !== null && $this->expires_at->lessThan($today)) {
            return 'vencido';
        }

        return 'vigente';
    }

    public function validityLabel(): string
    {
        return match ($this->validityState()) {
            'programado' => 'Programado',
            'vencido' => 'Vencido',
            'inactivo' => 'Inactivo',
            default => 'Vigente',
        };
    }

    public function validityBadgeColor(): string
    {
        return match ($this->validityState()) {
            'programado' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300',
            'vencido' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
            'inactivo' => 'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300',
            default => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
        };
    }

    /**
     * Consulta los comunicados activos y vigentes visibles en este momento para la empresa y sucursal en contexto.
     *
     * @return Builder<self>
     */
    public static function visibleQueryForContext(Company $company): Builder
    {
        $todayStr = CarbonImmutable::today()->format('Y-m-d');
        $activeBranch = BranchContext::current();
        $contextBranchId = ($activeBranch instanceof Branch && (int) $activeBranch->company_id === $company->id)
            ? $activeBranch->id
            : null;

        return static::query()
            ->with(['branch', 'createdBy'])
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->whereDate('published_at', '<=', $todayStr)
            ->where(static function (Builder $query) use ($todayStr): void {
                $query->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', $todayStr);
            })
            ->where(static function (Builder $query) use ($contextBranchId): void {
                $query->whereNull('branch_id');

                if ($contextBranchId !== null) {
                    $query->orWhere('branch_id', $contextBranchId);
                }
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }
}
