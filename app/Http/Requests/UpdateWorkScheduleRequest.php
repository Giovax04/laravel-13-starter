<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateWorkScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('schedules.edit');
    }

    protected function prepareForValidation(): void
    {
        $rawDays = $this->input('rest_days');
        $normalizedDays = [];

        if (is_array($rawDays)) {
            foreach ($rawDays as $day) {
                if (is_numeric($day)) {
                    $intDay = (int) $day;
                    if ($intDay >= 0 && $intDay <= 6 && ! in_array($intDay, $normalizedDays, true)) {
                        $normalizedDays[] = $intDay;
                    }
                }
            }
        }

        $this->merge([
            'code' => Str::upper(trim((string) $this->input('code'))),
            'name' => trim((string) $this->input('name')),
            'rest_days' => $normalizedDays,
            'entry_time' => $this->filled('entry_time') ? trim((string) $this->input('entry_time')) : null,
            'exit_time' => $this->filled('exit_time') ? trim((string) $this->input('exit_time')) : null,
            'is_default' => (string) $this->input('is_default', '0') === '1',
            'is_active' => (string) $this->input('is_active', '1') === '1',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = Company::current()?->id ?? 0;
        /** @var WorkSchedule|null $current */
        $current = $this->route('schedule');

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('work_schedules', 'code')
                    ->where('company_id', $companyId)
                    ->ignore($current?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'rest_days' => ['required', 'array', 'min:1', 'max:6'],
            'rest_days.*' => ['integer', 'min:0', 'max:6'],
            'entry_time' => ['nullable', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'exit_time' => ['nullable', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'is_default' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Ingresa una clave para la jornada.',
            'code.regex' => 'La clave solo permite letras, números, guiones y guion bajo sin espacios.',
            'code.unique' => 'Ya existe otra jornada con esa clave en la empresa activa.',
            'name.required' => 'Ingresa el nombre descriptivo de la jornada.',
            'rest_days.required' => 'Marca al menos un día de descanso semanal.',
            'rest_days.min' => 'Marca al menos un día de descanso semanal.',
            'rest_days.max' => 'Debes dejar al menos un día laborable en la semana.',
            'entry_time.regex' => 'La hora de entrada debe tener formato HH:MM (24 hrs).',
            'exit_time.regex' => 'La hora de salida debe tener formato HH:MM (24 hrs).',
        ];
    }
}
