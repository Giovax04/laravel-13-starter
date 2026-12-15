<?php

namespace App\Models;

use Database\Factories\WorkScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id',
    'code',
    'name',
    'rest_days',
    'entry_time',
    'exit_time',
    'is_default',
    'is_active',
    'created_by',
    'updated_by',
])]
class WorkSchedule extends Model
{
    /** @use HasFactory<WorkScheduleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rest_days' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Días de la semana siguiendo convención Carbon::dayOfWeek (0 = Domingo ... 6 = Sábado),
     * ordenados de Lunes a Domingo para visualización humana.
     *
     * @return array<int, string>
     */
    public static function weekdays(): array
    {
        return [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            0 => 'Domingo',
        ];
    }

    /**
     * Etiquetas abreviadas por día (0 = Dom ... 6 = Sáb).
     *
     * @return array<int, string>
     */
    public static function shortWeekdays(): array
    {
        return [
            1 => 'Lun',
            2 => 'Mar',
            3 => 'Mié',
            4 => 'Jue',
            5 => 'Vie',
            6 => 'Sáb',
            0 => 'Dom',
        ];
    }

    /**
     * Devuelve el arreglo normalizado de días de descanso (enteros únicos entre 0 y 6).
     *
     * @return list<int>
     */
    public function normalizedRestDays(): array
    {
        if (! is_array($this->rest_days)) {
            return [0];
        }

        $days = [];
        foreach ($this->rest_days as $day) {
            $intDay = (int) $day;
            if ($intDay >= 0 && $intDay <= 6 && ! in_array($intDay, $days, true)) {
                $days[] = $intDay;
            }
        }

        return $days !== [] ? $days : [0];
    }

    /**
     * Resumen legible de los días de descanso (ej. "Sáb, Dom").
     */
    public function restDaysLabel(): string
    {
        $short = static::shortWeekdays();
        $active = $this->normalizedRestDays();
        $labels = [];

        foreach ($short as $dayInt => $label) {
            if (in_array($dayInt, $active, true)) {
                $labels[] = $label;
            }
        }

        return $labels !== [] ? implode(', ', $labels) : 'Dom';
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return HasMany<Employee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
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
     * Crea de forma idempotente los 2 esquemas estándar (Lun-Sáb y Lun-Vie) si la empresa aún no tiene ninguno.
     */
    public static function ensureDefaultsForCompany(Company $company, ?int $actorId = null): void
    {
        if (static::query()->where('company_id', $company->id)->exists()) {
            return;
        }

        static::create([
            'company_id' => $company->id,
            'code' => 'LUN-SAB',
            'name' => 'Lunes a Sábado (Descansa Domingo)',
            'rest_days' => [0],
            'entry_time' => '09:00',
            'exit_time' => '17:00',
            'is_default' => true,
            'is_active' => true,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        static::create([
            'company_id' => $company->id,
            'code' => 'LUN-VIE',
            'name' => 'Lunes a Viernes (Descansa Sáb y Dom)',
            'rest_days' => [6, 0],
            'entry_time' => '09:00',
            'exit_time' => '18:00',
            'is_default' => false,
            'is_active' => true,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }
}
