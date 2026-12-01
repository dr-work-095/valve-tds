<?php

namespace App\Models;

use App\Enums\TenantPlanHistoryAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'tenant_subscription_id',
    'plan_id',
    'plan',
    'plan_name',
    'price',
    'currency',
    'interval_unit',
    'interval_count',
    'period_starts_at',
    'period_ends_at',
    'effective_from',
    'effective_to',
    'action',
    'action_by_admin_id',
    'action_by_name',
])]
class TenantPlanHistory extends Model
{
    protected $connection = 'central';

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'interval_count' => 'integer',
            'period_starts_at' => 'immutable_datetime',
            'period_ends_at' => 'immutable_datetime',
            'effective_from' => 'immutable_datetime',
            'effective_to' => 'immutable_datetime',
            'action' => TenantPlanHistoryAction::class,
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

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(TenantSubscription::class, 'tenant_subscription_id');
    }

    public function actionBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'action_by_admin_id')->withTrashed();
    }
}
