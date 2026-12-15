<?php

namespace App\Http\Requests;

use App\Models\ApprovalRequest;
use App\Support\PrivilegeGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideApprovalRequest extends FormRequest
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

        if (! $actor->can('approvals.approve')) {
            return false;
        }

        if ((int) $approval->requested_by === $actor->id) {
            return false;
        }

        $approval->loadMissing('employee');

        if ($approval->employee !== null && $approval->employee->user_id !== null && (int) $approval->employee->user_id === $actor->id) {
            return false;
        }

        return $approval->actorHasScopeAccess($actor);
    }

    protected function prepareForValidation(): void
    {
        $notes = trim((string) $this->input('decision_notes'));

        $this->merge([
            'decision' => trim((string) $this->input('decision')),
            'decision_notes' => $notes !== '' ? $notes : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isReject = $this->input('decision') === 'reject';

        return [
            'decision' => ['required', 'string', Rule::in(['approve', 'reject'])],
            'decision_notes' => $isReject
                ? ['required', 'string', 'min:3', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Selecciona si deseas aprobar o rechazar la solicitud.',
            'decision.in' => 'La acción seleccionada no es válida.',
            'decision_notes.required' => 'Debes indicar el motivo cuando rechazas una solicitud.',
            'decision_notes.min' => 'El motivo del rechazo debe tener al menos 3 caracteres.',
            'decision_notes.max' => 'Los comentarios no deben exceder 500 caracteres.',
        ];
    }
}
