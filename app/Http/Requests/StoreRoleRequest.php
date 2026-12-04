<?php

namespace App\Http\Requests;

use App\Support\PrivilegeGuard;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('roles.create');
    }

    protected function prepareForValidation(): void
    {
        $merged = [
            'name' => trim((string) $this->input('name')),
        ];

        if (is_array($this->input('permissions'))) {
            $merged['permissions'] = PrivilegeGuard::withModuleViewPermissions($this->input('permissions'));
        }

        $this->merge($merged);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (PrivilegeGuard::isSuperAdminRoleName((string) $value)) {
                        $fail('El nombre de rol SuperAdmin está reservado por el sistema.');
                    }
                },
                Rule::unique('roles', 'name')->where('guard_name', 'web'),
            ],
            'permissions' => [
                'nullable',
                'array',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_array($value) && ! PrivilegeGuard::covers($this->user(), $value)) {
                        $fail('No puedes otorgar permisos que tú mismo no posees.');
                    }
                },
            ],
            'permissions.*' => [
                'string',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Ya existe un rol registrado con ese nombre.',
        ];
    }
}
