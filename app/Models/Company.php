<?php

namespace App\Models;

use App\Enums\SystemModule;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'code',
    'legal_name',
    'trade_name',
    'tax_id',
    'email',
    'phone',
    'address',
    'currency_code',
    'timezone',
    'default_payment_method',
    'default_treasury_account_code',
    'logo_path',
    'is_active',
    'enabled_modules',
    'created_by',
    'updated_by',
])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    public const CACHE_KEY = 'companies.active_list';

    protected static function booted(): void
    {
        static::saved(static function (): void {
            static::flushCache();
        });

        static::deleted(static function (): void {
            static::flushCache();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'enabled_modules' => 'array',
        ];
    }

    /**
     * Catálogo estándar de formas de pago ERP (usado en selectores nativos compatibles con móvil y escritorio).
     *
     * @return array<string, string>
     */
    public static function paymentMethods(): array
    {
        return [
            'Transferencia' => 'Transferencia electrónica',
            'Efectivo' => 'Efectivo',
            'Cheque' => 'Cheque nominativo',
            'Tarjeta de crédito' => 'Tarjeta de crédito',
            'Tarjeta de débito' => 'Tarjeta de débito',
            'Monedero electrónico' => 'Monedero electrónico',
            'Por definir' => 'Por definir',
        ];
    }

    /**
     * Catálogo de monedas base soportadas.
     *
     * @return array<string, string>
     */
    public static function currencies(): array
    {
        return [
            'MXN' => 'MXN — Peso mexicano',
            'USD' => 'USD — Dólar estadounidense',
            'EUR' => 'EUR — Euro',
        ];
    }

    /**
     * Catálogo de zonas horarias habituales para operación en México y UTC.
     *
     * @return array<string, string>
     */
    public static function timezones(): array
    {
        return [
            'America/Mexico_City' => 'America/Mexico_City (Centro)',
            'America/Cancun' => 'America/Cancun (Sureste)',
            'America/Merida' => 'America/Merida (Yucatán)',
            'America/Monterrey' => 'America/Monterrey (Noreste)',
            'America/Mazatlan' => 'America/Mazatlan (Pacífico)',
            'America/Chihuahua' => 'America/Chihuahua (Norte)',
            'America/Tijuana' => 'America/Tijuana (Noroeste)',
            'UTC' => 'UTC',
        ];
    }

    /**
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * @return HasMany<Department, $this>
     */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /**
     * @return HasMany<Employee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * @return HasMany<ApprovalRequest, $this>
     */
    public function approvalRequests(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class);
    }

    /**
     * @return HasMany<Holiday, $this>
     */
    public function holidays(): HasMany
    {
        return $this->hasMany(Holiday::class);
    }

    /**
     * @return HasMany<VacationBalance, $this>
     */
    public function vacationBalances(): HasMany
    {
        return $this->hasMany(VacationBalance::class);
    }

    /**
     * @return HasMany<LeaveRequest, $this>
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * @return HasMany<WorkSchedule, $this>
     */
    public function workSchedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class);
    }

    /**
     * @return HasMany<DocumentSeries, $this>
     */
    public function documentSeries(): HasMany
    {
        return $this->hasMany(DocumentSeries::class);
    }

    /**
     * @return HasMany<Announcement, $this>
     */
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * URL pública del logotipo de la empresa (adaptada automáticamente al host y puerto de la petición actual).
     */
    public function logoUrl(): ?string
    {
        if ($this->logo_path === null || trim($this->logo_path) === '') {
            return null;
        }

        return asset('storage/'.ltrim($this->logo_path, '/'));
    }

    /**
     * Devuelve el logotipo codificado en Base64 Data URI para incrustación directa y segura en DomPDF.
     */
    public function logoDataUri(): ?string
    {
        if ($this->logo_path === null || trim($this->logo_path) === '') {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($this->logo_path)) {
            return null;
        }

        $contents = $disk->get($this->logo_path);
        $extension = strtolower(pathinfo($this->logo_path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    /**
     * Obtiene la empresa activa en el contexto actual (sesión o primera empresa activa).
     */
    public static function current(): ?self
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (! $cached instanceof Collection) {
            $cached = static::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->get();

            if ($cached->isNotEmpty()) {
                Cache::forever(self::CACHE_KEY, $cached);
            }
        }

        if ($cached->isEmpty()) {
            return null;
        }

        $sessionCompanyId = session('active_company_id');

        if ($sessionCompanyId !== null) {
            $matched = $cached->firstWhere('id', (int) $sessionCompanyId);

            if ($matched instanceof self) {
                return $matched;
            }
        }

        return $cached->first();
    }

    /**
     * Crea la empresa base inicial solo si la tabla aún no tiene registros (usado por CompanySeeder).
     */
    public static function ensureDefault(): self
    {
        $existing = static::query()->orderBy('id')->first();

        if ($existing !== null) {
            return $existing;
        }

        $appName = trim((string) config('app.name', 'Empresa Principal'));

        return static::create([
            'code' => 'EMP01',
            'legal_name' => $appName !== '' ? $appName.' S.A. de C.V.' : 'Empresa Principal S.A. de C.V.',
            'trade_name' => $appName !== '' ? $appName : 'Empresa Principal',
            'currency_code' => 'MXN',
            'timezone' => 'America/Mexico_City',
            'is_active' => true,
            'enabled_modules' => SystemModule::defaultEnabledMap(),
        ]);
    }

    /**
     * Devuelve el mapa completo de módulos normalizado a booleanos.
     *
     * @return array<string, bool>
     */
    public function normalizedModules(): array
    {
        $raw = is_array($this->enabled_modules) ? $this->enabled_modules : [];
        $defaults = SystemModule::defaultEnabledMap();
        $normalized = [];

        foreach (SystemModule::cases() as $module) {
            $key = $module->value;
            $normalized[$key] = array_key_exists($key, $raw)
                ? (bool) $raw[$key]
                : ($defaults[$key] ?? false);
        }

        return $normalized;
    }

    public function activeModulesCount(): int
    {
        return count(array_filter($this->normalizedModules()));
    }

    public function isModuleEnabled(SystemModule|string $module): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $key = $module instanceof SystemModule ? $module->value : trim($module);

        if (SystemModule::tryFrom($key) === null) {
            return false;
        }

        $raw = is_array($this->enabled_modules) ? $this->enabled_modules : [];

        return (bool) ($raw[$key] ?? false);
    }

    public static function isModuleActive(SystemModule|string $module): bool
    {
        return static::current()?->isModuleEnabled($module) ?? false;
    }
}
