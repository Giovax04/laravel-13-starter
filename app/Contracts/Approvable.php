<?php

namespace App\Contracts;

use App\Models\ApprovalRequest;

interface Approvable
{
    /**
     * Sincroniza el modelo origen cuando la solicitud es aprobada.
     */
    public function onApprovalApproved(ApprovalRequest $approvalRequest): void;

    /**
     * Sincroniza el modelo origen cuando la solicitud es rechazada.
     */
    public function onApprovalRejected(ApprovalRequest $approvalRequest): void;

    /**
     * Sincroniza el modelo origen cuando la solicitud pendiente es cancelada.
     */
    public function onApprovalCancelled(ApprovalRequest $approvalRequest): void;
}
