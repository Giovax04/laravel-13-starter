<?php

namespace App\Http\Requests;

use App\Enums\SystemModule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyModulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('companies.modules');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'modules' => ['nullable', 'array'],
            'modules.*' => ['string', Rule::in(SystemModule::keys())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'modules.*.in' => 'Uno de los módulos seleccionados no es válido.',
        ];
    }
}
