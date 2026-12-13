<?php

namespace App\Http\Requests;

use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('employees.create');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'department_id' => $this->filled('department_id') ? (int) $this->input('department_id') : null,
            'code' => Str::upper(trim((string) $this->input('code'))),
            'first_name' => Str::upper(trim((string) $this->input('first_name'))),
            'paternal_surname' => Str::upper(trim((string) $this->input('paternal_surname'))),
            'maternal_surname' => $this->filled('maternal_surname') ? Str::upper(trim((string) $this->input('maternal_surname'))) : null,
            'position' => $this->filled('position') ? Str::upper(trim((string) $this->input('position'))) : null,
            'email' => $this->filled('email') ? Str::lower(trim((string) $this->input('email'))) : null,
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'hire_date' => $this->filled('hire_date') ? trim((string) $this->input('hire_date')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = (int) $this->input('company_id');
        $branchId = (int) $this->input('branch_id');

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
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('employees', 'code')->where(
                    static fn ($query) => $query->where('company_id', $companyId)
                ),
            ],
            'type' => ['required', new Enum(EmployeeType::class)],
            'status' => ['required', new Enum(EmployeeStatus::class)],
            'first_name' => ['required', 'string', 'max:100'],
            'paternal_surname' => ['required', 'string', 'max:100'],
            'maternal_surname' => ['nullable', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9]{7,15}$/'],
            'hire_date' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_id.required' => 'Debes seleccionar la empresa.',
            'branch_id.required' => 'Debes seleccionar la sucursal base.',
            'branch_id.exists' => 'La sucursal seleccionada no pertenece a la empresa indicada.',
            'department_id.exists' => 'El departamento seleccionado no corresponde a la empresa o sucursal elegida.',
            'code.required' => 'La clave ERP / número de personal es obligatoria.',
            'code.max' => 'La clave ERP no debe exceder los 20 caracteres.',
            'code.regex' => 'La clave ERP solo permite letras, números, guiones y guion bajo sin espacios.',
            'code.unique' => 'Ya existe un expediente con esa clave ERP en la empresa seleccionada.',
            'first_name.required' => 'El nombre es obligatorio.',
            'paternal_surname.required' => 'El apellido paterno es obligatorio.',
            'phone.regex' => 'El teléfono solo debe contener números (entre 7 y 15 dígitos).',
        ];
    }
}
