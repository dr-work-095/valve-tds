<?php

namespace App\Models;

use App\Enums\AdminRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class Admin extends Authenticatable
{
    use SoftDeletes;

    protected $attributes = [
        'is_active' => true,
        'role' => 'admin',
    ];

    protected $connection = 'central';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'role' => AdminRole::class,
        ];
    }

    public function createdTenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'created_by_admin_id');
    }

    public function planHistoryActions(): HasMany
    {
        return $this->hasMany(TenantPlanHistory::class, 'action_by_admin_id');
    }

    public function tenantSubscriptionActions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class, 'action_by_admin_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === AdminRole::Admin;
    }
}
