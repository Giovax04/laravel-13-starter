<?php

namespace App\Enums;

enum LeaveType: string
{
    case Vacaciones = 'vacaciones';
    case PermisoConGoce = 'permiso_con_goce';
    case PermisoSinGoce = 'permiso_sin_goce';

    public function label(): string
    {
        return match ($this) {
            self::Vacaciones => 'Vacaciones',
            self::PermisoConGoce => 'Permiso con goce de sueldo',
            self::PermisoSinGoce => 'Permiso sin goce de sueldo',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Vacaciones => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300',
            self::PermisoConGoce => 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300',
            self::PermisoSinGoce => 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
        };
    }

    public function deductsVacation(): bool
    {
        return $this === self::Vacaciones;
    }
}
