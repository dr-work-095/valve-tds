<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name',
    'description',
    'amount',
    'currency',
    'interval_unit',
    'interval_count',
    'is_trial',
    'active_users_limit',
    'active_valve_models_limit',
    'monthly_pdfs_limit',
    'is_active',
    'sort_order',
])]
class Plan extends Model
{
    protected $connection = 'central';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'interval_count' => 'integer',
            'is_trial' => 'boolean',
            'active_users_limit' => 'integer',
            'active_valve_models_limit' => 'integer',
            'monthly_pdfs_limit' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function tenantSubscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TenantPlanHistory::class);
    }

    public function intervalLabel(): string
    {
        $unit = $this->interval_unit;

        return $this->interval_count.' '.($this->interval_count === 1 ? $unit : $unit.'s');
    }
}
