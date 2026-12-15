<?php

namespace App\Http\Requests;

use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Enums\LeaveType;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\VacationBalance;
use App\Support\PrivilegeGuard;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('leaves.create');
    }

    protected function prepareForValidation(): void
    {
        $reason = trim((string) $this->input('reason'));

        $this->merge([
            'employee_id' => $this->filled('employee_id') ? (int) $this->input('employee_id') : null,
            'vacation_balance_id' => $this->filled('vacation_balance_id') ? (int) $this->input('vacation_balance_id') : null,
            'type' => trim((string) $this->input('type')),
            'start_date' => trim((string) $this->input('start_date')),
            'end_date' => trim((string) $this->input('end_date')),
            'reason' => $reason !== '' ? $reason : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = Company::current()?->id ?? 0;

        return [
            'employee_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id')->where('company_id', $companyId),
            ],
            'vacation_balance_id' => ['nullable', 'integer'],
            'type' => ['required', 'string', Rule::enum(LeaveType::class)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Validaciones integrales de elegibilidad, permisos de autoservicio, jornada/descansos, traslapes y saldo del periodo.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $company = Company::current();

                if (! $company instanceof Company) {
                    $validator->errors()->add('employee_id', 'No hay una empresa activa seleccionada.');

                    return;
                }

                $actor = $this->user();
                $employee = Employee::query()
                    ->with('workSchedule')
                    ->where('company_id', $company->id)
                    ->find((int) $this->input('employee_id'));

                if (! $employee instanceof Employee) {
                    $validator->errors()->add('employee_id', 'El colaborador seleccionado no es válido.');

                    return;
                }

                if ($employee->type !== EmployeeType::Empleado || $employee->status !== EmployeeStatus::Activo) {
                    $validator->errors()->add(
                        'employee_id',
                        'Solo los colaboradores dados de alta como Empleado activo pueden solicitar vacaciones o permisos.'
                    );

                    return;
                }

                $canManageOthers = $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE) || $actor->can('leaves.manage_all');

                if (! $canManageOthers && (int) $employee->user_id !== $actor->id) {
                    $validator->errors()->add('employee_id', 'Solo puedes registrar solicitudes para tu propio expediente.');

                    return;
                }

                if (
                    ! $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)
                    && $actor->branches()->exists()
                    && $employee->branch_id !== null
                    && ! $actor->canAccessBranch((int) $employee->branch_id)
                ) {
                    $validator->errors()->add('employee_id', 'No tienes acceso a la sucursal del colaborador seleccionado.');

                    return;
                }

                $startDate = CarbonImmutable::parse((string) $this->input('start_date'))->startOfDay();
                $endDate = CarbonImmutable::parse((string) $this->input('end_date'))->startOfDay();

                $daysCount = LeaveRequest::calculateBusinessDays(
                    $company->id,
                    $employee->branch_id,
                    $startDate,
                    $endDate,
                    $employee->effectiveRestDays(),
                );

                if ($daysCount <= 0) {
                    $validator->errors()->add(
                        'start_date',
                        'El periodo elegido solo contiene días de descanso del colaborador o días festivos inhábiles.'
                    );

                    return;
                }

                if (LeaveRequest::hasOverlap($employee->id, $startDate, $endDate)) {
                    $validator->errors()->add(
                        'start_date',
                        'El colaborador ya cuenta con una solicitud pendiente o aprobada que se traslapa con esas fechas.'
                    );

                    return;
                }

                $leaveType = LeaveType::from((string) $this->input('type'));

                if ($leaveType->deductsVacation()) {
                    VacationBalance::syncPeriodsForEmployee($employee, $actor->id);

                    $selectedBalanceId = $this->input('vacation_balance_id');
                    if ($selectedBalanceId !== null) {
                        $balance = VacationBalance::query()
                            ->where('company_id', $company->id)
                            ->where('employee_id', $employee->id)
                            ->find((int) $selectedBalanceId);

                        if (! $balance instanceof VacationBalance) {
                            $validator->errors()->add('vacation_balance_id', 'El periodo de vacaciones seleccionado no pertenece al colaborador.');

                            return;
                        }
                    } else {
                        $balance = VacationBalance::ensureCurrentForEmployee($employee, $actor->id);
                    }

                    if ($daysCount > $balance->availableDays()) {
                        $validator->errors()->add(
                            'end_date',
                            sprintf(
                                'Saldo insuficiente en %s: solicita %d %s hábiles y solo dispone de %s libres.',
                                $balance->periodLabel(),
                                $daysCount,
                                $daysCount === 1 ? 'día' : 'días',
                                rtrim(rtrim(number_format($balance->availableDays(), 2, '.', ''), '0'), '.')
                            )
                        );
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'employee_id.required' => 'Selecciona al colaborador de la solicitud.',
            'employee_id.exists' => 'El colaborador seleccionado no pertenece a la empresa activa.',
            'type.required' => 'Selecciona el tipo de solicitud.',
            'start_date.required' => 'Indica la fecha de inicio.',
            'end_date.required' => 'Indica la fecha de término.',
            'end_date.after_or_equal' => 'La fecha de término debe ser igual o posterior a la fecha de inicio.',
            'reason.max' => 'El motivo o comentarios no deben exceder 1000 caracteres.',
        ];
    }
}
