<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\Tenant;
use App\Models\User;
use App\Models\ValveDimension;
use App\Models\ValveModel;
use Database\Seeders\TenantDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantSalesOrderCrudTest extends TestCase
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

    public function test_tenant_user_can_create_a_sales_order_with_calculated_lines(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$customer, $model, $dimension] = $this->createOrderReferences($tenant);

        $response = $this->actingAs($user, 'web')->post(route('tenant.sales-orders.store'), [
            ...$this->validOrderPayload($customer),
            'action' => 'approve',
            'items' => [[
                'valve_selection' => $model->id.':'.$dimension->id,
                'description' => 'Gate Valve / DN100 / Class 150',
                'quantity' => 2,
                'unit' => 'Nos',
                'unit_price' => 100,
                'discount_percentage' => 10,
                'tax_percentage' => 18,
                'delivery_date' => '2026-12-31',
                'fulfilment_type' => 'manufacturing',
            ]],
        ]);

        tenancy()->initialize($tenant);
        $salesOrder = SalesOrder::with('items')->firstOrFail();
        $response->assertRedirect(route('tenant.sales-orders.show', $salesOrder));
        $this->assertSame('SO-2026-0001', $salesOrder->order_number);
        $this->assertSame('approved', $salesOrder->status);
        $this->assertSame('200.00', $salesOrder->subtotal);
        $this->assertSame('20.00', $salesOrder->discount_total);
        $this->assertSame('32.40', $salesOrder->tax_total);
        $this->assertSame('212.40', $salesOrder->grand_total);
        $this->assertSame(1, $salesOrder->items->count());
        $this->assertSame('Gate Valve', $salesOrder->items->first()->valve_snapshot['model_name']);
        $activity = ActivityLog::where('module', 'sales_order')
            ->where('module_ref_id', $salesOrder->id)
            ->where('message', 'Sales order SO-2026-0001 created and approved.')
            ->first();
        $this->assertModelExists($activity);
        tenancy()->end();
    }

    public function test_tenant_user_can_update_a_draft_sales_order_and_replace_its_lines(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$customer] = $this->createOrderReferences($tenant);
        $salesOrder = $this->createSalesOrder($tenant, $customer);

        $this->actingAs($user, 'web')->put(route('tenant.sales-orders.update', $salesOrder), [
            ...$this->validOrderPayload($customer),
            'project_reference' => 'PRJ-UPDATED',
            'items' => [[
                'valve_selection' => '',
                'description' => 'Outsourced machining service',
                'quantity' => 3,
                'unit' => 'Lot',
                'unit_price' => 50,
                'discount_percentage' => 0,
                'tax_percentage' => 18,
                'fulfilment_type' => 'outsourcing',
            ]],
        ])->assertRedirect(route('tenant.sales-orders.show', $salesOrder));

        tenancy()->initialize($tenant);
        $salesOrder->refresh();
        $this->assertSame('PRJ-UPDATED', $salesOrder->project_reference);
        $this->assertSame('177.00', $salesOrder->grand_total);
        $this->assertSame(1, $salesOrder->items()->count());
        $this->assertNull($salesOrder->items()->first()->valve_dimension_id);
        tenancy()->end();
    }

    public function test_non_draft_sales_order_cannot_be_updated_or_deleted(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$customer] = $this->createOrderReferences($tenant);
        $salesOrder = $this->createSalesOrder($tenant, $customer);

        tenancy()->initialize($tenant);
        $salesOrder->update(['status' => 'approved']);
        tenancy()->end();

        $this->actingAs($user, 'web')->put(route('tenant.sales-orders.update', $salesOrder), [
            ...$this->validOrderPayload($customer),
            'action' => 'draft',
            'items' => [[
                'valve_selection' => '',
                'description' => 'Must not be saved',
                'quantity' => 1,
                'unit' => 'Nos',
                'unit_price' => 10,
                'fulfilment_type' => 'trading',
            ]],
        ])->assertForbidden();

        $this->actingAs($user, 'web')
            ->delete(route('tenant.sales-orders.destroy', $salesOrder))
            ->assertForbidden();

        tenancy()->initialize($tenant);
        $salesOrder->refresh();
        $this->assertSame('approved', $salesOrder->status);
        $this->assertSame('Initial line', $salesOrder->items()->firstOrFail()->description);
        $this->assertNull($salesOrder->deleted_at);
        tenancy()->end();
    }

    public function test_sales_order_can_be_saved_as_draft(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$customer] = $this->createOrderReferences($tenant);

        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.store'), [
            ...$this->validOrderPayload($customer),
            'action' => 'draft',
            'items' => [[
                'valve_selection' => '',
                'description' => 'Draft item',
                'quantity' => 1,
                'unit' => 'Nos',
                'unit_price' => 10,
                'fulfilment_type' => 'trading',
            ]],
        ])->assertRedirect();

        tenancy()->initialize($tenant);
        $salesOrder = SalesOrder::firstOrFail();
        $this->assertSame('draft', $salesOrder->status);
        $activity = ActivityLog::where('module', 'sales_order')
            ->where('module_ref_id', $salesOrder->id)
            ->where('message', 'Sales order SO-2026-0001 created in draft.')
            ->first();
        $this->assertModelExists($activity);
        tenancy()->end();
    }

    public function test_sales_order_form_rejects_invalid_valve_pair_and_missing_lines(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$customer, $model, $dimension] = $this->createOrderReferences($tenant);
        [, $otherModel] = $this->createOrderReferences($tenant, 'Second Valve');

        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.store'), [
            ...$this->validOrderPayload($customer),
            'items' => [],
        ])->assertSessionHasErrors('items');

        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.store'), [
            ...$this->validOrderPayload($customer),
            'items' => [[
                'valve_selection' => $otherModel->id.':'.$dimension->id,
                'description' => 'Invalid pair',
                'quantity' => 1,
                'unit' => 'Nos',
                'unit_price' => 10,
                'fulfilment_type' => 'trading',
            ]],
        ])->assertSessionHasErrors('items.0.valve_selection');
    }

    public function test_sales_order_listing_and_detail_are_available(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$customer] = $this->createOrderReferences($tenant);
        $salesOrder = $this->createSalesOrder($tenant, $customer);

        $this->actingAs($user, 'web')->get(route('tenant.sales-orders.index'))->assertOk();
        $this->actingAs($user, 'web')
            ->getJson(route('tenant.sales-orders.data', [
                'start' => 0,
                'length' => 10,
                'search' => ['value' => 'SO-2026'],
                'order' => [['column' => 3, 'dir' => 'desc']],
            ]))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.order_number', 'SO-2026-0001');
        $this->actingAs($user, 'web')
            ->get(route('tenant.sales-orders.show', $salesOrder))
            ->assertOk()
            ->assertSee('SO-2026-0001')
            ->assertSee('Flow Control Industries');
    }

    public function test_draft_sales_order_can_be_soft_deleted(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$customer] = $this->createOrderReferences($tenant);
        $salesOrder = $this->createSalesOrder($tenant, $customer);

        $this->actingAs($user, 'web')
            ->delete(route('tenant.sales-orders.destroy', $salesOrder))
            ->assertRedirect(route('tenant.sales-orders.index'));

        tenancy()->initialize($tenant);
        $this->assertNotNull(SalesOrder::withTrashed()->findOrFail($salesOrder->id)->deleted_at);
        tenancy()->end();
    }

    public function test_sales_order_pdf_streams_inline_without_storing_a_file(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$customer] = $this->createOrderReferences($tenant);
        $salesOrder = $this->createSalesOrder($tenant, $customer);

        $this->actingAs($user, 'web')
            ->get(route('tenant.sales-orders.pdf', $salesOrder))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=SO-2026-0001.pdf');

        tenancy()->initialize($tenant);
        $this->assertDatabaseCount('sales_orders', 1);
        tenancy()->end();
    }

    private function createSalesOrder(Tenant $tenant, Customer $customer): SalesOrder
    {
        tenancy()->initialize($tenant);
        $salesOrder = SalesOrder::create([
            'order_number' => 'SO-2026-0001',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_code' => $customer->code,
            'customer_snapshot' => $customer->only(['name', 'code']),
            'order_date' => '2026-12-01',
            'status' => 'draft',
            'subtotal' => 100,
            'tax_total' => 18,
            'grand_total' => 118,
            'created_by_user_id' => 1,
        ]);
        $salesOrder->items()->create([
            'line_number' => 1,
            'description' => 'Initial line',
            'quantity' => 1,
            'unit' => 'Nos',
            'unit_price' => 100,
            'tax_percentage' => 18,
            'tax_amount' => 18,
            'line_total' => 118,
            'fulfilment_type' => 'trading',
        ]);
        tenancy()->end();

        return $salesOrder;
    }

    private function validOrderPayload(Customer $customer): array
    {
        return [
            'customer_id' => $customer->id,
            'customer_po_number' => 'PO-1001',
            'project_reference' => 'PRJ-1001',
            'order_date' => '2026-12-01',
            'requested_delivery_date' => '2026-12-31',
            'notes' => 'Please dispatch together.',
        ];
    }

    private function createOrderReferences(Tenant $tenant, string $modelName = 'Gate Valve'): array
    {
        tenancy()->initialize($tenant);
        $customer = Customer::firstOrCreate(
            ['code' => 'FCI-001'],
            ['name' => 'Flow Control Industries'],
        );
        $model = ValveModel::create([
            'name' => $modelName,
            'valve_category' => 'Manual Isolation',
            'valve_type' => 'Gate',
            'design_standard' => 'API 600',
            'testing_standard' => 'API 598',
            'is_active' => true,
        ]);
        $dimension = ValveDimension::create([
            'valve_model_id' => $model->id,
            'size_inch' => '4"',
            'size_dn' => 'DN100',
            'pressure_class' => 'Class 150',
            'end_connection' => 'Flanged RF',
        ]);
        tenancy()->end();

        return [$customer, $model, $dimension];
    }

    private function createTenantUser(): array
    {
        $tenant = Tenant::factory()->create(['company_name' => 'Sales Order Company']);
        $user = User::create([
            'tenant_id' => $tenant->tenant_uid,
            'name' => 'Sales User',
            'email' => 'so-'.str_replace('-', '', $tenant->tenant_uid).'@example.test',
            'password' => 'secure-password',
            'role' => 'sales',
            'is_active' => true,
        ]);

        return [$tenant, $user];
    }

    private function prepareTenantDatabase(Tenant $tenant): void
    {
        $databasePath = database_path($tenant->database()->getName());
        $this->tenantDatabaseFiles[] = $databasePath;
        file_put_contents($databasePath, '');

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
