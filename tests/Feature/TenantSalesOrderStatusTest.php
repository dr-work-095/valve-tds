<?php

namespace Tests\Feature;

use App\Enums\SalesOrderStatus;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\TenantDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantSalesOrderStatusTest extends TestCase
{
    use RefreshDatabase;

    private array $tenantDatabaseFiles = [];

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        DB::purge('tenant');

        foreach ($this->tenantDatabaseFiles as $path) {
            if (file_exists($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_tenant_user_can_transition_sales_order_through_all_execution_statuses_without_extra_permissions(): void
    {
        [$tenant, $salesUser] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        $salesOrder = $this->createSalesOrder($tenant, 'draft');

        $transitions = [
            ['approved', null],
            ['in_production', 'Started job on shop floor'],
            ['on_hold', 'Waiting on customer drawing confirmation'],
            ['in_production', 'Drawing confirmed; resumed'],
            ['production_completed', null],
            ['under_inspection', 'API 598 hydro test'],
            ['ready_for_dispatch', 'Packed in wooden crate'],
            ['partially_dispatched', 'Lot 1 shipped'],
            ['dispatched', 'Balance shipped'],
            ['delivered', 'POD received'],
        ];

        foreach ($transitions as [$target, $note]) {
            $this->actingAs($salesUser, 'web')
                ->patch(route('tenant.sales-orders.status.update', $salesOrder), [
                    'status' => $target,
                    'status_note' => $note,
                ])
                ->assertRedirect(route('tenant.sales-orders.show', $salesOrder));

            tenancy()->initialize($tenant);
            $salesOrder->refresh();
            $this->assertSame($target, $salesOrder->status);
            tenancy()->end();
        }

        tenancy()->initialize($tenant);
        $holdLog = ActivityLog::query()
            ->where('module', 'sales_order')
            ->where('module_ref_id', $salesOrder->getKey())
            ->where('message', 'like', '%Waiting on customer drawing confirmation%')
            ->first();
        $this->assertNotNull($holdLog);
        tenancy()->end();

        // Terminal delivered order cannot transition further
        $this->actingAs($salesUser, 'web')
            ->patch(route('tenant.sales-orders.status.update', $salesOrder), [
                'status' => 'in_production',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_invalid_transitions_are_rejected_and_non_draft_orders_remain_locked(): void
    {
        [$tenant, $user] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        $salesOrder = $this->createSalesOrder($tenant, 'draft');

        // Draft cannot jump directly to dispatched
        $this->actingAs($user, 'web')
            ->patch(route('tenant.sales-orders.status.update', $salesOrder), [
                'status' => 'dispatched',
            ])
            ->assertSessionHasErrors('status');

        // Move to in_production and confirm edit/delete are forbidden (403)
        $this->actingAs($user, 'web')
            ->patch(route('tenant.sales-orders.status.update', $salesOrder), [
                'status' => 'approved',
            ])
            ->assertRedirect();
        $this->actingAs($user, 'web')
            ->patch(route('tenant.sales-orders.status.update', $salesOrder), [
                'status' => 'in_production',
            ])
            ->assertRedirect();

        $this->actingAs($user, 'web')
            ->get(route('tenant.sales-orders.edit', $salesOrder))
            ->assertForbidden();
        $this->actingAs($user, 'web')
            ->delete(route('tenant.sales-orders.destroy', $salesOrder))
            ->assertForbidden();

        // Can cancel from in_production, and cancelled is terminal
        $this->actingAs($user, 'web')
            ->patch(route('tenant.sales-orders.status.update', $salesOrder), [
                'status' => 'cancelled',
                'status_note' => 'Customer cancelled order',
            ])
            ->assertRedirect();

        $this->actingAs($user, 'web')
            ->patch(route('tenant.sales-orders.status.update', $salesOrder), [
                'status' => 'approved',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_datatable_filters_by_individual_status_and_status_groups(): void
    {
        [$tenant, $user] = $this->createTenantUser('admin');
        $this->prepareTenantDatabase($tenant);
        $this->createSalesOrder($tenant, 'draft', 'SO-2026-0001');
        $this->createSalesOrder($tenant, 'in_production', 'SO-2026-0002');
        $this->createSalesOrder($tenant, 'delivered', 'SO-2026-0003');

        $this->actingAs($user, 'web')
            ->getJson(route('tenant.sales-orders.data', ['status' => 'in_production']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.order_number', 'SO-2026-0002')
            ->assertJsonPath('data.0.status', SalesOrderStatus::InProduction->label())
            ->assertJsonPath('data.0.can_create_purchase_order', true);

        $this->actingAs($user, 'web')
            ->getJson(route('tenant.sales-orders.data', ['status' => 'open_confirmed']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.order_number', 'SO-2026-0002');

        $this->actingAs($user, 'web')
            ->getJson(route('tenant.sales-orders.data', ['status' => 'fulfilled']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.order_number', 'SO-2026-0003')
            ->assertJsonPath('data.0.can_create_purchase_order', false);
    }

    private function createSalesOrder(Tenant $tenant, string $status, string $orderNumber = 'SO-2026-0001'): SalesOrder
    {
        tenancy()->initialize($tenant);
        $customer = Customer::firstOrCreate(
            ['code' => 'FCI-001'],
            ['name' => 'Flow Control Industries', 'is_active' => true]
        );
        $salesOrder = SalesOrder::create([
            'order_number' => $orderNumber,
            'customer_id' => $customer->getKey(),
            'customer_name' => $customer->name,
            'customer_code' => $customer->code,
            'customer_snapshot' => $customer->only(['name', 'code']),
            'order_date' => '2026-12-01',
            'requested_delivery_date' => '2026-12-20',
            'status' => $status,
            'subtotal' => 100,
            'tax_total' => 18,
            'grand_total' => 118,
            'created_by_user_id' => 1,
        ]);
        $salesOrder->items()->create([
            'line_number' => 1,
            'description' => 'Control Valve',
            'quantity' => 1,
            'unit' => 'Nos',
            'unit_price' => 100,
            'tax_percentage' => 18,
            'tax_amount' => 18,
            'line_total' => 118,
            'fulfilment_type' => 'manufacturing',
        ]);
        tenancy()->end();

        return $salesOrder;
    }

    private function createTenantUser(string $role): array
    {
        $tenant = Tenant::factory()->create(['company_name' => 'Status Company']);
        $user = User::create([
            'tenant_id' => $tenant->tenant_uid,
            'name' => 'Status User',
            'email' => 'status-'.str_replace('-', '', $tenant->tenant_uid).'@example.test',
            'password' => 'secure-password',
            'role' => $role,
            'is_active' => true,
        ]);

        return [$tenant, $user];
    }

    private function prepareTenantDatabase(Tenant $tenant): void
    {
        $path = database_path($tenant->database()->getName());
        $this->tenantDatabaseFiles[] = $path;
        file_put_contents($path, '');

        tenancy()->initialize($tenant);
        Artisan::call('migrate', [
            '--database' => 'tenant',
            '--path' => database_path('migrations/tenant'),
            '--realpath' => true,
            '--force' => true,
            '--no-interaction' => true,
        ]);
        app(TenantDatabaseSeeder::class)->run();
        tenancy()->end();
    }
}
