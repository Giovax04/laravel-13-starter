<?php

namespace App\Models;

use App\Contracts\Approvable;
use App\Enums\ApprovalStatus;
use App\Support\PrivilegeGuard;
use Database\Factories\ApprovalRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'company_id',
    'branch_id',
    'employee_id',
    'approvable_type',
    'approvable_id',
    'module_key',
    'folio',
    'title',
    'summary',
    'metadata',
    'status',
    'requested_by',
    'assigned_to',
    'decided_by',
    'decided_at',
    'decision_notes',
])]
class ApprovalRequest extends Model
{
    /** @use HasFactory<ApprovalRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApprovalStatus::class,
            'metadata' => 'array',
            'decided_at' => 'datetime',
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
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * Etiqueta legible del tipo de solicitud para mostrar en la bandeja.
     */
    public function typeLabel(): string
    {
        if ($this->approvable_type === null || $this->approvable_type === '') {
            return 'Autorización interna';
        }

        return match ($this->approvable_type) {
            'App\\Models\\LeaveRequest' => 'Vacaciones / Permiso',
            default => class_basename($this->approvable_type),
        };
    }

    /**
     * Genera el siguiente folio consecutivo por empresa (ej. APR-00001).
     * Diseñado para invocarse dentro de DB::transaction().
     */
    public static function nextFolioForCompany(int $companyId): string
    {
        $lastFolio = static::query()
            ->where('company_id', $companyId)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('folio');

        $nextNumber = 1;

        if (is_string($lastFolio) && preg_match('/^APR-(\d+)$/', $lastFolio, $matches) === 1) {
            $nextNumber = ((int) $matches[1]) + 1;
        } elseif ($lastFolio !== null) {
            $nextNumber = static::query()->where('company_id', $companyId)->count() + 1;
        }

        return sprintf('APR-%05d', $nextNumber);
    }

    /**
     * Crea una solicitud de aprobación vinculada polimórficamente a un modelo de negocio.
     *
     * @param  array{
     *     company_id: int,
     *     branch_id?: int|null,
     *     employee_id?: int|null,
     *     module_key?: string,
     *     title: string,
     *     summary?: string|null,
     *     metadata?: array<string, mixed>|null,
     *     requested_by: int,
     *     assigned_to?: int|null
     * }  $attributes
     */
    public static function openForModel(Model $approvable, array $attributes): self
    {
        return DB::transaction(static function () use ($approvable, $attributes): self {
            $companyId = (int) $attributes['company_id'];

            return static::create([
                'company_id' => $companyId,
                'branch_id' => $attributes['branch_id'] ?? null,
                'employee_id' => $attributes['employee_id'] ?? null,
                'approvable_type' => $approvable->getMorphClass(),
                'approvable_id' => $approvable->getKey(),
                'module_key' => $attributes['module_key'] ?? 'hr',
                'folio' => static::nextFolioForCompany($companyId),
                'title' => $attributes['title'],
                'summary' => $attributes['summary'] ?? null,
                'metadata' => $attributes['metadata'] ?? null,
                'status' => ApprovalStatus::Pendiente,
                'requested_by' => (int) $attributes['requested_by'],
                'assigned_to' => $attributes['assigned_to'] ?? null,
            ]);
        });
    }

    /**
     * Determina si el usuario puede aprobar o rechazar esta solicitud.
     */
    public function canBeDecidedBy(User $actor): bool
    {
        if (! $this->status->isPending()) {
            return false;
        }

        if ($actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)) {
            return true;
        }

        if (! $actor->can('approvals.approve')) {
            return false;
        }

        // Prevención de auto-aprobación (ni quien la creó ni el propio empleado sujeto).
        if ((int) $this->requested_by === $actor->id) {
            return false;
        }

        $this->loadMissing('employee');

        if ($this->employee !== null && $this->employee->user_id !== null && (int) $this->employee->user_id === $actor->id) {
            return false;
        }

        return $this->actorHasScopeAccess($actor);
    }

    /**
     * Determina si el usuario puede cancelar esta solicitud pendiente.
     */
    public function canBeCancelledBy(User $actor): bool
    {
        if (! $this->status->isPending()) {
            return false;
        }

        if ($actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)) {
            return true;
        }

        if ((int) $this->requested_by === $actor->id) {
            return true;
        }

        if (! $actor->can('approvals.cancel')) {
            return false;
        }

        return $this->actorHasScopeAccess($actor);
    }

    /**
     * Verifica alcance organizacional cuando el usuario tiene sucursales asignadas.
     */
    public function actorHasScopeAccess(User $actor): bool
    {
        if ($actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)) {
            return true;
        }

        if (! $actor->branches()->exists()) {
            return true;
        }

        $accessible = $actor->accessibleBranches();

        if ($this->branch_id !== null) {
            return $accessible->contains('id', (int) $this->branch_id);
        }

        return $accessible->contains('company_id', (int) $this->company_id);
    }

    public function approve(User $actor, ?string $notes = null): void
    {
        DB::transaction(function () use ($actor, $notes): void {
            $this->update([
                'status' => ApprovalStatus::Aprobada,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            ]);

            $approvable = $this->approvable;

            if ($approvable instanceof Approvable) {
                $approvable->onApprovalApproved($this);
            }
        });
    }

    public function reject(User $actor, string $notes): void
    {
        DB::transaction(function () use ($actor, $notes): void {
            $this->update([
                'status' => ApprovalStatus::Rechazada,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_notes' => trim($notes),
            ]);

            $approvable = $this->approvable;

            if ($approvable instanceof Approvable) {
                $approvable->onApprovalRejected($this);
            }
        });
    }

    public function cancel(User $actor, ?string $notes = null): void
    {
        DB::transaction(function () use ($actor, $notes): void {
            $this->update([
                'status' => ApprovalStatus::Cancelada,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            ]);

            $approvable = $this->approvable;

            if ($approvable instanceof Approvable) {
                $approvable->onApprovalCancelled($this);
            }
        });
    }
}
