<?php

namespace App\Enums;

enum VacationMovementType: string
{
    case Inicializacion = 'inicializacion';
    case RecalculoAntiguedad = 'recalculo_antiguedad';
    case AjusteManual = 'ajuste_manual';
    case ReservaSolicitud = 'reserva_solicitud';
    case ConsumoAprobado = 'consumo_aprobado';
    case Liberacion = 'liberacion';

    public function label(): string
    {
        return match ($this) {
            self::Inicializacion => 'Apertura de periodo LFT',
            self::RecalculoAntiguedad => 'Recálculo por antigüedad',
            self::AjusteManual => 'Ajuste manual de saldo',
            self::ReservaSolicitud => 'Reserva en solicitud',
            self::ConsumoAprobado => 'Descuento aprobado',
            self::Liberacion => 'Devolución de días',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Inicializacion => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300',
            self::RecalculoAntiguedad => 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300',
            self::AjusteManual => 'bg-purple-100 text-purple-800 dark:bg-purple-500/15 dark:text-purple-300',
            self::ReservaSolicitud => 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
            self::ConsumoAprobado => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
            self::Liberacion => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        };
    }
}
