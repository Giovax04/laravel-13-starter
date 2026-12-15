<?php

namespace App\Http\Requests;

use App\Enums\DocumentType;
use App\Models\DocumentSeries;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateDocumentSeriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('series.edit');
    }

    protected function prepareForValidation(): void
    {
        $prefix = Str::upper(trim((string) $this->input('prefix')));

        $this->merge([
            'company_id' => $this->filled('company_id') ? (int) $this->input('company_id') : 0,
            'branch_id' => $this->filled('branch_id') ? (int) $this->input('branch_id') : null,
            'document_type' => trim((string) $this->input('document_type')),
            'prefix' => $prefix !== '' ? $prefix : null,
            'separator' => (string) $this->input('separator', '-'),
            'year_format' => trim((string) $this->input('year_format', 'none')),
            'padding' => (int) $this->input('padding', 5),
            'current_number' => (int) $this->input('current_number', 0),
            'is_active' => (string) $this->input('is_active', '1') === '1',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var DocumentSeries|null $current */
        $current = $this->route('series');
        $ignoreId = $current?->id ?? 0;
        $companyId = (int) $this->input('company_id');
        $branchId = $this->input('branch_id');
        $docType = (string) $this->input('document_type');

        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('company_id', $companyId),
            ],
            'document_type' => [
                'required',
                'string',
                Rule::enum(DocumentType::class),
                function (string $attribute, mixed $value, Closure $fail) use ($companyId, $branchId, $docType, $ignoreId): void {
                    $exists = DocumentSeries::query()
                        ->where('company_id', $companyId)
                        ->where('id', '!=', $ignoreId)
                        ->where('document_type', $docType)
                        ->when(
                            $branchId === null,
                            static fn ($q) => $q->whereNull('branch_id'),
                            static fn ($q) => $q->where('branch_id', (int) $branchId)
                        )
                        ->exists();

                    if ($exists) {
                        $fail('Ya existe otra serie configurada para ese documento en el mismo alcance.');
                    }
                },
            ],
            'prefix' => ['nullable', 'string', 'max:15', 'regex:/^[A-Z0-9]+$/'],
            'separator' => ['nullable', 'string', Rule::in(array_keys(DocumentSeries::separators()))],
            'year_format' => ['required', 'string', Rule::in(array_keys(DocumentSeries::yearFormats()))],
            'padding' => ['required', 'integer', 'min:3', 'max:8'],
            'current_number' => ['required', 'integer', 'min:0', 'max:99999999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_id.required' => 'Selecciona la empresa.',
            'branch_id.exists' => 'La sucursal seleccionada no pertenece a la empresa indicada.',
            'document_type.required' => 'Selecciona el tipo de documento.',
            'prefix.regex' => 'El prefijo solo puede contener letras y números sin espacios ni símbolos.',
            'prefix.max' => 'El prefijo no debe exceder 15 caracteres.',
            'padding.min' => 'El relleno mínimo es de 3 dígitos.',
            'padding.max' => 'El relleno máximo es de 8 dígitos.',
            'current_number.min' => 'El último folio emitido no puede ser negativo.',
        ];
    }
}
