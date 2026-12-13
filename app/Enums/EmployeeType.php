<?php

namespace App\Enums;

enum EmployeeType: string
{
    case Empleado = 'empleado';
    case Aspirante = 'aspirante';

    public function label(): string
    {
        return match ($this) {
            self::Empleado => 'Empleado',
            self::Aspirante => 'Aspirante',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Empleado => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300',
            self::Aspirante => 'bg-purple-100 text-purple-800 dark:bg-purple-500/15 dark:text-purple-300',
        };
    }
}
