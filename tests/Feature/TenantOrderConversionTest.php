<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PurchaseOrder;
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

class TenantOrderConversionTest extends TestCase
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

    public function test_purchase_order_can_be_converted_to_a_draft_sales_order_without_duplicates(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$supplier, $model, $dimension] = $this->createReferences($tenant);

        tenancy()->initialize($tenant);
        $purchaseOrder = PurchaseOrder::create([
            'order_number' => 'PO-2026-0001',
            'supplier_id' => $supplier->getKey(),
            'supplier_name' => $supplier->name,
            'supplier_code' => $supplier->code,
            'supplier_snapshot' => $supplier->only(['name', 'code']),
            'order_date' => '2026-12-01',
            'expected_delivery_date' => '2026-12-31',
            'status' => 'approved',
            'notes' => 'Dispatch together.',
            'grand_total' => 118,
            'created_by_user_id' => $user->getKey(),
        ]);
        $purchaseOrder->items()->create([
            'line_number' => 1,
            'item_type' => 'valve',
            'item_id' => $dimension->getKey(),
            'valve_model_id' => $model->getKey(),
            'valve_dimension_id' => $dimension->getKey(),
            'item_snapshot' => ['type' => 'valve', 'model_name' => $model->name],
            'description' => 'Gate Valve DN100',
            'quantity' => 2,
            'unit' => 'Nos',
            'unit_price' => 100,
            'discount_percentage' => 10,
            'discount_amount' => 20,
            'tax_percentage' => 18,
            'tax_amount' => 32.40,
            'line_total' => 212.40,
            'delivery_date' => '2026-12-31',
            'supply_type' => 'purchase',
        ]);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->post(route('tenant.purchase-orders.convert-to-sales-order', $purchaseOrder))
            ->assertRedirect();

        tenancy()->initialize($tenant);
        $salesOrder = SalesOrder::with('items')->firstOrFail();
        $this->assertSame('draft', $salesOrder->status);
        $this->assertSame($supplier->getKey(), $salesOrder->customer_id);
        $this->assertSame('PO-2026-0001', $salesOrder->customer_po_number);
        $this->assertSame('2026-12-31', $salesOrder->requested_delivery_date?->toDateString());
        $this->assertSame('212.40', $salesOrder->grand_total);
        $this->assertSame('Gate Valve DN100', $salesOrder->items->first()->description);
        $this->assertSame($model->getKey(), $salesOrder->items->first()->valve_model_id);
        $this->assertSame($dimension->getKey(), $salesOrder->items->first()->valve_dimension_id);

        $this->assertDatabaseCount('purchase_order_sales_order_references', 1);
        $this->assertDatabaseHas('purchase_order_sales_order_references', [
            'purchase_order_id' => $purchaseOrder->getKey(),
            'sales_order_id' => $salesOrder->getKey(),
        ]);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->post(route('tenant.purchase-orders.convert-to-sales-order', $purchaseOrder))
            ->assertRedirect(route('tenant.sales-orders.edit', $salesOrder));

        tenancy()->initialize($tenant);
        $this->assertDatabaseCount('sales_orders', 1);
        $this->assertDatabaseCount('purchase_order_sales_order_references', 1);
        tenancy()->end();
    }

    public function test_sales_order_can_be_converted_to_a_draft_purchase_order_without_duplicates(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$customer, $model, $dimension] = $this->createReferences($tenant);

        tenancy()->initialize($tenant);
        $salesOrder = SalesOrder::create([
            'order_number' => 'SO-2026-0001',
            'customer_id' => $customer->getKey(),
            'customer_name' => $customer->name,
            'customer_code' => $customer->code,
            'customer_snapshot' => $customer->only(['name', 'code']),
            'customer_po_number' => 'CUSTOMER-PO',
            'project_reference' => 'PROJECT-1',
            'order_date' => '2026-12-01',
            'requested_delivery_date' => '2026-12-31',
            'status' => 'approved',
            'notes' => 'Source order notes.',
            'grand_total' => 212.40,
            'created_by_user_id' => $user->getKey(),
        ]);
        $salesOrder->items()->create([
            'line_number' => 1,
            'valve_model_id' => $model->getKey(),
            'valve_dimension_id' => $dimension->getKey(),
            'valve_snapshot' => ['model_name' => $model->name],
            'description' => 'Gate Valve DN100',
            'quantity' => 2,
            'unit' => 'Nos',
            'unit_price' => 100,
            'discount_percentage' => 10,
            'discount_amount' => 20,
            'tax_percentage' => 18,
            'tax_amount' => 32.40,
            'line_total' => 212.40,
            'delivery_date' => '2026-12-31',
            'fulfilment_type' => 'outsourcing',
        ]);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->get(route('tenant.sales-orders.show', $salesOrder))
            ->assertOk()
            ->assertSee('Create purchase order');
        $this->actingAs($user, 'web')
            ->getJson(route('tenant.sales-orders.data'))
            ->assertOk()
            ->assertJsonPath('data.0.can_create_purchase_order', true);

        $this->actingAs($user, 'web')
            ->post(route('tenant.sales-orders.convert-to-purchase-order', $salesOrder))
            ->assertRedirect();

        tenancy()->initialize($tenant);
        $purchaseOrder = PurchaseOrder::with('items')->firstOrFail();
        $this->assertSame('draft', $purchaseOrder->status);
        $this->assertSame($customer->getKey(), $purchaseOrder->supplier_id);
        $this->assertSame('2026-12-31', $purchaseOrder->expected_delivery_date?->toDateString());
        $this->assertSame('212.40', $purchaseOrder->grand_total);
        $this->assertSame('Gate Valve DN100', $purchaseOrder->items->first()->description);
        $this->assertSame('valve', $purchaseOrder->items->first()->item_type);
        $this->assertSame('outsourcing', $purchaseOrder->items->first()->supply_type);

        $this->assertDatabaseCount('sales_order_purchase_order_references', 1);
        $this->assertDatabaseHas('sales_order_purchase_order_references', [
            'sales_order_id' => $salesOrder->getKey(),
            'purchase_order_id' => $purchaseOrder->getKey(),
        ]);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->post(route('tenant.sales-orders.convert-to-purchase-order', $salesOrder))
            ->assertRedirect(route('tenant.purchase-orders.edit', $purchaseOrder));

        tenancy()->initialize($tenant);
        $this->assertDatabaseCount('purchase_orders', 1);
        $this->assertDatabaseCount('sales_order_purchase_order_references', 1);
        tenancy()->end();
    }

    public function test_draft_sales_order_cannot_be_converted_to_a_purchase_order(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$customer] = $this->createReferences($tenant);

        tenancy()->initialize($tenant);
        $salesOrder = SalesOrder::create([
            'order_number' => 'SO-2026-0001',
            'customer_id' => $customer->getKey(),
            'customer_name' => $customer->name,
            'customer_code' => $customer->code,
            'customer_snapshot' => $customer->only(['name', 'code']),
            'order_date' => '2026-12-01',
            'status' => 'draft',
            'created_by_user_id' => $user->getKey(),
        ]);
        tenancy()->end();

        $showUrl = route('tenant.sales-orders.show', $salesOrder);
        $message = 'A purchase order cannot be created from a draft sales order. Approve the sales order first.';

        $this->actingAs($user, 'web')
            ->get($showUrl)
            ->assertOk()
            ->assertDontSee('Create purchase order');
        $this->actingAs($user, 'web')
            ->getJson(route('tenant.sales-orders.data'))
            ->assertOk()
            ->assertJsonPath('data.0.can_create_purchase_order', false);
        $this->actingAs($user, 'web')
            ->from($showUrl)
            ->followingRedirects()
            ->post(route('tenant.sales-orders.convert-to-purchase-order', $salesOrder))
            ->assertOk()
            ->assertSee($message);
        $this->actingAs($user, 'web')
            ->from(route('tenant.sales-orders.index'))
            ->followingRedirects()
            ->post(route('tenant.sales-orders.convert-to-purchase-order', $salesOrder))
            ->assertOk()
            ->assertSee($message);

        tenancy()->initialize($tenant);
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('sales_order_purchase_order_references', 0);
        tenancy()->end();
    }

    private function createReferences(Tenant $tenant): array
    {
        tenancy()->initialize($tenant);
        $customer = Customer::create([
            'name' => 'Flow Control Industries',
            'code' => 'FCI-001',
            'is_active' => true,
        ]);
        $model = ValveModel::create([
            'name' => 'Gate Valve',
            'valve_category' => 'Manual Isolation',
            'valve_type' => 'Gate',
            'design_standard' => 'API 600',
            'testing_standard' => 'API 598',
            'is_active' => true,
        ]);
        $dimension = ValveDimension::create([
            'valve_model_id' => $model->getKey(),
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
        $tenant = Tenant::factory()->create(['company_name' => 'Conversion Company']);
        $user = User::create([
            'tenant_id' => $tenant->tenant_uid,
            'name' => 'Conversion User',
            'email' => 'conversion-'.str_replace('-', '', $tenant->tenant_uid).'@example.test',
            'password' => 'secure-password',
            'role' => 'admin',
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
