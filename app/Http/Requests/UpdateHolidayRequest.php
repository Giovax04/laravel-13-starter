<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Models\Holiday;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('holidays.edit');
    }

    protected function prepareForValidation(): void
    {
        $notes = trim((string) $this->input('notes'));

        $this->merge([
            'holiday_date' => trim((string) $this->input('holiday_date')),
            'name' => trim((string) $this->input('name')),
            'branch_id' => $this->filled('branch_id') ? (int) $this->input('branch_id') : null,
            'is_mandatory' => (string) $this->input('is_mandatory', '1') === '1',
            'notes' => $notes !== '' ? $notes : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = Company::current()?->id ?? 0;
        $branchId = $this->input('branch_id');
        /** @var Holiday|null $current */
        $current = $this->route('holiday');
        $ignoreId = $current?->id ?? 0;

        return [
            'holiday_date' => [
                'required',
                'date',
                function (string $attribute, mixed $value, Closure $fail) use ($companyId, $branchId, $ignoreId): void {
                    $exists = Holiday::query()
                        ->where('company_id', $companyId)
                        ->where('id', '!=', $ignoreId)
                        ->whereDate('holiday_date', (string) $value)
                        ->when(
                            $branchId === null,
                            static fn ($q) => $q->whereNull('branch_id'),
                            static fn ($q) => $q->where('branch_id', (int) $branchId)
                        )
                        ->exists();

                    if ($exists) {
                        $fail('Ya existe un día festivo registrado en esa fecha para el mismo alcance.');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:120'],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('company_id', $companyId),
            ],
            'is_mandatory' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'holiday_date.required' => 'Selecciona la fecha del día festivo.',
            'holiday_date.date' => 'Ingresa una fecha válida.',
            'name.required' => 'Ingresa el nombre o motivo del día festivo.',
            'name.max' => 'El nombre no debe exceder 120 caracteres.',
            'branch_id.exists' => 'La sucursal seleccionada no pertenece a la empresa activa.',
        ];
    }
}
