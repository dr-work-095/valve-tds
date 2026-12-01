<?php

namespace Database\Factories;

use App\Enums\TenantSubscriptionStatus;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_name' => fake()->company(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Tenant $tenant): void {
            $plan = Plan::create([
                'code' => 'test-plan-'.$tenant->getKey(),
                'name' => 'Test Plan',
                'amount' => '0.00',
                'currency' => 'INR',
                'interval_unit' => 'month',
                'interval_count' => 1,
                'is_trial' => false,
                'is_active' => true,
                'sort_order' => 0,
            ]);
            $startsAt = now();

            TenantSubscription::create([
                'tenant_id' => $tenant->getKey(),
                'plan_id' => $plan->getKey(),
                'plan_code' => $plan->code,
                'plan_name' => $plan->name,
                'price' => $plan->amount,
                'currency' => $plan->currency,
                'interval_unit' => $plan->interval_unit,
                'interval_count' => $plan->interval_count,
                'is_trial' => false,
                'status' => TenantSubscriptionStatus::Active,
                'started_at' => $startsAt,
                'period_starts_at' => $startsAt,
                'period_ends_at' => $startsAt->copy()->addMonthNoOverflow(),
                'action_by_name' => 'Test fixture',
            ]);
        });
    }
}
