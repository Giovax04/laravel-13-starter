<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateEmployeeBeneficiariesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('employees.edit');
    }

    protected function prepareForValidation(): void
    {
        $rows = $this->input('beneficiaries');

        if (! is_array($rows)) {
            $this->merge(['beneficiaries' => []]);

            return;
        }

        $cleaned = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $relationship = trim((string) ($row['relationship'] ?? ''));
            $birthDate = trim((string) ($row['birth_date'] ?? ''));
            $percentage = $row['percentage'] ?? '';

            if ($name === '' && $relationship === '' && $birthDate === '' && ($percentage === '' || $percentage === null)) {
                continue;
            }

            $cleaned[] = [
                'name' => Str::upper($name),
                'relationship' => Str::upper($relationship),
                'birth_date' => $birthDate !== '' ? $birthDate : null,
                'percentage' => $percentage,
            ];
        }

        $this->merge(['beneficiaries' => $cleaned]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'beneficiaries' => ['present', 'array', 'max:10'],
            'beneficiaries.*.name' => ['required', 'string', 'max:100'],
            'beneficiaries.*.relationship' => ['required', 'string', Rule::in(array_keys(Employee::beneficiaryRelationships()))],
            'beneficiaries.*.birth_date' => ['nullable', 'date'],
            'beneficiaries.*.percentage' => ['required', 'numeric', 'gt:0', 'max:100'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $rows = $this->input('beneficiaries', []);

                if (! is_array($rows) || $rows === []) {
                    return;
                }

                $total = 0.0;
                foreach ($rows as $row) {
                    if (is_array($row) && is_numeric($row['percentage'] ?? null)) {
                        $total += (float) $row['percentage'];
                    }
                }

                if (round($total, 2) > 100.00) {
                    $validator->errors()->add(
                        'beneficiaries',
                        'La suma de porcentajes de los beneficiarios no puede exceder el 100% (actual: '.number_format($total, 2).'%).'
                    );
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
            'beneficiaries.*.name.required' => 'El nombre de cada beneficiario es obligatorio.',
            'beneficiaries.*.relationship.required' => 'Selecciona el parentesco de cada beneficiario.',
            'beneficiaries.*.relationship.in' => 'El parentesco seleccionado no es válido.',
            'beneficiaries.*.percentage.required' => 'Indica el porcentaje asignado a cada beneficiario.',
            'beneficiaries.*.percentage.gt' => 'El porcentaje de cada beneficiario debe ser mayor a 0.',
            'beneficiaries.*.percentage.max' => 'El porcentaje individual no puede exceder el 100%.',
        ];
    }
}
