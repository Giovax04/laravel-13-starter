<?php

namespace App\Http\Requests;

use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\User;
use App\Support\PrivilegeGuard;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('approvals.create');
    }

    protected function prepareForValidation(): void
    {
        $summary = trim((string) $this->input('summary'));

        $this->merge([
            'title' => trim((string) $this->input('title')),
            'summary' => $summary !== '' ? $summary : null,
            'branch_id' => $this->filled('branch_id') ? (int) $this->input('branch_id') : null,
            'employee_id' => $this->filled('employee_id') ? (int) $this->input('employee_id') : null,
            'assigned_to' => $this->filled('assigned_to') ? (int) $this->input('assigned_to') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = Company::current()?->id ?? 0;
        $actor = $this->user();

        return [
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:1500'],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('company_id', $companyId),
                function (string $attribute, mixed $value, Closure $fail) use ($actor): void {
                    if (
                        $value !== null
                        && ! $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)
                        && $actor->branches()->exists()
                        && ! $actor->canAccessBranch((int) $value)
                    ) {
                        $fail('No tienes acceso a la sucursal seleccionada.');
                    }
                },
            ],
            'employee_id' => [
                'nullable',
                'integer',
                Rule::exists('employees', 'id')->where('company_id', $companyId),
            ],
            'assigned_to' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($actor): void {
                    if ($value === null) {
                        return;
                    }

                    $target = User::query()->find((int) $value);

                    if (! $target instanceof User || $target->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)) {
                        $fail('El aprobador seleccionado no es válido.');

                        return;
                    }

                    if ($target->status !== UserStatus::Activo) {
                        $fail('El aprobador seleccionado no se encuentra activo.');

                        return;
                    }

                    if ($target->id === $actor->id && ! $actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)) {
                        $fail('No puedes asignarte a ti mismo como aprobador de tu propia solicitud.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Indica el asunto o título de la solicitud.',
            'title.max' => 'El asunto no debe exceder 160 caracteres.',
            'summary.max' => 'El detalle o justificación no debe exceder 1500 caracteres.',
            'branch_id.exists' => 'La sucursal seleccionada no pertenece a la empresa activa.',
            'employee_id.exists' => 'El colaborador seleccionado no pertenece a la empresa activa.',
        ];
    }
}
