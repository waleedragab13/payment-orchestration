<?php

namespace App\Models;

use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'name',
        'email',
        'password',
        'is_active',
        'is_super_admin',
        'is_admin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
            'is_admin' => 'boolean',
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'user_product_access')
            ->withPivot(['assigned_by', 'status'])
            ->withTimestamps();
    }

    public function hasGlobalSuperAdminRole(): bool
    {
        if ($this->is_super_admin === true) {
            return true;
        }

        return $this->hasGlobalRole('super-admin');
    }

    public function hasGlobalRole(string $role): bool
    {
        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', self::class)
            ->where('model_has_roles.model_id', $this->getKey())
            ->where('roles.name', $role)
            ->whereNull('roles.product_id')
            ->exists();
    }

    public function canAccessProduct(int $productId): bool
    {
        return $this->hasGlobalProductAccess()
            || $this->products()->where('products.id', $productId)->wherePivot('status', 'active')->exists();
    }

    public function hasPlatformAdminAccess(): bool
    {
        return $this->hasGlobalSuperAdminRole() || $this->is_admin === true || $this->hasGlobalAdminRole();
    }

    public function hasGlobalProductAccess(): bool
    {
        return $this->hasPlatformAdminAccess()
            || $this->hasGlobalRole('security-admin')
            || $this->hasGlobalRole('operations-admin');
    }

    public function hasUserAdministrationAccess(): bool
    {
        return $this->hasPlatformAdminAccess() || $this->hasGlobalRole('security-admin');
    }

    public function hasGlobalAdminRole(): bool
    {
        if ($this->is_admin === true) {
            return true;
        }

        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', self::class)
            ->where('model_has_roles.model_id', $this->getKey())
            ->whereIn('roles.name', ['admin', 'platform-admin'])
            ->whereNull('roles.product_id')
            ->exists();
    }

    public function canManageProduct(int $productId): bool
    {
        return $this->hasProductPermission($productId, 'products.update');
    }

    public function hasProductPermission(int $productId, string $permission): bool
    {
        if ($this->hasPlatformAdminAccess()) {
            return true;
        }

        if (! $this->canAccessProduct($productId)) {
            return false;
        }

        $registrar = app(PermissionRegistrar::class);
        $previousTeam = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($productId);
        $this->unsetRelation('roles')->unsetRelation('permissions');

        try {
            return $this->can($permission)
                || ($this->hasRole('product-admin') && in_array($permission, PermissionCatalog::rolePermissions('product-admin'), true));
        } finally {
            $registrar->setPermissionsTeamId($previousTeam);
            $this->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    public function hasGlobalPermission(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->hasGlobalSuperAdminRole() || $this->hasPlatformAdminAccess()) {
            return true;
        }

        foreach (['security-admin', 'operations-admin'] as $role) {
            if ($this->hasGlobalRole($role) && in_array($permission, PermissionCatalog::rolePermissions($role), true)) {
                return true;
            }
        }

        return false;
    }

    public function isLastActiveGlobalSuperAdmin(): bool
    {
        if (! $this->is_active || ! $this->hasGlobalSuperAdminRole()) {
            return false;
        }

        $globalSuperAdminRoleIds = DB::table('roles')
            ->where('name', 'super-admin')
            ->whereNull('product_id')
            ->pluck('id');

        $activeSuperAdmins = static::query()
            ->where('is_active', true)
            ->where(function ($query) use ($globalSuperAdminRoleIds): void {
                $query->where('is_super_admin', true)
                    ->orWhereExists(function ($subQuery) use ($globalSuperAdminRoleIds): void {
                        $subQuery->selectRaw('1')
                            ->from('model_has_roles')
                            ->whereColumn('model_has_roles.model_id', 'users.id')
                            ->where('model_has_roles.model_type', self::class)
                            ->whereIn('model_has_roles.role_id', $globalSuperAdminRoleIds);
                    });
            })
            ->count();

        return $activeSuperAdmins <= 1;
    }
}
