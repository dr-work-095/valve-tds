<?php

namespace App\Models;

use App\Enums\TenantSubscriptionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tenant_id',
    'plan_id',
    'plan_code',
    'plan_name',
    'price',
    'currency',
    'interval_unit',
    'interval_count',
    'is_trial',
    'status',
    'started_at',
    'period_starts_at',
    'period_ends_at',
    'trial_ends_at',
    'ended_at',
    'action_by_admin_id',
    'action_by_name',
    'active_users_limit',
    'active_valve_models_limit',
    'monthly_pdfs_limit',
])]
class TenantSubscription extends Model
{
    protected $connection = 'central';

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'interval_count' => 'integer',
            'is_trial' => 'boolean',
            'status' => TenantSubscriptionStatus::class,
            'started_at' => 'immutable_datetime',
            'period_starts_at' => 'immutable_datetime',
            'period_ends_at' => 'immutable_datetime',
            'trial_ends_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'active_users_limit' => 'integer',
            'active_valve_models_limit' => 'integer',
            'monthly_pdfs_limit' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function actionBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'action_by_admin_id')->withTrashed();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TenantPlanHistory::class);
    }

    public function intervalLabel(): ?string
    {
        if ($this->interval_unit === null || $this->interval_count === null) {
            return null;
        }

        return $this->interval_count.' '.($this->interval_count === 1
            ? $this->interval_unit
            : $this->interval_unit.'s');
    }
}
