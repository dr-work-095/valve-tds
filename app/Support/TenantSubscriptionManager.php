<?php

namespace App\Support;

use App\Enums\TenantPlanHistoryAction;
use App\Enums\TenantSubscriptionStatus;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantPlanHistory;
use App\Models\TenantSubscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class TenantSubscriptionManager
{
    public function assignPlan(Tenant $tenant, Plan $plan, Admin $actor): bool
    {
        return DB::connection('central')->transaction(function () use ($tenant, $plan, $actor): bool {
            $lockedTenant = Tenant::on('central')->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();
            $selectedPlan = Plan::on('central')->whereKey($plan->getKey())->lockForUpdate()->firstOrFail();

            if (! $selectedPlan->is_active) {
                throw ValidationException::withMessages([
                    'plan_id' => 'The selected plan is inactive and cannot be assigned.',
                ]);
            }

            $subscription = TenantSubscription::on('central')
                ->where('tenant_id', $lockedTenant->getKey())
                ->lockForUpdate()
                ->first();
            $now = CarbonImmutable::now();

            if (
                $subscription !== null
                && $this->matchesPlan($subscription, $selectedPlan)
                && in_array($subscription->status, [
                    TenantSubscriptionStatus::Active,
                    TenantSubscriptionStatus::Trialing,
                ], true)
                && ($subscription->period_ends_at === null || $subscription->period_ends_at->isAfter($now))
            ) {
                return false;
            }

            $periodEnd = $this->periodEnd($now, $selectedPlan->interval_unit, $selectedPlan->interval_count);
            $status = $selectedPlan->is_trial
                ? TenantSubscriptionStatus::Trialing
                : TenantSubscriptionStatus::Active;
            $currentHistory = $this->openHistory($lockedTenant, $subscription, $now);
            $effectiveTo = $subscription?->period_ends_at?->isBefore($now)
                ? $subscription->period_ends_at
                : $now;

            if ($currentHistory !== null) {
                $currentHistory->effective_to = $effectiveTo;
                $currentHistory->save();
            }

            $attributes = [
                'plan_id' => $selectedPlan->getKey(),
                'plan_code' => $selectedPlan->code,
                'plan_name' => $selectedPlan->name,
                'price' => $selectedPlan->amount,
                'currency' => $selectedPlan->currency,
                'interval_unit' => $selectedPlan->interval_unit,
                'interval_count' => $selectedPlan->interval_count,
                'is_trial' => $selectedPlan->is_trial,
                'status' => $status,
                'started_at' => $now,
                'period_starts_at' => $now,
                'period_ends_at' => $periodEnd,
                'trial_ends_at' => $selectedPlan->is_trial ? $periodEnd : null,
                'ended_at' => null,
                'action_by_admin_id' => $actor->getKey(),
                'action_by_name' => $actor->name,
                'active_users_limit' => $selectedPlan->active_users_limit,
                'active_valve_models_limit' => $selectedPlan->active_valve_models_limit,
                'monthly_pdfs_limit' => $selectedPlan->monthly_pdfs_limit,
            ];

            if ($subscription === null) {
                $subscription = new TenantSubscription(['tenant_id' => $lockedTenant->getKey()]);
            }

            $subscription->fill($attributes);
            $subscription->save();

            $this->recordHistory(
                $lockedTenant,
                $subscription,
                $selectedPlan,
                $now,
                $periodEnd,
                $subscription->wasRecentlyCreated
                    ? TenantPlanHistoryAction::Assigned
                    : TenantPlanHistoryAction::Changed,
                $actor,
            );

            return true;
        });
    }

    public function renew(Tenant $tenant, Admin $actor): bool
    {
        return DB::connection('central')->transaction(function () use ($tenant, $actor): bool {
            $lockedTenant = Tenant::on('central')->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();
            $subscription = TenantSubscription::on('central')
                ->where('tenant_id', $lockedTenant->getKey())
                ->lockForUpdate()
                ->first();

            if ($subscription === null) {
                throw ValidationException::withMessages([
                    'subscription' => 'Assign a plan before renewing this tenant.',
                ]);
            }

            if ($subscription->interval_unit === null || $subscription->interval_count === null) {
                throw ValidationException::withMessages([
                    'subscription' => 'This legacy subscription has no recorded interval. Assign a catalog plan before renewing it.',
                ]);
            }

            $now = CarbonImmutable::now();
            $oldPeriodEnd = $subscription->period_ends_at;
            $periodStart = $oldPeriodEnd !== null && $oldPeriodEnd->isAfter($now)
                ? $oldPeriodEnd
                : $now;
            $periodEnd = $this->periodEnd($periodStart, $subscription->interval_unit, $subscription->interval_count);
            $currentHistory = $this->openHistory($lockedTenant, $subscription, $now);

            if ($currentHistory !== null) {
                $currentHistory->effective_to = $oldPeriodEnd !== null && $oldPeriodEnd->isBefore($now)
                    ? $oldPeriodEnd
                    : $periodStart;
                $currentHistory->save();
            }

            $subscription->fill([
                'status' => $subscription->is_trial
                    ? TenantSubscriptionStatus::Trialing
                    : TenantSubscriptionStatus::Active,
                'period_starts_at' => $periodStart,
                'period_ends_at' => $periodEnd,
                'trial_ends_at' => $subscription->is_trial ? $periodEnd : null,
                'ended_at' => null,
                'action_by_admin_id' => $actor->getKey(),
                'action_by_name' => $actor->name,
            ]);
            $subscription->save();

            $this->recordHistory(
                $lockedTenant,
                $subscription,
                null,
                $periodStart,
                $periodEnd,
                TenantPlanHistoryAction::Renewed,
                $actor,
            );

            return true;
        });
    }

    public function setStatus(Tenant $tenant, TenantSubscriptionStatus $status): bool
    {
        if (! in_array($status, [TenantSubscriptionStatus::Active, TenantSubscriptionStatus::Suspended], true)) {
            throw new LogicException('Only active and suspended subscription states can be set manually.');
        }

        return DB::connection('central')->transaction(function () use ($tenant, $status): bool {
            $lockedTenant = Tenant::on('central')->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();
            $subscription = TenantSubscription::on('central')
                ->where('tenant_id', $lockedTenant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($subscription->status === $status) {
                return false;
            }

            if (
                $status === TenantSubscriptionStatus::Active
                && $subscription->period_ends_at !== null
                && $subscription->period_ends_at->isPast()
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Renew the expired subscription before restoring tenant access.',
                ]);
            }

            $subscription->status = $status;
            $subscription->save();

            return true;
        });
    }

    public function expireIfDue(TenantSubscription $subscription): bool
    {
        return DB::connection('central')->transaction(function () use ($subscription): bool {
            $lockedSubscription = TenantSubscription::on('central')
                ->whereKey($subscription->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                ! in_array($lockedSubscription->status, [
                    TenantSubscriptionStatus::Active,
                    TenantSubscriptionStatus::Trialing,
                ], true)
                || $lockedSubscription->period_ends_at === null
                || $lockedSubscription->period_ends_at->isAfter(now())
            ) {
                return false;
            }

            $lockedSubscription->status = TenantSubscriptionStatus::Expired;
            $lockedSubscription->ended_at = $lockedSubscription->period_ends_at;
            $lockedSubscription->save();

            return true;
        });
    }

    private function matchesPlan(TenantSubscription $subscription, Plan $plan): bool
    {
        return $subscription->plan_id === $plan->getKey()
            && $subscription->plan_code === $plan->code
            && $subscription->plan_name === $plan->name
            && $subscription->price === $plan->amount
            && $subscription->currency === $plan->currency
            && $subscription->interval_unit === $plan->interval_unit
            && $subscription->interval_count === $plan->interval_count
            && $subscription->is_trial === $plan->is_trial
            && $subscription->active_users_limit === $plan->active_users_limit
            && $subscription->active_valve_models_limit === $plan->active_valve_models_limit
            && $subscription->monthly_pdfs_limit === $plan->monthly_pdfs_limit;
    }

    private function openHistory(
        Tenant $tenant,
        ?TenantSubscription $subscription,
        CarbonImmutable $fallbackEffectiveFrom,
    ): ?TenantPlanHistory {
        $histories = TenantPlanHistory::on('central')
            ->where('tenant_id', $tenant->getKey())
            ->whereNull('effective_to')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->get();

        if ($histories->count() > 1) {
            throw new LogicException("Tenant {$tenant->getKey()} has multiple open plan history records.");
        }

        if ($histories->isNotEmpty()) {
            return $histories->first();
        }

        if ($subscription === null) {
            return null;
        }

        return TenantPlanHistory::on('central')->create([
            'tenant_id' => $tenant->getKey(),
            'tenant_subscription_id' => $subscription->getKey(),
            'plan_id' => $subscription->plan_id,
            'plan' => $subscription->plan_code,
            'plan_name' => $subscription->plan_name,
            'price' => $subscription->price,
            'currency' => $subscription->currency,
            'interval_unit' => $subscription->interval_unit,
            'interval_count' => $subscription->interval_count,
            'period_starts_at' => $subscription->period_starts_at ?? $subscription->started_at,
            'period_ends_at' => $subscription->period_ends_at,
            'effective_from' => $subscription->period_starts_at ?? $subscription->started_at ?? $fallbackEffectiveFrom,
            'effective_to' => null,
            'action' => TenantPlanHistoryAction::LegacyImport,
            'action_by_admin_id' => null,
            'action_by_name' => 'Historical record imported',
        ]);
    }

    private function recordHistory(
        Tenant $tenant,
        TenantSubscription $subscription,
        ?Plan $plan,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
        TenantPlanHistoryAction $action,
        Admin $actor,
    ): void {
        TenantPlanHistory::on('central')->create([
            'tenant_id' => $tenant->getKey(),
            'tenant_subscription_id' => $subscription->getKey(),
            'plan_id' => $subscription->plan_id,
            'plan' => $plan?->code ?? $subscription->plan_code,
            'plan_name' => $plan?->name ?? $subscription->plan_name,
            'price' => $subscription->price,
            'currency' => $subscription->currency,
            'interval_unit' => $subscription->interval_unit,
            'interval_count' => $subscription->interval_count,
            'period_starts_at' => $periodStart,
            'period_ends_at' => $periodEnd,
            'effective_from' => $periodStart,
            'effective_to' => null,
            'action' => $action,
            'action_by_admin_id' => $actor->getKey(),
            'action_by_name' => $actor->name,
        ]);
    }

    private function periodEnd(CarbonImmutable $start, string $unit, int $count): CarbonImmutable
    {
        if ($count < 1) {
            throw new LogicException('A subscription interval must be greater than zero.');
        }

        return match ($unit) {
            'day' => $start->addDays($count),
            'week' => $start->addWeeks($count),
            'month' => $start->addMonthsNoOverflow($count),
            'year' => $start->addYearsNoOverflow($count),
            default => throw new LogicException("Unsupported subscription interval unit: {$unit}"),
        };
    }
}
