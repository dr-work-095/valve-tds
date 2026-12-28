<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Enums\TenantPlanHistoryAction;
use App\Enums\TenantSubscriptionStatus;
use App\Jobs\ProvisionTenantDatabase;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantPlanHistory;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Support\TenantPlanLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var list<string>
     */
    private array $tenantDatabaseFiles = [];

    protected function tearDown(): void
    {
        DB::purge('tenant');

        foreach ($this->tenantDatabaseFiles as $path) {
            if (file_exists($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_tenant_has_an_auto_increment_id_and_company_based_tenant_uid(): void
    {
        $firstTenant = Tenant::create([
            'company_name' => 'North & Plant #1',
        ]);
        $secondTenant = Tenant::create([
            'company_name' => 'North & Plant #1',
        ]);

        $this->assertIsInt($firstTenant->getKey());
        $this->assertGreaterThan(0, $firstTenant->getKey());
        $this->assertSame('tenant_northplant1', $firstTenant->tenant_uid);
        $this->assertSame('tenant_northplant12', $secondTenant->tenant_uid);
        $this->assertSame('valvedesk_tenant_northplant1', $firstTenant->database()->getName());
    }

    public function test_duplicate_company_names_generate_unique_tenant_uids(): void
    {
        $firstTenant = Tenant::create([
            'company_name' => 'North Plant',
        ]);
        $secondTenant = Tenant::create([
            'company_name' => 'North Plant',
        ]);

        $this->assertSame('tenant_northplant', $firstTenant->tenant_uid);
        $this->assertSame('tenant_northplant2', $secondTenant->tenant_uid);
        $this->assertNotSame($firstTenant->getKey(), $secondTenant->getKey());
    }

    public function test_create_with_unique_uid_retries_a_preexisting_tenant_uid(): void
    {
        Tenant::create([
            'company_name' => 'North Plant',
            'tenant_uid' => 'tenant_northplant',
        ]);

        $tenant = Tenant::createWithUniqueUid([
            'company_name' => 'North Plant',
        ]);

        $this->assertSame('tenant_northplant2', $tenant->tenant_uid);
    }

    public function test_tenant_management_requires_an_active_admin_guard(): void
    {
        $inactiveAdmin = Admin::create([
            'name' => 'Inactive Operator',
            'email' => 'inactive-operator@example.test',
            'password' => 'secure-password',
            'is_active' => false,
        ]);

        $this->actingAs($inactiveAdmin, 'admin')
            ->get(route('admin.tenants.index'))
            ->assertRedirect(route('admin.login'));

        $this->assertFalse(Auth::guard('admin')->check());
    }

    public function test_admin_can_render_the_tenant_list_and_create_form(): void
    {
        $admin = $this->createAdmin();
        $this->createPlan('Monthly');

        $this->actingAs($admin, 'admin')->get(route('admin.tenants.index'))
            ->assertOk()
            ->assertSee('Tenant management')
            ->assertSee('tenantsTable')
            ->assertSee('cdn.datatables.net/2.1.8/js/dataTables.min.js')
            ->assertSee('cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css');

        $this->get(route('admin.tenants.create'))
            ->assertOk()
            ->assertSee('Initial Company Admin')
            ->assertSee('temporary_password')
            ->assertSee('Monthly');
    }

    public function test_admin_can_create_tenant_and_company_admin_then_queue_provisioning(): void
    {
        $admin = $this->createAdmin();
        $plan = $this->createPlan('Monthly', [
            'code' => 'monthly',
            'amount' => '750.00',
        ]);
        Queue::fake([ProvisionTenantDatabase::class]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.tenants.store'), [
            'company_name' => 'North Plant',
            'plan_id' => $plan->getKey(),
            'admin_notes' => 'Introduced by the engineering team.',
            'admin_name' => 'Plant Administrator',
            'admin_email' => 'plant-admin@example.test',
            'temporary_password' => 'first-login-password',
        ]);

        $tenant = Tenant::where('company_name', 'North Plant')->firstOrFail();
        $user = User::where('email', 'plant-admin@example.test')->firstOrFail();

        $response->assertRedirect(route('admin.tenants.edit', $tenant))
            ->assertSessionHas('status');
        $this->assertModelExists($tenant);
        $this->assertModelExists($user);
        $this->assertSame($tenant->tenant_uid, $user->tenant_id);
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check('first-login-password', $user->password));
        $this->assertSame('pending', $tenant->provisioningStatus());
        $this->assertSame($admin->getKey(), $tenant->created_by_admin_id);
        $this->assertSame(TenantSubscriptionStatus::Active, $tenant->subscription()->firstOrFail()->status);
        $this->assertDatabaseHas('tenant_plan_histories', [
            'tenant_id' => $tenant->getKey(),
            'plan' => 'monthly',
            'price' => '750.00',
            'currency' => 'INR',
            'action' => 'assigned',
            'action_by_admin_id' => $admin->getKey(),
        ]);
        Queue::assertPushed(ProvisionTenantDatabase::class, fn (ProvisionTenantDatabase $job): bool => $job->tenantId === $tenant->getKey());
    }

    public function test_invalid_tenant_creation_does_not_create_records_or_queue_provisioning(): void
    {
        $admin = $this->createAdmin();
        Queue::fake([ProvisionTenantDatabase::class]);

        $this->actingAs($admin, 'admin')->from(route('admin.tenants.create'))
            ->post(route('admin.tenants.store'), [
                'company_name' => '',
                'plan_id' => 'not-a-plan',
                'admin_name' => '',
                'admin_email' => 'not-an-email',
                'temporary_password' => 'short',
            ])
            ->assertSessionHasErrors(['company_name', 'plan_id', 'admin_name', 'admin_email', 'temporary_password']);

        $this->assertDatabaseCount('tenants', 0);
        $this->assertDatabaseCount('users', 0);
        Queue::assertNothingPushed();
    }

    public function test_admin_can_search_filter_and_paginate_tenants_safely(): void
    {
        $admin = $this->createAdmin();
        $monthlyPlan = $this->createPlan('Monthly', ['code' => 'monthly']);
        $annualPlan = $this->createPlan('Annual', ['code' => 'annual']);
        $this->createTenantWithSubscription('North Plant', $monthlyPlan);
        $this->createTenantWithSubscription(
            'South Plant',
            $annualPlan,
            [],
            null,
            ['status' => TenantSubscriptionStatus::Active],
        );

        $response = $this->actingAs($admin, 'admin')->getJson(route('admin.tenants.data', [
            'draw' => 3,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'North'],
            'plan_id' => $monthlyPlan->getKey(),
            'status' => 'active',
            'order' => [['column' => 0, 'dir' => 'asc']],
        ]));

        $response->assertOk()
            ->assertJsonPath('draw', 3)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.company_name', 'North Plant');
    }

    public function test_data_table_rejects_unallowlisted_ordering_fields(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->getJson(route('admin.tenants.data', [
            'order' => [['column' => 'company_name desc; drop table tenants', 'dir' => 'asc']],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('order.0.column');

        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_admin_can_update_billing_status_and_append_a_timestamped_note(): void
    {
        $admin = $this->createAdmin();
        $this->travelTo('2026-12-01 10:30:00');
        $plan = $this->createPlan('Monthly');
        $tenant = $this->createTenantWithSubscription('North Plant', $plan, [
            'created_by_admin_id' => $admin->getKey(),
            'admin_notes' => 'Initial account created.',
        ], $admin, [
            'status' => TenantSubscriptionStatus::Active,
        ]);
        app(TenantPlanLimits::class)->setLimits($tenant, [
            'active_users_limit' => 7,
            'active_valve_models_limit' => null,
            'monthly_pdfs_limit' => null,
        ]);

        $this->actingAs($admin, 'admin')->put(route('admin.tenants.billing.update', $tenant), [
            'status' => 'suspended',
            'payment_note' => 'Invoice INV-102 paid.',
        ])->assertRedirect(route('admin.tenants.billing.show', $tenant));

        $tenant->refresh();
        $this->assertSame(TenantSubscriptionStatus::Suspended, $tenant->subscription()->firstOrFail()->status);
        $this->assertStringContainsString('Initial account created.', $tenant->admin_notes);
        $this->assertStringContainsString('2026-12-01 10:30:00', $tenant->admin_notes);
        $this->assertStringContainsString('Central Operator: Invoice INV-102 paid.', $tenant->admin_notes);
        $this->assertSame(7, app(TenantPlanLimits::class)->override($tenant, 'active_users'));
    }

    public function test_basic_information_page_shows_ownership_and_only_updates_company_details(): void
    {
        $admin = $this->createAdmin();
        $sales = Admin::create([
            'name' => 'Sales Operator',
            'email' => 'sales-operator@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
        ]);
        $plan = $this->createPlan('Monthly');
        $tenant = $this->createTenantWithSubscription('North Plant', $plan, [
            'created_by_admin_id' => $sales->getKey(),
            'admin_notes' => 'Billing note must remain unchanged.',
        ], $sales, [
            'status' => TenantSubscriptionStatus::Active,
        ]);

        $this->actingAs($admin, 'admin')->get(route('admin.tenants.edit', $tenant))
            ->assertOk()
            ->assertSee('Tenant Information / '.$tenant->tenant_uid)
            ->assertDontSee('Tenant UID:')
            ->assertSee('Company details')
            ->assertSee('Sales Operator')
            ->assertSee('sales-operator@example.test')
            ->assertDontSee('Plan and renewal history')
            ->assertDontSee('Append payment or account note');

        $this->put(route('admin.tenants.update', $tenant), [
            'company_name' => 'North Plant Updated',
            'status' => 'suspended',
            'payment_note' => 'This is not a billing update.',
        ])->assertRedirect(route('admin.tenants.edit', $tenant));

        $tenant->refresh();
        $this->assertSame('North Plant Updated', $tenant->company_name);
        $this->assertSame(TenantSubscriptionStatus::Active, $tenant->subscription()->firstOrFail()->status);
        $this->assertSame('Billing note must remain unchanged.', $tenant->admin_notes);
    }

    public function test_sales_can_create_a_tenant_with_an_initial_plan_history_and_queue_provisioning(): void
    {
        $sales = Admin::create([
            'name' => 'Sales Operator',
            'email' => 'sales-operator@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
        ]);
        $trialPlan = $this->createPlan('Trial', [
            'code' => 'trial',
            'amount' => '0.00',
            'interval_unit' => 'day',
            'interval_count' => 14,
            'is_trial' => true,
        ]);
        Queue::fake([ProvisionTenantDatabase::class]);

        $response = $this->actingAs($sales, 'admin')->post(route('admin.tenants.store'), [
            'company_name' => 'South Plant',
            'plan_id' => $trialPlan->getKey(),
            'admin_name' => 'Plant Administrator',
            'admin_email' => 'south-admin@example.test',
            'temporary_password' => 'first-login-password',
        ]);

        $tenant = Tenant::where('company_name', 'South Plant')->firstOrFail();
        $history = $tenant->planHistories()->firstOrFail();

        $response->assertRedirect(route('admin.tenants.edit', $tenant))
            ->assertSessionHas('status');
        $this->assertSame($sales->getKey(), $tenant->created_by_admin_id);
        $subscription = $tenant->subscription()->firstOrFail();
        $this->assertSame(TenantSubscriptionStatus::Trialing, $subscription->status);
        $this->assertSame('trial', $history->plan);
        $this->assertSame('0.00', $history->price);
        $this->assertSame('INR', $history->currency);
        $this->assertSame('day', $history->interval_unit);
        $this->assertSame(14, $history->interval_count);
        $this->assertSame(TenantPlanHistoryAction::Assigned, $history->action);
        $this->assertSame($sales->getKey(), $history->action_by_admin_id);
        $this->assertSame($sales->name, $history->action_by_name);
        Queue::assertPushed(ProvisionTenantDatabase::class, fn (ProvisionTenantDatabase $job): bool => $job->tenantId === $tenant->getKey());
    }

    public function test_sales_can_change_an_owned_tenant_plan_but_cannot_access_other_tenants_or_admin_controls(): void
    {
        $sales = Admin::create([
            'name' => 'Sales Operator',
            'email' => 'sales-operator@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
        ]);
        $monthlyPlan = $this->createPlan('Monthly', [
            'code' => 'monthly',
            'amount' => '500.00',
        ]);
        $annualPlan = $this->createPlan('Annual', [
            'code' => 'annual',
            'amount' => '2500.00',
            'interval_unit' => 'year',
        ]);
        $otherSales = Admin::create([
            'name' => 'Other Sales Operator',
            'email' => 'other-sales@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
        ]);
        $this->travelTo('2026-12-01 10:30:00');
        $ownedTenant = $this->createTenantWithSubscription('Owned Plant', $monthlyPlan, [
            'created_by_admin_id' => $sales->getKey(),
        ], $sales);
        $otherTenant = $this->createTenantWithSubscription('Other Plant', $monthlyPlan, [
            'created_by_admin_id' => $otherSales->getKey(),
        ], $otherSales);
        $currentHistory = $ownedTenant->planHistories()->whereNull('effective_to')->firstOrFail();

        $this->actingAs($sales, 'admin')
            ->post(route('admin.tenants.billing.plan', $ownedTenant), [
                'plan_id' => $annualPlan->getKey(),
            ])
            ->assertRedirect(route('admin.tenants.billing.show', $ownedTenant))
            ->assertSessionHas('status', 'Tenant plan and subscription period updated.');

        $ownedTenant->refresh();
        $subscription = $ownedTenant->subscription()->firstOrFail();
        $currentHistory->refresh();
        $newHistory = $ownedTenant->planHistories()->firstOrFail();
        $this->assertSame('annual', $subscription->plan_code);
        $this->assertSame('2027-12-01 10:30:00', $subscription->period_ends_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 10:30:00', $currentHistory->effective_to->format('Y-m-d H:i:s'));
        $this->assertSame('annual', $newHistory->plan);
        $this->assertSame('2500.00', $newHistory->price);
        $this->assertSame(TenantPlanHistoryAction::Changed, $newHistory->action);
        $this->assertSame($sales->getKey(), $newHistory->action_by_admin_id);
        $this->assertSame($sales->name, $newHistory->action_by_name);

        $this->get(route('admin.tenants.billing.show', $ownedTenant))
            ->assertOk()
            ->assertSee('Plan and renewal history')
            ->assertSee('Annual')
            ->assertSee('2,500.00')
            ->assertSee('Sales Operator');

        $this->get(route('admin.tenants.edit', $ownedTenant))
            ->assertOk()
            ->assertSee('Basic information')
            ->assertSee('Sales Operator')
            ->assertDontSee('name="company_name"', false);

        $this->get(route('admin.tenants.edit', $otherTenant))->assertNotFound();
        $this->post(route('admin.tenants.billing.plan', $otherTenant), [
            'plan_id' => $annualPlan->getKey(),
        ])->assertNotFound();
        $this->put(route('admin.tenants.update', $ownedTenant), [
            'company_name' => 'Changed Plant',
            'status' => 'active',
        ])->assertForbidden();
        $this->put(route('admin.tenants.billing.update', $ownedTenant), [
            'status' => 'suspended',
            'payment_note' => 'Unauthorized billing change.',
        ])->assertForbidden();
        $this->assertSame(
            TenantSubscriptionStatus::Active,
            $ownedTenant->subscription()->firstOrFail()->status,
        );
        $this->post(route('admin.tenants.provisioning.retry', $ownedTenant))->assertForbidden();

        $this->getJson(route('admin.tenants.data'))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.id', $ownedTenant->tenant_uid);
    }

    public function test_repeating_the_current_plan_and_price_does_not_create_history(): void
    {
        $sales = Admin::create([
            'name' => 'Sales Operator',
            'email' => 'sales-operator@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
        ]);
        $monthlyPlan = $this->createPlan('Monthly', [
            'code' => 'monthly',
            'amount' => '500.00',
        ]);
        $tenant = $this->createTenantWithSubscription('Owned Plant', $monthlyPlan, [
            'created_by_admin_id' => $sales->getKey(),
        ], $sales);

        $this->actingAs($sales, 'admin')
            ->post(route('admin.tenants.billing.plan', $tenant), [
                'plan_id' => $monthlyPlan->getKey(),
            ])
            ->assertRedirect(route('admin.tenants.billing.show', $tenant))
            ->assertSessionHas('status', 'The tenant already has this plan and current terms.');

        $this->assertDatabaseCount('tenant_plan_histories', 1);
        $this->assertSame('monthly', $tenant->subscription()->firstOrFail()->plan_code);
    }

    public function test_plan_assignment_uses_catalog_price_instead_of_request_price(): void
    {
        $sales = Admin::create([
            'name' => 'Sales Operator',
            'email' => 'sales-operator@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
        ]);
        $monthlyPlan = $this->createPlan('Monthly', [
            'code' => 'monthly',
            'amount' => '500.00',
        ]);
        $annualPlan = $this->createPlan('Annual', [
            'code' => 'annual',
            'amount' => '2500.00',
            'interval_unit' => 'year',
        ]);
        $tenant = $this->createTenantWithSubscription('Owned Plant', $monthlyPlan, [
            'created_by_admin_id' => $sales->getKey(),
        ], $sales);

        $this->actingAs($sales, 'admin')
            ->post(route('admin.tenants.billing.plan', $tenant), [
                'plan_id' => $annualPlan->getKey(),
                'price' => '-1.00',
            ])
            ->assertRedirect(route('admin.tenants.billing.show', $tenant));

        $this->assertSame('2500.00', $tenant->subscription()->firstOrFail()->price);
        $this->assertDatabaseHas('tenant_plan_histories', [
            'tenant_id' => $tenant->getKey(),
            'plan' => 'annual',
            'price' => '2500.00',
        ]);
    }

    public function test_early_manual_renewal_preserves_the_unused_period_and_records_the_actor(): void
    {
        $this->travelTo('2026-12-01 10:30:00');
        $admin = $this->createAdmin();
        $monthlyPlan = $this->createPlan('Monthly', [
            'code' => 'monthly',
            'amount' => '500.00',
        ]);
        $tenant = $this->createTenantWithSubscription('North Plant', $monthlyPlan, [], $admin);
        $currentHistory = $tenant->planHistories()->firstOrFail();

        $this->travelTo('2026-12-15 10:30:00');
        $this->actingAs($admin, 'admin')
            ->post(route('admin.tenants.billing.renew', $tenant))
            ->assertRedirect(route('admin.tenants.billing.show', $tenant))
            ->assertSessionHas('status', 'Tenant subscription renewed.');

        $subscription = $tenant->subscription()->firstOrFail();
        $histories = $tenant->planHistories()->get();

        $this->assertSame('2027-01-01 10:30:00', $subscription->period_starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-02-01 10:30:00', $subscription->period_ends_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-01 10:30:00', $histories[1]->effective_to->format('Y-m-d H:i:s'));
        $this->assertSame(TenantPlanHistoryAction::Renewed, $histories[0]->action);
        $this->assertSame($admin->getKey(), $histories[0]->action_by_admin_id);
        $this->assertSame($admin->name, $histories[0]->action_by_name);
        $this->assertSame('2027-01-01 10:30:00', $currentHistory->fresh()->effective_to->format('Y-m-d H:i:s'));
    }

    public function test_late_manual_renewal_starts_a_new_period_immediately(): void
    {
        $this->travelTo('2026-12-01 10:30:00');
        $admin = $this->createAdmin();
        $monthlyPlan = $this->createPlan('Monthly', [
            'code' => 'monthly',
            'amount' => '500.00',
        ]);
        $tenant = $this->createTenantWithSubscription('North Plant', $monthlyPlan, [], $admin);

        $this->travelTo('2027-01-05 09:00:00');
        $this->actingAs($admin, 'admin')
            ->post(route('admin.tenants.billing.renew', $tenant))
            ->assertRedirect(route('admin.tenants.billing.show', $tenant))
            ->assertSessionHas('status', 'Tenant subscription renewed.');

        $subscription = $tenant->subscription()->firstOrFail();
        $histories = $tenant->planHistories()->get();

        $this->assertSame('2027-01-05 09:00:00', $subscription->period_starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-02-05 09:00:00', $subscription->period_ends_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-01 10:30:00', $histories[1]->effective_to->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-05 09:00:00', $histories[0]->effective_from->format('Y-m-d H:i:s'));
        $this->assertSame(TenantPlanHistoryAction::Renewed, $histories[0]->action);
    }

    public function test_only_failed_provisioning_can_be_retried(): void
    {
        $admin = $this->createAdmin();
        $tenant = Tenant::create([
            'company_name' => 'North Plant',
        ]);
        $tenant->setInternal('provisioning_status', 'ready');
        $tenant->save();
        Queue::fake([ProvisionTenantDatabase::class]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.tenants.provisioning.retry', $tenant))
            ->assertSessionHasErrors('provisioning');

        Queue::assertNothingPushed();
    }

    public function test_failed_provisioning_can_be_retried_and_clears_the_previous_error(): void
    {
        $admin = $this->createAdmin();
        $tenant = Tenant::create([
            'company_name' => 'North Plant',
        ]);
        $tenant->setInternal('provisioning_status', 'failed');
        $tenant->setInternal('provisioning_error', 'Previous failure');
        $tenant->save();
        Queue::fake([ProvisionTenantDatabase::class]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.tenants.provisioning.retry', $tenant))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('pending', $tenant->fresh()->provisioningStatus());
        $this->assertNull($tenant->fresh()->provisioningError());
        Queue::assertPushed(ProvisionTenantDatabase::class, fn (ProvisionTenantDatabase $job): bool => $job->tenantId === $tenant->getKey());
    }

    public function test_billing_view_escapes_company_names_and_admin_notes(): void
    {
        $admin = $this->createAdmin();
        $tenant = Tenant::create([
            'company_name' => '<script>alert(1)</script>',
            'admin_notes' => '<img src=x onerror=alert(1)>',
        ]);

        $this->actingAs($admin, 'admin')->get(route('admin.tenants.billing.show', $tenant))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_sales_can_view_owned_tenant_user_metrics_before_provisioning(): void
    {
        $sales = Admin::create([
            'name' => 'Sales Operator',
            'email' => 'sales-operator@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
        ]);
        $otherSales = Admin::create([
            'name' => 'Other Sales Operator',
            'email' => 'other-sales@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
        ]);
        $tenant = Tenant::create([
            'company_name' => 'Owned Plant',
            'created_by_admin_id' => $sales->getKey(),
        ]);
        $tenant->setInternal('provisioning_status', 'pending');
        $tenant->save();
        $tenant->users()->createMany([
            ['name' => 'Active User', 'email' => 'active@example.test', 'password' => 'secure-password', 'is_active' => true],
            ['name' => 'Inactive User', 'email' => 'inactive@example.test', 'password' => 'secure-password', 'is_active' => false],
        ]);
        $otherTenant = Tenant::create([
            'company_name' => 'Other Plant',
            'created_by_admin_id' => $otherSales->getKey(),
        ]);

        $this->actingAs($sales, 'admin')->get(route('admin.tenants.metrics', $tenant))
            ->assertOk()
            ->assertSeeInOrder(['Total users', '2', 'Active users', '1', 'Inactive users', '1'])
            ->assertSee('Tenant database provisioning is pending.')
            ->assertDontSee('Stored versions');

        $this->get(route('admin.tenants.metrics', $otherTenant))->assertNotFound();
        $this->assertFalse(tenancy()->initialized);
        $this->assertSame('central', DB::getDefaultConnection());
    }

    public function test_admin_metrics_report_tenant_database_counts_and_reset_tenancy(): void
    {
        $this->travelTo('2026-12-15 12:00:00');
        $admin = $this->createAdmin();
        $tenant = Tenant::create([
            'company_name' => 'North Plant',
        ]);
        $this->tenantDatabaseFiles[] = database_path($tenant->database()->getName());
        Storage::fake('tenant_private');

        (new ProvisionTenantDatabase($tenant->getKey()))->handle();

        tenancy()->initialize($tenant->fresh());
        try {
            $tenantDatabase = DB::connection('tenant');
            $now = now();
            $activeModelId = $tenantDatabase->table('valve_models')->insertGetId([
                'name' => 'Metrics Active Globe',
                'valve_type' => 'Globe',
                'design_standard' => 'API 600',
                'testing_standard' => 'API 598',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $tenantDatabase->table('valve_models')->insert([
                'name' => 'Metrics Inactive Globe',
                'valve_type' => 'Globe',
                'design_standard' => 'API 600',
                'testing_standard' => 'API 598',
                'is_active' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $activeMaterialId = $tenantDatabase->table('materials')->insertGetId([
                'code' => 'METRICS-ACTIVE',
                'name' => 'Metrics active material',
                'category' => 'Body/Bonnet',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $tenantDatabase->table('materials')->insert([
                'code' => 'METRICS-INACTIVE',
                'name' => 'Metrics inactive material',
                'category' => 'Body/Bonnet',
                'is_active' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $materialsTotal = $tenantDatabase->table('materials')->count();
            $activeMaterialsTotal = $tenantDatabase->table('materials')->where('is_active', true)->count();

            $tenantDatabase->table('valve_dimensions')->insert([
                'valve_model_id' => $activeModelId,
                'size_inch' => '2',
                'pressure_class' => '150',
                'end_connection' => 'RF',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $tenantDatabase->table('valve_bom_templates')->insert([
                'valve_model_id' => $activeModelId,
                'part_number' => 1,
                'part_name' => 'Body',
                'standard_material_id' => $activeMaterialId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $originalDatasheetId = $tenantDatabase->table('generated_datasheets')->insertGetId([
                'created_by_user_id' => 1,
                'valve_model_id' => $activeModelId,
                'document_number' => 'METRICS-001',
                'revision' => 'Rev 0',
                'client_name' => 'Metrics Client',
                'selected_specs' => '{}',
                'status' => 'generated',
                'created_at' => $now->copy()->subMonthNoOverflow(),
                'updated_at' => $now,
            ]);
            $tenantDatabase->table('generated_datasheets')->insert([
                'created_by_user_id' => 1,
                'valve_model_id' => $activeModelId,
                'document_number' => 'METRICS-001',
                'revision' => 'Rev 1',
                'parent_datasheet_id' => $originalDatasheetId,
                'client_name' => 'Metrics Client',
                'selected_specs' => '{}',
                'status' => 'queued',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } finally {
            tenancy()->end();
        }

        $this->actingAs($admin, 'admin')->get(route('admin.tenants.metrics', $tenant))
            ->assertOk()
            ->assertSeeInOrder([
                'Documents', '1',
                'Stored versions', '2',
                'Created this month', '1',
                'Valve models', '2',
                'Active valve models', '1',
                'Materials', (string) $materialsTotal,
                'Active materials', (string) $activeMaterialsTotal,
                'Dimensions', '1',
                'BOM entries', '1',
            ])
            ->assertSee('generated')
            ->assertSee('queued');

        $this->assertFalse(tenancy()->initialized);
        $this->assertSame('central', DB::getDefaultConnection());
    }

    public function test_tenant_limit_override_rejects_an_additional_active_user_at_its_limit(): void
    {
        $tenant = Tenant::create([
            'company_name' => 'North Plant',
        ]);
        $tenant->users()->createMany([
            ['name' => 'First User', 'email' => 'first@example.test', 'password' => 'secure-password', 'is_active' => true],
            ['name' => 'Second User', 'email' => 'second@example.test', 'password' => 'secure-password', 'is_active' => true],
        ]);
        app(TenantPlanLimits::class)->setLimits($tenant, [
            'active_users_limit' => 2,
            'active_valve_models_limit' => null,
            'monthly_pdfs_limit' => null,
        ]);

        expect(fn () => app(TenantPlanLimits::class)->assertCanAddActiveUser($tenant))
            ->toThrow(ValidationException::class, 'allows a maximum of 2 active_users');
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Central Operator',
            'email' => 'operator@example.test',
            'password' => 'secure-password',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPlan(string $name, array $attributes = []): Plan
    {
        return Plan::create(array_merge([
            'code' => Str::slug($name).'-'.(Plan::query()->count() + 1),
            'name' => $name,
            'description' => null,
            'amount' => '500.00',
            'currency' => 'INR',
            'interval_unit' => 'month',
            'interval_count' => 1,
            'is_trial' => false,
            'active_users_limit' => null,
            'active_valve_models_limit' => null,
            'monthly_pdfs_limit' => null,
            'is_active' => true,
            'sort_order' => 0,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $tenantAttributes
     * @param  array<string, mixed>  $subscriptionAttributes
     */
    private function createTenantWithSubscription(
        string $companyName,
        Plan $plan,
        array $tenantAttributes = [],
        ?Admin $actor = null,
        array $subscriptionAttributes = [],
    ): Tenant {
        $tenant = Tenant::create(array_merge([
            'company_name' => $companyName,
        ], $tenantAttributes));
        $startsAt = now();
        $periodEndsAt = match ($plan->interval_unit) {
            'day' => $startsAt->copy()->addDays($plan->interval_count),
            'week' => $startsAt->copy()->addWeeks($plan->interval_count),
            'month' => $startsAt->copy()->addMonthsNoOverflow($plan->interval_count),
            'year' => $startsAt->copy()->addYearsNoOverflow($plan->interval_count),
        };
        $subscription = TenantSubscription::create(array_merge([
            'tenant_id' => $tenant->getKey(),
            'plan_id' => $plan->getKey(),
            'plan_code' => $plan->code,
            'plan_name' => $plan->name,
            'price' => $plan->amount,
            'currency' => $plan->currency,
            'interval_unit' => $plan->interval_unit,
            'interval_count' => $plan->interval_count,
            'is_trial' => $plan->is_trial,
            'status' => $plan->is_trial
                ? TenantSubscriptionStatus::Trialing
                : TenantSubscriptionStatus::Active,
            'started_at' => $startsAt,
            'period_starts_at' => $startsAt,
            'period_ends_at' => $periodEndsAt,
            'trial_ends_at' => $plan->is_trial ? $periodEndsAt : null,
            'action_by_admin_id' => $actor?->getKey(),
            'action_by_name' => $actor?->name ?? 'Test fixture',
        ], $subscriptionAttributes));

        TenantPlanHistory::create([
            'tenant_id' => $tenant->getKey(),
            'tenant_subscription_id' => $subscription->getKey(),
            'plan_id' => $subscription->plan_id,
            'plan' => $subscription->plan_code,
            'plan_name' => $subscription->plan_name,
            'price' => $subscription->price,
            'currency' => $subscription->currency,
            'interval_unit' => $subscription->interval_unit,
            'interval_count' => $subscription->interval_count,
            'period_starts_at' => $subscription->period_starts_at,
            'period_ends_at' => $subscription->period_ends_at,
            'effective_from' => $subscription->period_starts_at,
            'effective_to' => null,
            'action' => TenantPlanHistoryAction::Assigned,
            'action_by_admin_id' => $actor?->getKey(),
            'action_by_name' => $actor?->name ?? 'Test fixture',
        ]);

        return $tenant;
    }
}
