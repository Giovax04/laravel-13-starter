<?php

namespace App\Enums;

enum AnnouncementLevel: string
{
    case Informativo = 'informativo';
    case Importante = 'importante';
    case Urgente = 'urgente';

    public function label(): string
    {
        return match ($this) {
            self::Informativo => 'Informativo',
            self::Importante => 'Importante',
            self::Urgente => 'Urgente',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Informativo => 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300',
            self::Importante => 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
            self::Urgente => 'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300',
        };
    }
}
