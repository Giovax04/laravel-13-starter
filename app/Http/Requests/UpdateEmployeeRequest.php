<?php

namespace App\Http\Requests;

use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Support\PrivilegeGuard;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('employees.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'department_id' => $this->filled('department_id') ? (int) $this->input('department_id') : null,
            'work_schedule_id' => $this->filled('work_schedule_id') ? (int) $this->input('work_schedule_id') : null,
            'manager_id' => $this->filled('manager_id') ? (int) $this->input('manager_id') : null,
            'user_id' => $this->filled('user_id') ? (int) $this->input('user_id') : null,
            'code' => Str::upper(trim((string) $this->input('code'))),
            'first_name' => Str::upper(trim((string) $this->input('first_name'))),
            'paternal_surname' => Str::upper(trim((string) $this->input('paternal_surname'))),
            'maternal_surname' => $this->filled('maternal_surname') ? Str::upper(trim((string) $this->input('maternal_surname'))) : null,
            'rfc' => $this->filled('rfc') ? Str::upper(trim((string) $this->input('rfc'))) : null,
            'curp' => $this->filled('curp') ? Str::upper(trim((string) $this->input('curp'))) : null,
            'nss' => $this->filled('nss') ? trim((string) $this->input('nss')) : null,
            'gender' => $this->filled('gender') ? trim((string) $this->input('gender')) : null,
            'marital_status' => $this->filled('marital_status') ? trim((string) $this->input('marital_status')) : null,
            'birth_date' => $this->filled('birth_date') ? trim((string) $this->input('birth_date')) : null,
            'email' => $this->filled('email') ? Str::lower(trim((string) $this->input('email'))) : null,
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'position' => $this->filled('position') ? Str::upper(trim((string) $this->input('position'))) : null,
            'contract_type' => $this->filled('contract_type') ? trim((string) $this->input('contract_type')) : null,
            'workday_type' => $this->filled('workday_type') ? trim((string) $this->input('workday_type')) : null,
            'period_type' => $this->filled('period_type') ? trim((string) $this->input('period_type')) : null,
            'hire_date' => $this->filled('hire_date') ? trim((string) $this->input('hire_date')) : null,
            'seniority_date' => $this->filled('seniority_date') ? trim((string) $this->input('seniority_date')) : null,
            'termination_date' => $this->filled('termination_date') ? trim((string) $this->input('termination_date')) : null,
            'daily_salary' => $this->filled('daily_salary') ? $this->input('daily_salary') : null,
            'sdi' => $this->filled('sdi') ? $this->input('sdi') : null,
            'payment_method' => $this->filled('payment_method') ? trim((string) $this->input('payment_method')) : null,
            'bank_name' => $this->filled('bank_name') ? trim((string) $this->input('bank_name')) : null,
            'bank_account' => $this->filled('bank_account') ? trim((string) $this->input('bank_account')) : null,
            'treasury_account_code' => $this->filled('treasury_account_code')
                ? Str::upper(trim((string) $this->input('treasury_account_code')))
                : null,
            'notes' => $this->filled('notes') ? trim((string) $this->input('notes')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Employee|null $employee */
        $employee = $this->route('employee');
        $companyId = (int) $this->input('company_id');
        $branchId = (int) $this->input('branch_id');

        $terminationDateRules = ['nullable', 'date'];
        if ($this->filled('hire_date')) {
            $terminationDateRules[] = 'after_or_equal:hire_date';
        }

        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')],
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where(
                    static fn ($query) => $query->where('company_id', $companyId)
                ),
            ],
            'department_id' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->where(
                    static fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->where(static fn ($sub) => $sub->whereNull('branch_id')->orWhere('branch_id', $branchId))
                ),
            ],
            'work_schedule_id' => [
                'nullable',
                'integer',
                Rule::exists('work_schedules', 'id')->where(
                    static fn ($query) => $query->where('company_id', $companyId)
                ),
            ],
            'manager_id' => [
                'nullable',
                'integer',
                Rule::exists('employees', 'id')->where(
                    static fn ($query) => $query->where('company_id', $companyId)
                ),
                function (string $attribute, mixed $value, Closure $fail) use ($employee): void {
                    if ($employee !== null && (int) $value === $employee->id) {
                        $fail('Un empleado no puede asignarse a sí mismo como jefe directo.');
                    }
                },
            ],
            'user_id' => [
                'nullable',
                'integer',
                'bail',
                Rule::exists('users', 'id'),
                Rule::unique('employees', 'user_id')->ignore($employee?->id),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== null && User::whereKey((int) $value)->role(PrivilegeGuard::SUPERADMIN_ROLE)->exists()) {
                        $fail('La cuenta maestra SuperAdmin no puede vincularse a un expediente de empleado.');
                    }
                },
            ],
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('employees', 'code')
                    ->where(static fn ($query) => $query->where('company_id', $companyId))
                    ->ignore($employee?->id),
            ],
            'type' => ['required', new Enum(EmployeeType::class)],
            'status' => ['required', new Enum(EmployeeStatus::class)],
            'first_name' => ['required', 'string', 'max:100'],
            'paternal_surname' => ['required', 'string', 'max:100'],
            'maternal_surname' => ['nullable', 'string', 'max:100'],
            'rfc' => [
                'nullable',
                'string',
                'min:12',
                'max:13',
                'regex:/^[A-Z&Ñ]{3,4}[0-9]{6}[A-Z0-9]{3}$/u',
                Rule::unique('employees', 'rfc')
                    ->where(static fn ($query) => $query->where('company_id', $companyId))
                    ->ignore($employee?->id),
            ],
            'curp' => [
                'nullable',
                'string',
                'size:18',
                'regex:/^[A-Z]{4}[0-9]{6}[HMX][A-Z]{5}[A-Z0-9][0-9]$/',
                Rule::unique('employees', 'curp')
                    ->where(static fn ($query) => $query->where('company_id', $companyId))
                    ->ignore($employee?->id),
            ],
            'nss' => ['nullable', 'string', 'digits:11'],
            'gender' => ['nullable', 'string', Rule::in(array_keys(Employee::genders()))],
            'marital_status' => ['nullable', 'string', Rule::in(array_keys(Employee::maritalStatuses()))],
            'birth_date' => ['nullable', 'date'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9]{7,15}$/'],
            'position' => ['nullable', 'string', 'max:120'],
            'contract_type' => ['nullable', 'string', Rule::in(array_keys(Employee::contractTypes()))],
            'workday_type' => ['nullable', 'string', Rule::in(array_keys(Employee::workdayTypes()))],
            'period_type' => ['nullable', 'string', Rule::in(array_keys(Employee::periodTypes()))],
            'hire_date' => ['nullable', 'date'],
            'seniority_date' => ['nullable', 'date'],
            'termination_date' => $terminationDateRules,
            'daily_salary' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'sdi' => ['nullable', 'numeric', 'min:0', 'max:99999999.9999'],
            'payment_method' => ['nullable', 'string', Rule::in(array_keys(Company::paymentMethods()))],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'bank_account' => ['nullable', 'string', 'regex:/^[0-9]{6,18}$/'],
            'treasury_account_code' => ['nullable', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.exists' => 'La sucursal seleccionada no pertenece a la empresa indicada.',
            'department_id.exists' => 'El departamento seleccionado no corresponde a la empresa o sucursal elegida.',
            'work_schedule_id.exists' => 'El esquema de jornada y descanso seleccionado no pertenece a la empresa.',
            'manager_id.exists' => 'El jefe directo seleccionado debe pertenecer a la misma empresa.',
            'user_id.unique' => 'Ese usuario del sistema ya está vinculado a otro expediente.',
            'code.required' => 'La clave ERP / número de personal es obligatoria.',
            'code.regex' => 'La clave ERP solo permite letras, números, guiones y guion bajo sin espacios.',
            'code.unique' => 'Ya existe otro expediente con esa clave ERP en la empresa seleccionada.',
            'first_name.required' => 'El nombre es obligatorio.',
            'paternal_surname.required' => 'El apellido paterno es obligatorio.',
            'rfc.min' => 'El RFC debe tener entre 12 y 13 caracteres.',
            'rfc.max' => 'El RFC debe tener entre 12 y 13 caracteres.',
            'rfc.regex' => 'El formato del RFC no es válido.',
            'rfc.unique' => 'Ya existe otro expediente con ese RFC en la empresa seleccionada.',
            'curp.size' => 'La CURP debe tener exactamente 18 caracteres.',
            'curp.regex' => 'El formato de la CURP no es válido.',
            'curp.unique' => 'Ya existe otro expediente con esa CURP en la empresa seleccionada.',
            'nss.digits' => 'El NSS (IMSS) debe contener exactamente 11 dígitos numéricos.',
            'phone.regex' => 'El teléfono solo debe contener números (entre 7 y 15 dígitos).',
            'bank_account.regex' => 'La cuenta o CLABE (PersonalCuenta) solo debe contener números (entre 6 y 18 dígitos).',
            'termination_date.after_or_equal' => 'La fecha de baja no puede ser anterior a la fecha de alta.',
            'treasury_account_code.regex' => 'La clave CtaDinero solo permite letras, números, guiones y guion bajo sin espacios.',
        ];
    }
}
