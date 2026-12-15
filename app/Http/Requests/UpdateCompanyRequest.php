<?php

namespace App\Http\Requests;

use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('companies.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::upper(trim((string) $this->input('code'))),
            'legal_name' => trim((string) $this->input('legal_name')),
            'trade_name' => trim((string) $this->input('trade_name')),
            'tax_id' => $this->filled('tax_id') ? Str::upper(trim((string) $this->input('tax_id'))) : null,
            'email' => $this->filled('email') ? Str::lower(trim((string) $this->input('email'))) : null,
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'address' => $this->filled('address') ? trim((string) $this->input('address')) : null,
            'currency_code' => Str::upper(trim((string) $this->input('currency_code', 'MXN'))),
            'timezone' => trim((string) $this->input('timezone', 'America/Mexico_City')),
            'default_payment_method' => $this->filled('default_payment_method')
                ? trim((string) $this->input('default_payment_method'))
                : null,
            'default_treasury_account_code' => $this->filled('default_treasury_account_code')
                ? Str::upper(trim((string) $this->input('default_treasury_account_code')))
                : null,
            'is_active' => $this->boolean('is_active', true),
            'remove_logo' => $this->boolean('remove_logo', false),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Company|null $company */
        $company = $this->route('company');

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('companies', 'code')->ignore($company?->id),
            ],
            'legal_name' => ['required', 'string', 'max:180'],
            'trade_name' => ['required', 'string', 'max:150'],
            'tax_id' => [
                'nullable',
                'string',
                'min:12',
                'max:13',
                'regex:/^[A-Z&Ñ]{3,4}[0-9]{6}[A-Z0-9]{3}$/u',
            ],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'currency_code' => ['required', 'string', Rule::in(array_keys(Company::currencies()))],
            'timezone' => ['required', 'string', 'timezone:all', 'max:60'],
            'default_payment_method' => ['nullable', 'string', Rule::in(array_keys(Company::paymentMethods()))],
            'default_treasury_account_code' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
            ],
            'logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_logo' => ['nullable', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'La clave ERP de la empresa es obligatoria.',
            'code.max' => 'La clave ERP no debe exceder los 20 caracteres.',
            'code.regex' => 'La clave ERP solo permite letras, números, guiones y guion bajo sin espacios.',
            'code.unique' => 'Ya existe otra empresa registrada con esa clave ERP.',
            'legal_name.required' => 'La razón social es obligatoria.',
            'trade_name.required' => 'El nombre comercial es obligatorio.',
            'tax_id.min' => 'El RFC debe tener entre 12 y 13 caracteres.',
            'tax_id.max' => 'El RFC debe tener entre 12 y 13 caracteres.',
            'tax_id.regex' => 'El formato del RFC no es válido.',
            'currency_code.in' => 'La moneda seleccionada no es válida.',
            'timezone.timezone' => 'La zona horaria seleccionada no es válida.',
            'default_payment_method.in' => 'La forma de pago seleccionada no es válida.',
            'default_treasury_account_code.regex' => 'La clave CtaDinero solo permite letras, números, guiones y guion bajo sin espacios.',
            'logo.image' => 'El logotipo debe ser un archivo de imagen válido.',
            'logo.mimes' => 'El logotipo debe estar en formato PNG, JPG o WEBP.',
            'logo.max' => 'El logotipo no debe superar los 5 MB.',
        ];
    }
}
