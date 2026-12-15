<?php

namespace App\Models;

use App\Enums\VacationMovementType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\VacationBalanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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
     * @return HasMany<VacationBalanceMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(VacationBalanceMovement::class)->orderByDesc('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Etiqueta legible del periodo (ej. "Año 2 (2025–2026)").
     */
    public function periodLabel(): string
    {
        $yearsSpan = $this->period_start->year === $this->period_end->year
            ? (string) $this->period_start->year
            : $this->period_start->year.'–'.$this->period_end->year;

        return sprintf('Año %d (%s)', $this->service_year, $yearsSpan);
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
     * Registra un movimiento inmutable en el Kardex de este periodo de vacaciones.
     */
    public function recordMovement(
        VacationMovementType $type,
        float $daysDelta,
        string $description,
        ?int $actorId = null,
        ?int $leaveRequestId = null,
    ): VacationBalanceMovement {
        return VacationBalanceMovement::create([
            'company_id' => $this->company_id,
            'vacation_balance_id' => $this->id,
            'employee_id' => $this->employee_id,
            'leave_request_id' => $leaveRequestId,
            'movement_type' => $type,
            'days_delta' => round($daysDelta, 2),
            'available_after' => $this->availableDays(),
            'description' => mb_substr(trim($description), 0, 255),
            'created_by' => $actorId,
            'created_at' => now(),
        ]);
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
     * Determina el ciclo de aniversario más reciente de un empleado conforme a su fecha de antigüedad o ingreso.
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
        $serviceYear = max(1, $completedYears);
        $periodStart = $baseDate->addYears($serviceYear - 1);
        $periodEnd = $baseDate->addYears($serviceYear)->subDay();

        return [
            'service_year' => $serviceYear,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'entitled_days' => static::entitledDaysForYear($serviceYear),
        ];
    }

    /**
     * Sincroniza todos los periodos anuales devengados desde la fecha de antigüedad/ingreso del colaborador,
     * registrando movimientos en Kardex y limpiando periodos sobrantes intactos si la antigüedad fue corregida.
     *
     * @return Collection<int, self>
     */
    public static function syncPeriodsForEmployee(Employee $employee, ?int $actorId = null, ?CarbonInterface $asOf = null): Collection
    {
        return DB::transaction(static function () use ($employee, $actorId, $asOf): Collection {
            $reference = CarbonImmutable::instance($asOf ?? today())->startOfDay();
            $baseSource = $employee->seniority_date ?? $employee->hire_date ?? $employee->created_at ?? $reference;
            $baseDate = CarbonImmutable::instance($baseSource)->startOfDay();

            if ($baseDate->greaterThan($reference)) {
                $baseDate = $reference;
            }

            $maxYear = max(1, (int) $baseDate->diffInYears($reference));

            for ($year = 1; $year <= $maxYear; $year++) {
                $pStart = $baseDate->addYears($year - 1);
                $pEnd = $baseDate->addYears($year)->subDay();
                $entitled = static::entitledDaysForYear($year);

                $balance = static::query()
                    ->where('employee_id', $employee->id)
                    ->where('service_year', $year)
                    ->first();

                if (! $balance instanceof self) {
                    $balance = static::create([
                        'company_id' => $employee->company_id,
                        'employee_id' => $employee->id,
                        'service_year' => $year,
                        'period_start' => $pStart->format('Y-m-d'),
                        'period_end' => $pEnd->format('Y-m-d'),
                        'entitled_days' => $entitled,
                        'adjustment_days' => 0,
                        'taken_days' => 0,
                        'pending_days' => 0,
                        'updated_by' => $actorId,
                    ]);

                    $balance->recordMovement(
                        VacationMovementType::Inicializacion,
                        (float) $entitled,
                        sprintf(
                            'Apertura Periodo Año %d (%s al %s): %d días por ley (LFT).',
                            $year,
                            $pStart->format('d/m/Y'),
                            $pEnd->format('d/m/Y'),
                            $entitled
                        ),
                        $actorId,
                    );

                    continue;
                }

                // Asegurar movimiento base si el periodo existía de una migración previa sin kardex
                if (! $balance->movements()->exists()) {
                    $balance->recordMovement(
                        VacationMovementType::Inicializacion,
                        (float) $balance->entitled_days,
                        sprintf(
                            'Apertura Periodo Año %d (%s al %s).',
                            $year,
                            $balance->period_start->format('d/m/Y'),
                            $balance->period_end->format('d/m/Y')
                        ),
                        $actorId,
                    );
                }

                $datesChanged = $balance->period_start->format('Y-m-d') !== $pStart->format('Y-m-d')
                    || $balance->period_end->format('Y-m-d') !== $pEnd->format('Y-m-d');
                $entitledChanged = (float) $balance->entitled_days !== (float) $entitled;

                if ($datesChanged || $entitledChanged) {
                    $previousAvailable = $balance->availableDays();

                    $balance->update([
                        'company_id' => $employee->company_id,
                        'period_start' => $pStart->format('Y-m-d'),
                        'period_end' => $pEnd->format('Y-m-d'),
                        'entitled_days' => $entitled,
                        'updated_by' => $actorId,
                    ]);
                    $balance->refresh();

                    $delta = round($balance->availableDays() - $previousAvailable, 2);

                    $balance->recordMovement(
                        VacationMovementType::RecalculoAntiguedad,
                        $delta,
                        sprintf(
                            'Recálculo de vigencia por cambio en antigüedad (%s al %s).',
                            $pStart->format('d/m/Y'),
                            $pEnd->format('d/m/Y')
                        ),
                        $actorId,
                    );
                }
            }

            // Limpiar periodos sobrantes únicamente si no tienen ajustes ni días consumidos/comprometidos
            $surplusBalances = static::query()
                ->where('employee_id', $employee->id)
                ->where('service_year', '>', $maxYear)
                ->get();

            foreach ($surplusBalances as $surplus) {
                $hasUserActivity = (float) $surplus->adjustment_days != 0.0
                    || (float) $surplus->taken_days != 0.0
                    || (float) $surplus->pending_days != 0.0
                    || $surplus->leaveRequests()->exists()
                    || $surplus->movements()
                        ->whereNotIn('movement_type', [
                            VacationMovementType::Inicializacion->value,
                            VacationMovementType::RecalculoAntiguedad->value,
                        ])
                        ->exists();

                if (! $hasUserActivity) {
                    $surplus->movements()->delete();
                    $surplus->delete();
                }
            }

            return static::query()
                ->where('employee_id', $employee->id)
                ->orderBy('service_year')
                ->get();
        });
    }

    /**
     * Obtiene el periodo más antiguo con saldo disponible (FIFO) o el periodo del año más reciente.
     */
    public static function ensureCurrentForEmployee(Employee $employee, ?int $actorId = null): self
    {
        $periods = static::syncPeriodsForEmployee($employee, $actorId);

        $oldestWithBalance = $periods->first(static fn (self $b): bool => $b->availableDays() > 0);

        if ($oldestWithBalance instanceof self) {
            return $oldestWithBalance;
        }

        /** @var self $latest */
        $latest = $periods->last();

        return $latest;
    }
}
