<?php

namespace App\Http\Requests;

use App\Enums\AnnouncementLevel;
use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('announcements.create');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title')),
            'body' => trim((string) $this->input('body')),
            'level' => trim((string) $this->input('level', AnnouncementLevel::Informativo->value)),
            'branch_id' => $this->filled('branch_id') ? (int) $this->input('branch_id') : null,
            'published_at' => trim((string) $this->input('published_at')),
            'expires_at' => $this->filled('expires_at') ? trim((string) $this->input('expires_at')) : null,
            'is_pinned' => (string) $this->input('is_pinned', '0') === '1',
            'is_active' => (string) $this->input('is_active', '1') === '1',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = Company::current()?->id ?? 0;

        return [
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:4000'],
            'level' => ['required', 'string', Rule::enum(AnnouncementLevel::class)],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('company_id', $companyId),
            ],
            'published_at' => ['required', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:published_at'],
            'is_pinned' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Ingresa el título del comunicado.',
            'title.max' => 'El título no debe exceder 160 caracteres.',
            'body.required' => 'Escribe el contenido del comunicado.',
            'body.max' => 'El contenido no debe exceder 4000 caracteres.',
            'branch_id.exists' => 'La sucursal seleccionada no pertenece a la empresa activa.',
            'published_at.required' => 'Indica la fecha de publicación.',
            'expires_at.after_or_equal' => 'La fecha de vencimiento debe ser igual o posterior a la fecha de publicación.',
        ];
    }
}
