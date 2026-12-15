<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id',
    'branch_id',
    'department_id',
    'work_schedule_id',
    'user_id',
    'manager_id',
    'code',
    'type',
    'status',
    'first_name',
    'paternal_surname',
    'maternal_surname',
    'rfc',
    'curp',
    'nss',
    'gender',
    'marital_status',
    'birth_date',
    'email',
    'phone',
    'position',
    'contract_type',
    'workday_type',
    'period_type',
    'hire_date',
    'seniority_date',
    'termination_date',
    'daily_salary',
    'sdi',
    'payment_method',
    'bank_name',
    'bank_account',
    'treasury_account_code',
    'notes',
    'created_by',
    'updated_by',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => EmployeeType::class,
            'status' => EmployeeStatus::class,
            'birth_date' => 'date',
            'hire_date' => 'date',
            'seniority_date' => 'date',
            'termination_date' => 'date',
            'daily_salary' => 'decimal:2',
            'sdi' => 'decimal:4',
        ];
    }

    /**
     * Nombre completo concatenando Nombre(s) + Apellido Paterno + Apellido Materno.
     *
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim(implode(' ', array_filter([
            $this->first_name,
            $this->paternal_surname,
            $this->maternal_surname,
        ]))));
    }

    /**
     * Catálogo de sexo/género compatible con ERP.
     *
     * @return array<string, string>
     */
    public static function genders(): array
    {
        return [
            'Masculino' => 'Masculino',
            'Femenino' => 'Femenino',
            'Otro' => 'Otro / No especificado',
        ];
    }

    /**
     * Catálogo de estado civil compatible con ERP.
     *
     * @return array<string, string>
     */
    public static function maritalStatuses(): array
    {
        return [
            'Soltero' => 'Soltero(a)',
            'Casado' => 'Casado(a)',
            'Unión libre' => 'Unión libre',
            'Divorciado' => 'Divorciado(a)',
            'Viudo' => 'Viudo(a)',
        ];
    }

    /**
     * Catálogo estándar de tipos de contrato laboral / ERP.
     *
     * @return array<string, string>
     */
    public static function contractTypes(): array
    {
        return [
            'Planta' => 'Planta / Tiempo indeterminado',
            'Determinado' => 'Tiempo determinado / Eventual',
            'Periodo de prueba' => 'Periodo de prueba',
            'Capacitación inicial' => 'Capacitación inicial',
            'Honorarios' => 'Honorarios / Asimilados',
        ];
    }

    /**
     * Catálogo estándar de tipos de jornada laboral (LFT / ERP).
     *
     * @return array<string, string>
     */
    public static function workdayTypes(): array
    {
        return [
            'Diurna' => 'Diurna',
            'Nocturna' => 'Nocturna',
            'Mixta' => 'Mixta',
            'Reducida' => 'Reducida / Medio tiempo',
            'Por horas' => 'Por horas',
            'Por turnos' => 'Por turnos',
        ];
    }

    /**
     * Catálogo estándar de periodicidad de pago / nómina ERP.
     *
     * @return array<string, string>
     */
    public static function periodTypes(): array
    {
        return [
            'Diario' => 'Diario',
            'Semanal' => 'Semanal',
            'Catorcenal' => 'Catorcenal',
            'Quincenal' => 'Quincenal',
            'Mensual' => 'Mensual',
        ];
    }

    /**
     * Catálogo de parentescos para beneficiarios (en mayúsculas estilo ERP).
     *
     * @return array<string, string>
     */
    public static function beneficiaryRelationships(): array
    {
        return [
            'CÓNYUGE' => 'CÓNYUGE / CONCUBINO(A)',
            'HIJO(A)' => 'HIJO(A)',
            'PADRE' => 'PADRE',
            'MADRE' => 'MADRE',
            'HERMANO(A)' => 'HERMANO(A)',
            'OTRO' => 'OTRO',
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
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<WorkSchedule, $this>
     */
    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    /**
     * Devuelve los días de descanso aplicables al empleado (0 = Domingo ... 6 = Sábado).
     * Si no tiene esquema asignado, aplica el esquema predeterminado de su empresa o Domingo [0].
     *
     * @return list<int>
     */
    public function effectiveRestDays(): array
    {
        $this->loadMissing('workSchedule');

        if ($this->workSchedule instanceof WorkSchedule && $this->workSchedule->is_active) {
            return $this->workSchedule->normalizedRestDays();
        }

        $defaultSchedule = WorkSchedule::query()
            ->where('company_id', $this->company_id)
            ->where('is_active', true)
            ->where('is_default', true)
            ->first();

        if ($defaultSchedule instanceof WorkSchedule) {
            return $defaultSchedule->normalizedRestDays();
        }

        return [0];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    /**
     * @return HasMany<EmployeeBeneficiary, $this>
     */
    public function beneficiaries(): HasMany
    {
        return $this->hasMany(EmployeeBeneficiary::class)->orderBy('sequence');
    }

    /**
     * @return HasMany<VacationBalance, $this>
     */
    public function vacationBalances(): HasMany
    {
        return $this->hasMany(VacationBalance::class)->orderByDesc('service_year');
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
}
