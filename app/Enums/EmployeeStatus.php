<?php

namespace App\Enums;

enum EmployeeStatus: string
{
    case Activo = 'activo';
    case Inactivo = 'inactivo';
    case Baja = 'baja';

    public function label(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Inactivo => 'Inactivo',
            self::Baja => 'Baja',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Activo => 'bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300',
            self::Inactivo => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-500/15 dark:text-yellow-300',
            self::Baja => 'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300',
        };
    }
}
