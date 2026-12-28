<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Enums\TenantSubscriptionStatus;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPlanManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_plan_with_one_price_and_interval(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->post(route('admin.plans.store'), $this->planPayload([
            'name' => 'Monthly Plan',
            'amount' => '1250.00',
            'interval_unit' => 'month',
        ]));

        $plan = Plan::where('code', 'monthly-plan')->firstOrFail();

        $response->assertRedirect(route('admin.plans.edit', $plan));
        $this->assertSame('1250.00', $plan->amount);
        $this->assertSame('INR', $plan->currency);
        $this->assertSame('month', $plan->interval_unit);
        $this->assertSame(1, $plan->interval_count);
    }

    public function test_duplicate_plan_names_generate_unique_codes(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.plans.store'), $this->planPayload([
                'name' => 'Monthly Plan',
            ]))
            ->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.plans.store'), $this->planPayload([
                'name' => 'Monthly Plan',
            ]))
            ->assertRedirect();

        $this->assertModelExists(Plan::where('code', 'monthly-plan')->firstOrFail());
        $this->assertModelExists(Plan::where('code', 'monthly-plan-2')->firstOrFail());
    }

    public function test_sales_cannot_access_or_create_catalog_plans(): void
    {
        $sales = $this->createAdmin(AdminRole::Sales);

        $this->actingAs($sales, 'admin')
            ->get(route('admin.plans.index'))
            ->assertForbidden();

        $this->post(route('admin.plans.store'), $this->planPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('plans', 0);
    }

    public function test_trial_plans_reject_a_price_or_interval_other_than_free_and_day_based(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.plans.create'))
            ->post(route('admin.plans.store'), $this->planPayload([
                'name' => 'Trial',
                'amount' => '10.00',
                'interval_unit' => 'month',
                'is_trial' => '1',
            ]))
            ->assertSessionHasErrors([
                'amount' => 'Trial plans must have a price of INR 0.00.',
                'interval_unit' => 'Trial plans must use a day-based interval.',
            ]);

        $this->assertDatabaseCount('plans', 0);
    }

    public function test_catalog_price_changes_do_not_rewrite_an_existing_subscription_snapshot(): void
    {
        $admin = $this->createAdmin();
        $plan = $this->createPlan();
        $tenant = Tenant::create(['company_name' => 'North Plant']);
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
            'started_at' => now(),
            'period_starts_at' => now(),
            'period_ends_at' => now()->addMonth(),
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.plans.update', $plan), $this->planPayload([
                'name' => $plan->name,
                'amount' => '750.00',
            ]))
            ->assertRedirect(route('admin.plans.edit', $plan));

        $this->assertSame('750.00', $plan->fresh()->amount);
        $this->assertSame('500.00', $tenant->subscription()->firstOrFail()->price);
    }

    public function test_admin_can_delete_a_plan_that_has_never_been_assigned(): void
    {
        $admin = $this->createAdmin();
        $plan = $this->createPlan();

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.plans.destroy', $plan))
            ->assertRedirect(route('admin.plans.index'));

        $this->assertDatabaseMissing('plans', ['id' => $plan->getKey()]);
    }

    public function test_admin_cannot_delete_a_plan_used_by_a_subscription(): void
    {
        $admin = $this->createAdmin();
        $plan = $this->createPlan();
        $tenant = Tenant::create(['company_name' => 'North Plant']);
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
            'started_at' => now(),
            'period_starts_at' => now(),
            'period_ends_at' => now()->addMonth(),
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.plans.destroy', $plan))
            ->assertForbidden();

        $this->assertModelExists($plan);
    }

    private function createAdmin(AdminRole $role = AdminRole::Admin): Admin
    {
        return Admin::create([
            'name' => 'Central Operator',
            'email' => 'operator@example.test',
            'password' => 'secure-password',
            'role' => $role,
        ]);
    }

    private function createPlan(): Plan
    {
        return Plan::create([
            'code' => 'monthly',
            'name' => 'Monthly',
            'amount' => '500.00',
            'currency' => 'INR',
            'interval_unit' => 'month',
            'interval_count' => 1,
            'is_trial' => false,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, string|int>  $overrides
     * @return array<string, string|int>
     */
    private function planPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Monthly',
            'description' => '',
            'amount' => '500.00',
            'interval_unit' => 'month',
            'interval_count' => 1,
            'is_trial' => '0',
            'active_users_limit' => '',
            'active_valve_models_limit' => '',
            'monthly_pdfs_limit' => '',
            'is_active' => '1',
            'sort_order' => 0,
        ], $overrides);
    }
}
