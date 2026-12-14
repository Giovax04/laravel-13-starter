<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\VacationBalanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id',
    'employee_id',
    'service_year',
    'period_start',
    'period_end',
    'entitled_days',
    'adjustment_days',
    'taken_days',
    'pending_days',
    'notes',
    'updated_by',
])]
class VacationBalance extends Model
{
    /** @use HasFactory<VacationBalanceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_year' => 'integer',
            'period_start' => 'date',
            'period_end' => 'date',
            'entitled_days' => 'decimal:2',
            'adjustment_days' => 'decimal:2',
            'taken_days' => 'decimal:2',
            'pending_days' => 'decimal:2',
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
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return HasMany<LeaveRequest, $this>
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Total de días otorgados en el periodo (días de ley + ajuste manual).
     */
    public function grantedDays(): float
    {
        return round((float) $this->entitled_days + (float) $this->adjustment_days, 2);
    }

    /**
     * Saldo libre disponible para nuevas solicitudes de vacaciones.
     */
    public function availableDays(): float
    {
        return round($this->grantedDays() - (float) $this->taken_days - (float) $this->pending_days, 2);
    }

    /**
     * Tabla oficial de días de vacaciones por año de servicio en México (Art. 76 LFT — Vacaciones Dignas).
     */
    public static function entitledDaysForYear(int $serviceYear): int
    {
        $year = max(1, $serviceYear);

        if ($year <= 5) {
            return 10 + ($year * 2);
        }

        return 20 + (2 * (int) ceil(($year - 5) / 5));
    }

    /**
     * Determina el ciclo de aniversario activo de un empleado conforme a su fecha de antigüedad o ingreso.
     *
     * @return array{service_year: int, period_start: CarbonImmutable, period_end: CarbonImmutable, entitled_days: int}
     */
    public static function resolveCycleForEmployee(Employee $employee, ?CarbonInterface $asOf = null): array
    {
        $reference = CarbonImmutable::instance($asOf ?? today())->startOfDay();
        $baseSource = $employee->seniority_date ?? $employee->hire_date ?? $employee->created_at ?? $reference;
        $baseDate = CarbonImmutable::instance($baseSource)->startOfDay();

        if ($baseDate->greaterThan($reference)) {
            $baseDate = $reference;
        }

        $completedYears = max(0, (int) $baseDate->diffInYears($reference));

        if ($completedYears === 0) {
            $serviceYear = 1;
            $periodStart = $baseDate;
            $periodEnd = $baseDate->addYear()->subDay();
        } else {
            $serviceYear = $completedYears;
            $periodStart = $baseDate->addYears($completedYears);
            $periodEnd = $baseDate->addYears($completedYears + 1)->subDay();
        }

        return [
            'service_year' => $serviceYear,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'entitled_days' => static::entitledDaysForYear($serviceYear),
        ];
    }

    /**
     * Obtiene o inicializa de forma idempotente el saldo de vacaciones del ciclo actual del empleado.
     */
    public static function ensureCurrentForEmployee(Employee $employee, ?int $actorId = null): self
    {
        $cycle = static::resolveCycleForEmployee($employee);

        $balance = static::query()
            ->where('employee_id', $employee->id)
            ->where('service_year', $cycle['service_year'])
            ->first();

        if ($balance instanceof self) {
            return $balance;
        }

        return static::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'service_year' => $cycle['service_year'],
            'period_start' => $cycle['period_start']->format('Y-m-d'),
            'period_end' => $cycle['period_end']->format('Y-m-d'),
            'entitled_days' => $cycle['entitled_days'],
            'adjustment_days' => 0,
            'taken_days' => 0,
            'pending_days' => 0,
            'updated_by' => $actorId,
        ]);
    }
}
