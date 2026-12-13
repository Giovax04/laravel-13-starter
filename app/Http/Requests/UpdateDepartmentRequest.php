<?php

namespace App\Http\Requests;

use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('departments.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'branch_id' => $this->filled('branch_id') ? (int) $this->input('branch_id') : null,
            'code' => Str::upper(trim((string) $this->input('code'))),
            'name' => trim((string) $this->input('name')),
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Department|null $department */
        $department = $this->route('department');
        $companyId = (int) $this->input('company_id');

        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where(
                    static fn ($query) => $query->where('company_id', $companyId)
                ),
            ],
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('departments', 'code')
                    ->where(static fn ($query) => $query->where('company_id', $companyId))
                    ->ignore($department?->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_id.required' => 'Debes seleccionar la empresa del departamento.',
            'company_id.exists' => 'La empresa seleccionada no es válida.',
            'branch_id.exists' => 'La sucursal seleccionada no pertenece a la empresa indicada.',
            'code.required' => 'La clave ERP del departamento es obligatoria.',
            'code.max' => 'La clave ERP no debe exceder los 20 caracteres.',
            'code.regex' => 'La clave ERP solo permite letras, números, guiones y guion bajo sin espacios.',
            'code.unique' => 'Ya existe otro departamento con esa clave ERP en la empresa seleccionada.',
            'name.required' => 'El nombre del departamento es obligatorio.',
        ];
    }
}
