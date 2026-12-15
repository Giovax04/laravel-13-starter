<?php

namespace App\Models;

use App\Contracts\Approvable;
use App\Enums\ApprovalStatus;
use App\Enums\LeaveType;
use App\Enums\VacationMovementType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\LeaveRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable([
    'company_id',
    'branch_id',
    'employee_id',
    'vacation_balance_id',
    'type',
    'start_date',
    'end_date',
    'days_count',
    'reason',
    'status',
    'requested_by',
    'decided_by',
    'decided_at',
])]
class LeaveRequest extends Model implements Approvable
{
    /** @use HasFactory<LeaveRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LeaveType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'days_count' => 'decimal:2',
            'status' => ApprovalStatus::class,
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
     * @return BelongsTo<VacationBalance, $this>
     */
    public function vacationBalance(): BelongsTo
    {
        return $this->belongsTo(VacationBalance::class);
    }

    /**
     * @return MorphOne<ApprovalRequest, $this>
     */
    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable');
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
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * Calcula los días hábiles computables entre dos fechas excluyendo los días de descanso del colaborador
     * y los días festivos aplicables a su empresa o sucursal.
     *
     * @param  list<int>  $restDays  Días de descanso (0 = Domingo ... 6 = Sábado)
     */
    public static function calculateBusinessDays(
        int $companyId,
        ?int $branchId,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        array $restDays = [0],
    ): int {
        $start = CarbonImmutable::instance($startDate)->startOfDay();
        $end = CarbonImmutable::instance($endDate)->startOfDay();

        if ($end->lessThan($start)) {
            return 0;
        }

        $normalizedRest = $restDays !== [] ? array_map('intval', $restDays) : [0];

        $holidayDates = Holiday::query()
            ->where('company_id', $companyId)
            ->whereBetween('holiday_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->where(static function ($query) use ($branchId): void {
                $query->whereNull('branch_id');

                if ($branchId !== null) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->get(['holiday_date'])
            ->map(static fn (Holiday $holiday): string => $holiday->holiday_date->format('Y-m-d'))
            ->unique()
            ->flip();

        $days = 0;
        $cursor = $start;

        while ($cursor->lessThanOrEqualTo($end)) {
            $isRestDay = in_array($cursor->dayOfWeek, $normalizedRest, true);
            $isHoliday = $holidayDates->has($cursor->format('Y-m-d'));

            if (! $isRestDay && ! $isHoliday) {
                $days++;
            }

            $cursor = $cursor->addDay();
        }

        return $days;
    }

    /**
     * Genera el desglose día por día de un rango (hasta 45 días naturales) indicando si cada fecha es hábil, descanso o festivo.
     *
     * @param  list<int>  $restDays
     * @return list<array{date: string, label: string, state: string, note: string}>
     */
    public static function buildBreakdownItems(
        int $companyId,
        ?int $branchId,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        array $restDays = [0],
    ): array {
        $start = CarbonImmutable::instance($startDate)->startOfDay();
        $end = CarbonImmutable::instance($endDate)->startOfDay();

        if ($end->lessThan($start) || $start->diffInDays($end) > 45) {
            return [];
        }

        $normalizedRest = $restDays !== [] ? array_map('intval', $restDays) : [0];
        $shortNames = [
            0 => 'Dom',
            1 => 'Lun',
            2 => 'Mar',
            3 => 'Mié',
            4 => 'Jue',
            5 => 'Vie',
            6 => 'Sáb',
        ];

        $holidaysByDate = Holiday::query()
            ->where('company_id', $companyId)
            ->whereBetween('holiday_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->where(static function ($query) use ($branchId): void {
                $query->whereNull('branch_id');

                if ($branchId !== null) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->get(['holiday_date', 'name'])
            ->keyBy(static fn (Holiday $holiday): string => $holiday->holiday_date->format('Y-m-d'));

        $items = [];
        $cursor = $start;

        while ($cursor->lessThanOrEqualTo($end)) {
            $iso = $cursor->format('Y-m-d');
            $label = $shortNames[$cursor->dayOfWeek].' '.$cursor->format('d/m');
            /** @var Holiday|null $matchedHoliday */
            $matchedHoliday = $holidaysByDate->get($iso);

            if ($matchedHoliday instanceof Holiday) {
                $items[] = [
                    'date' => $iso,
                    'label' => $label,
                    'state' => 'holiday',
                    'note' => $matchedHoliday->name,
                ];
            } elseif (in_array($cursor->dayOfWeek, $normalizedRest, true)) {
                $items[] = [
                    'date' => $iso,
                    'label' => $label,
                    'state' => 'rest',
                    'note' => 'Descanso',
                ];
            } else {
                $items[] = [
                    'date' => $iso,
                    'label' => $label,
                    'state' => 'work',
                    'note' => 'Hábil',
                ];
            }

            $cursor = $cursor->addDay();
        }

        return $items;
    }

    /**
     * Verifica si el empleado ya tiene una solicitud pendiente o aprobada que se traslape con el rango solicitado.
     */
    public static function hasOverlap(
        int $employeeId,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?int $ignoreId = null,
    ): bool {
        return static::query()
            ->where('employee_id', $employeeId)
            ->whereIn('status', [ApprovalStatus::Pendiente->value, ApprovalStatus::Aprobada->value])
            ->when($ignoreId !== null, static function ($query) use ($ignoreId): void {
                $query->where('id', '!=', $ignoreId);
            })
            ->whereDate('start_date', '<=', $endDate->format('Y-m-d'))
            ->whereDate('end_date', '>=', $startDate->format('Y-m-d'))
            ->exists();
    }

    public function onApprovalApproved(ApprovalRequest $approvalRequest): void
    {
        $this->update([
            'status' => ApprovalStatus::Aprobada,
            'decided_by' => $approvalRequest->decided_by,
            'decided_at' => $approvalRequest->decided_at ?? now(),
        ]);

        if ($this->type->deductsVacation() && $this->vacation_balance_id !== null) {
            $balance = VacationBalance::query()
                ->lockForUpdate()
                ->find($this->vacation_balance_id);

            if ($balance instanceof VacationBalance) {
                $days = (float) $this->days_count;
                $balance->update([
                    'pending_days' => max(0, round((float) $balance->pending_days - $days, 2)),
                    'taken_days' => round((float) $balance->taken_days + $days, 2),
                    'updated_by' => $approvalRequest->decided_by,
                ]);
                $balance->refresh();

                $balance->recordMovement(
                    VacationMovementType::ConsumoAprobado,
                    0.0,
                    sprintf(
                        'Solicitud %s aprobada (%s al %s): %s días confirmados como tomados.',
                        $approvalRequest->folio,
                        $this->start_date->format('d/m/Y'),
                        $this->end_date->format('d/m/Y'),
                        number_format($days, 2)
                    ),
                    $approvalRequest->decided_by,
                    $this->id,
                );
            }
        }
    }

    public function onApprovalRejected(ApprovalRequest $approvalRequest): void
    {
        $this->update([
            'status' => ApprovalStatus::Rechazada,
            'decided_by' => $approvalRequest->decided_by,
            'decided_at' => $approvalRequest->decided_at ?? now(),
        ]);

        $this->releaseReservedPendingDays(
            $approvalRequest->decided_by,
            sprintf('Devolución por rechazo de solicitud %s.', $approvalRequest->folio)
        );
    }

    public function onApprovalCancelled(ApprovalRequest $approvalRequest): void
    {
        $this->update([
            'status' => ApprovalStatus::Cancelada,
            'decided_by' => $approvalRequest->decided_by,
            'decided_at' => $approvalRequest->decided_at ?? now(),
        ]);

        $folioText = $approvalRequest->folio !== null && $approvalRequest->folio !== ''
            ? ' '.$approvalRequest->folio
            : '';

        $this->releaseReservedPendingDays(
            $approvalRequest->decided_by,
            sprintf('Devolución por cancelación de solicitud%s.', $folioText)
        );
    }

    private function releaseReservedPendingDays(?int $actorId, string $reason): void
    {
        if (! $this->type->deductsVacation() || $this->vacation_balance_id === null) {
            return;
        }

        $balance = VacationBalance::query()
            ->lockForUpdate()
            ->find($this->vacation_balance_id);

        if ($balance instanceof VacationBalance) {
            $days = (float) $this->days_count;
            $balance->update([
                'pending_days' => max(0, round((float) $balance->pending_days - $days, 2)),
                'updated_by' => $actorId,
            ]);
            $balance->refresh();

            $balance->recordMovement(
                VacationMovementType::Liberacion,
                $days,
                $reason,
                $actorId,
                $this->id,
            );
        }
    }
}
