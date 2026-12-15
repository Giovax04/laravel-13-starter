<?php

namespace App\Http\Requests;

use App\Models\ApprovalRequest;
use App\Support\PrivilegeGuard;
use Illuminate\Foundation\Http\FormRequest;

class CancelApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $approval = $this->route('approval');

        if (! $approval instanceof ApprovalRequest) {
            return false;
        }

        if ($actor->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)) {
            return true;
        }

        if ((int) $approval->requested_by === $actor->id) {
            return true;
        }

        return $actor->can('approvals.cancel') && $approval->actorHasScopeAccess($actor);
    }

    protected function prepareForValidation(): void
    {
        $notes = trim((string) $this->input('decision_notes'));

        $this->merge([
            'decision_notes' => $notes !== '' ? $notes : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision_notes.max' => 'El motivo de cancelación no debe exceder 500 caracteres.',
        ];
    }
}
