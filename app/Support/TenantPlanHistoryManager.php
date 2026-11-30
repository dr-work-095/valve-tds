<?php

namespace App\Support;

use App\Enums\TenantPlan;
use App\Enums\TenantPlanHistoryAction;
use App\Models\Admin;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class TenantPlanHistoryManager
{
    public function recordInitialAssignment(Tenant $tenant, TenantPlan $plan, string $price, Admin $actor): void
    {
        $tenant->planHistories()->create([
            'plan' => $plan->value,
            'price' => $this->normalizePrice($price),
            'currency' => 'INR',
            'effective_from' => now(),
            'action' => TenantPlanHistoryAction::Assigned,
            'action_by_admin_id' => $actor->getKey(),
            'action_by_name' => $actor->name,
        ]);
    }

    public function changePlan(Tenant $tenant, TenantPlan $plan, string $price, Admin $actor): bool
    {
        return DB::connection('central')->transaction(function () use ($tenant, $plan, $price, $actor): bool {
            $lockedTenant = Tenant::on('central')->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();
            $effectiveAt = now();
            $currentHistory = $lockedTenant->planHistories()
                ->whereNull('effective_to')
                ->lockForUpdate()
                ->first();

            if ($currentHistory === null) {
                $currentHistory = $lockedTenant->planHistories()->create([
                    'plan' => $lockedTenant->plan,
                    'price' => null,
                    'currency' => 'INR',
                    'effective_from' => $lockedTenant->created_at ?? $effectiveAt,
                    'action' => TenantPlanHistoryAction::LegacyImport,
                    'action_by_admin_id' => null,
                    'action_by_name' => 'Historical record imported',
                ]);
            }

            $newPrice = $this->normalizePrice($price);

            if (
                $currentHistory->plan === $plan->value
                && $currentHistory->price === $newPrice
            ) {
                return false;
            }

            $currentHistory->effective_to = $effectiveAt;
            $currentHistory->save();

            $lockedTenant->plan = $plan->value;
            $lockedTenant->save();

            $lockedTenant->planHistories()->create([
                'plan' => $plan->value,
                'price' => $newPrice,
                'currency' => 'INR',
                'effective_from' => $effectiveAt,
                'action' => TenantPlanHistoryAction::Changed,
                'action_by_admin_id' => $actor->getKey(),
                'action_by_name' => $actor->name,
            ]);

            return true;
        });
    }

    private function normalizePrice(string $price): string
    {
        return number_format((float) $price, 2, '.', '');
    }
}
