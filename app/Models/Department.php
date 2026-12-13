<?php

namespace App\Models;

use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id',
    'branch_id',
    'code',
    'name',
    'description',
    'is_active',
    'created_by',
    'updated_by',
])]
class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return HasMany<Employee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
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

    /**
     * Registra departamentos base iniciales solo cuando la empresa aún no tiene ninguno.
     */
    public static function ensureDefaultsFor(Company $company): void
    {
        if (static::query()->where('company_id', $company->id)->exists()) {
            return;
        }

        $defaults = [
            ['code' => 'ADM', 'name' => 'Administración', 'description' => 'Dirección, finanzas y administración general.'],
            ['code' => 'OPER', 'name' => 'Operaciones', 'description' => 'Operación diaria, logística y atención.'],
            ['code' => 'RH', 'name' => 'Capital Humano', 'description' => 'Gestión de personal, reclutamiento y nómina.'],
        ];

        foreach ($defaults as $item) {
            static::create([
                'company_id' => $company->id,
                'branch_id' => null,
                'code' => $item['code'],
                'name' => $item['name'],
                'description' => $item['description'],
                'is_active' => true,
            ]);
        }
    }
}
