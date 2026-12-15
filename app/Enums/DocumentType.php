<?php

namespace App\Enums;

enum DocumentType: string
{
    case Approvals = 'approvals';
    case Leaves = 'leaves';

    public function label(): string
    {
        return match ($this) {
            self::Approvals => 'Autorizaciones Internas Generales',
            self::Leaves => 'Solicitudes de Vacaciones y Permisos',
        };
    }

    public function defaultPrefix(): string
    {
        return match ($this) {
            self::Approvals => 'APR',
            self::Leaves => 'VAC',
        };
    }
}
