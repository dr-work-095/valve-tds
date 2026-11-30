<?php

namespace App\Models;

use App\Enums\TenantPlanHistoryAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'plan',
    'price',
    'currency',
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
            'effective_from' => 'immutable_datetime',
            'effective_to' => 'immutable_datetime',
            'action' => TenantPlanHistoryAction::class,
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function actionBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'action_by_admin_id')->withTrashed();
    }
}
