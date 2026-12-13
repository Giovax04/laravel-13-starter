<?php

namespace App\Http\Requests;

use App\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('branches.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::upper(trim((string) $this->input('code'))),
            'name' => trim((string) $this->input('name')),
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'email' => $this->filled('email') ? Str::lower(trim((string) $this->input('email'))) : null,
            'address' => $this->filled('address') ? trim((string) $this->input('address')) : null,
            'city' => $this->filled('city') ? trim((string) $this->input('city')) : null,
            'state' => $this->filled('state') ? trim((string) $this->input('state')) : null,
            'postal_code' => $this->filled('postal_code') ? trim((string) $this->input('postal_code')) : null,
            'is_main' => $this->boolean('is_main', false),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Branch|null $branch */
        $branch = $this->route('branch');

        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')],
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('branches', 'code')
                    ->where(fn ($query) => $query->where('company_id', (int) $this->input('company_id')))
                    ->ignore($branch?->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:15'],
            'is_main' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_id.required' => 'Debes seleccionar la empresa a la que pertenece la sucursal.',
            'company_id.exists' => 'La empresa seleccionada no es válida.',
            'code.required' => 'La clave ERP de la sucursal es obligatoria.',
            'code.max' => 'La clave ERP no debe exceder los 20 caracteres.',
            'code.regex' => 'La clave ERP solo permite letras, números, guiones y guion bajo sin espacios.',
            'code.unique' => 'Ya existe otra sucursal con esa clave ERP dentro de la empresa seleccionada.',
            'name.required' => 'El nombre de la sucursal es obligatorio.',
        ];
    }
}
