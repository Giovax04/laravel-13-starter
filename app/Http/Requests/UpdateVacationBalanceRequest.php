<?php

namespace App\Http\Requests;

use App\Models\VacationBalance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateVacationBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('leaves.adjust_balance');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'adjustment_days' => $this->input('adjustment_days', 0),
            'notes' => trim((string) $this->input('notes')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'adjustment_days' => ['required', 'numeric', 'min:-30', 'max:60'],
            'notes' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var VacationBalance|null $balance */
                $balance = $this->route('balance');

                if (! $balance instanceof VacationBalance) {
                    return;
                }

                $newGranted = round((float) $balance->entitled_days + (float) $this->input('adjustment_days'), 2);
                $committed = round((float) $balance->taken_days + (float) $balance->pending_days, 2);

                if ($newGranted < $committed) {
                    $validator->errors()->add(
                        'adjustment_days',
                        sprintf(
                            'El total otorgado (%s días) no puede ser menor a los días ya tomados o en aprobación (%s días).',
                            number_format($newGranted, 2),
                            number_format($committed, 2)
                        )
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
            'adjustment_days.required' => 'Indica los días de ajuste (usa 0 para dejar solo los días de ley).',
            'adjustment_days.numeric' => 'El ajuste de días debe ser un valor numérico.',
            'adjustment_days.min' => 'El descuento por ajuste no puede ser menor a -30 días.',
            'adjustment_days.max' => 'El ajuste positivo no debe exceder 60 días.',
            'notes.required' => 'Es obligatorio registrar el motivo del ajuste para la bitácora de auditoría.',
            'notes.min' => 'Describe el motivo del ajuste con al menos 5 caracteres.',
            'notes.max' => 'El motivo no debe exceder 255 caracteres.',
        ];
    }
}
