<?php

namespace App\Enums;

enum SystemModule: string
{
    case Hr = 'hr';
    case Commercial = 'commercial';
    case Treasury = 'treasury';
    case ErpSync = 'erp_sync';

    public function label(): string
    {
        return match ($this) {
            self::Hr => 'Capital Humano e Intranet',
            self::Commercial => 'Comercial, Catálogo y POS',
            self::Treasury => 'Tesorería, Compras y Gastos',
            self::ErpSync => 'Conector Empresarial ERP',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Hr => 'Control de vacaciones, solicitudes de permisos, flujo de aprobaciones y comunicados internos.',
            self::Commercial => 'Catálogo de artículos y servicios, listas de precios, Kardex de inventario, clientes y punto de venta.',
            self::Treasury => 'Cuentas financieras (caja, banco, terminal), turnos y arqueos, compras a proveedores y gastos.',
            self::ErpSync => 'Sincronización asíncrona (Transactional Outbox) y mapeo de claves con sistemas ERP externos.',
        };
    }

    public function milestone(): string
    {
        return match ($this) {
            self::Hr => 'v1.3.0',
            self::Commercial => 'v1.4.0',
            self::Treasury => 'v1.5.0',
            self::ErpSync => 'v1.6.0',
        };
    }

    /**
     * Estado inicial de módulos para una instalación nueva.
     *
     * @return array<string, bool>
     */
    public static function defaultEnabledMap(): array
    {
        return [
            self::Hr->value => true,
            self::Commercial->value => false,
            self::Treasury->value => false,
            self::ErpSync->value => false,
        ];
    }

    /**
     * Lista plana de claves válidas.
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_map(
            static fn (self $module): string => $module->value,
            self::cases(),
        );
    }
}
