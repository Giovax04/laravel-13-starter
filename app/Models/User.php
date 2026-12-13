<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserStatus;
use App\Notifications\ResetPasswordQueued;
use App\Support\PrivilegeGuard;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use SensitiveParameter;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'email', 'password', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
        ];
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Activo;
    }

    /**
     * @return BelongsToMany<Branch, $this>
     */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class)
            ->withPivot('is_default')
            ->withTimestamps();
    }

    /**
     * @return HasOne<Employee, $this>
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * Devuelve las sucursales activas (de empresas activas) a las que el usuario puede acceder.
     * El rol SuperAdmin tiene acceso automático a todas las sucursales activas.
     *
     * @return Collection<int, Branch>
     */
    public function accessibleBranches(): Collection
    {
        if ($this->hasRole(PrivilegeGuard::SUPERADMIN_ROLE)) {
            return Branch::query()
                ->with('company')
                ->where('is_active', true)
                ->whereHas('company', static function ($query): void {
                    $query->where('is_active', true);
                })
                ->orderBy('company_id')
                ->orderByDesc('is_main')
                ->orderBy('name')
                ->get();
        }

        return $this->branches()
            ->with('company')
            ->where('branches.is_active', true)
            ->whereHas('company', static function ($query): void {
                $query->where('is_active', true);
            })
            ->orderByDesc('branch_user.is_default')
            ->orderBy('branches.company_id')
            ->orderByDesc('branches.is_main')
            ->orderBy('branches.name')
            ->get();
    }

    public function canAccessBranch(Branch|int $branch): bool
    {
        $branchId = $branch instanceof Branch ? $branch->id : $branch;

        return $this->accessibleBranches()->contains('id', $branchId);
    }

    /**
     * Envía la notificación de restablecimiento de contraseña mediante la cola.
     */
    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordQueued((string) $token));
    }
}
