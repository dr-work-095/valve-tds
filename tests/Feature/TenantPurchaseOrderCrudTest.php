<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\Tenant;
use App\Models\User;
use App\Models\ValveDimension;
use App\Models\ValveModel;
use Database\Seeders\TenantDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantPurchaseOrderCrudTest extends TestCase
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

    public function test_purchase_order_can_be_created_and_approved_with_master_item_snapshot(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$supplier, $model, $dimension] = $this->createReferences($tenant);

        $response = $this->actingAs($user, 'web')->post(route('tenant.purchase-orders.store'), [
            'supplier_id' => $supplier->id,
            'order_date' => '2026-12-01',
            'expected_delivery_date' => '2026-12-20',
            'action' => 'approve',
            'items' => [[
                'item_selection' => 'valve:'.$model->id.':'.$dimension->id,
                'description' => 'Gate Valve DN100',
                'quantity' => 2,
                'unit' => 'Nos',
                'unit_price' => 100,
                'discount_percentage' => 10,
                'tax_percentage' => 18,
                'supply_type' => 'purchase',
            ]],
        ]);

        tenancy()->initialize($tenant);
        $order = PurchaseOrder::with('items')->firstOrFail();
        $response->assertRedirect(route('tenant.purchase-orders.show', $order));
        $this->assertSame('PO-2026-0001', $order->order_number);
        $this->assertSame('approved', $order->status);
        $this->assertSame('200.00', $order->subtotal);
        $this->assertSame('20.00', $order->discount_total);
        $this->assertSame('32.40', $order->tax_total);
        $this->assertSame('212.40', $order->grand_total);
        $this->assertSame('Gate Valve', $order->items->first()->item_snapshot['model_name']);
        tenancy()->end();
    }

    public function test_draft_purchase_order_can_be_updated_and_soft_deleted(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$supplier, $model, $dimension] = $this->createReferences($tenant);
        $order = $this->createOrder($tenant, $supplier);

        $this->actingAs($user, 'web')->put(route('tenant.purchase-orders.update', $order), [
            'supplier_id' => $supplier->id,
            'order_date' => '2026-12-02',
            'action' => 'draft',
            'notes' => 'Updated requirement',
            'items' => [[
                'item_selection' => 'valve:'.$model->id.':'.$dimension->id,
                'description' => 'Updated valve',
                'quantity' => 3,
                'unit' => 'Nos',
                'unit_price' => 50,
                'tax_percentage' => 18,
                'supply_type' => 'outsourcing',
            ]],
        ])->assertRedirect(route('tenant.purchase-orders.show', $order));

        tenancy()->initialize($tenant);
        $this->assertSame('177.00', $order->fresh()->grand_total);
        $this->assertSame('Updated requirement', $order->fresh()->notes);
        tenancy()->end();

        $this->actingAs($user, 'web')->delete(route('tenant.purchase-orders.destroy', $order))
            ->assertRedirect(route('tenant.purchase-orders.index'));
    }

    public function test_non_draft_purchase_order_cannot_be_updated_or_deleted(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$supplier, $model, $dimension] = $this->createReferences($tenant);
        $order = $this->createOrder($tenant, $supplier);

        tenancy()->initialize($tenant);
        $order->update(['status' => 'approved']);
        tenancy()->end();

        $this->actingAs($user, 'web')->put(route('tenant.purchase-orders.update', $order), [
            'supplier_id' => $supplier->id,
            'order_date' => '2026-12-02',
            'action' => 'draft',
            'notes' => 'Must not be saved',
            'items' => [[
                'item_selection' => 'valve:'.$model->id.':'.$dimension->id,
                'description' => 'Must not be saved',
                'quantity' => 1,
                'unit' => 'Nos',
                'unit_price' => 10,
                'tax_percentage' => 18,
                'supply_type' => 'purchase',
            ]],
        ])->assertForbidden();

        $this->actingAs($user, 'web')
            ->delete(route('tenant.purchase-orders.destroy', $order))
            ->assertForbidden();

        tenancy()->initialize($tenant);
        $order->refresh();
        $this->assertSame('approved', $order->status);
        $this->assertSame('Initial item', $order->items()->firstOrFail()->description);
        $this->assertNull($order->deleted_at);
        tenancy()->end();
    }

    public function test_listing_detail_and_inline_pdf_are_available(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        [$supplier] = $this->createReferences($tenant);
        $order = $this->createOrder($tenant, $supplier);

        $this->actingAs($user, 'web')->get(route('tenant.purchase-orders.index'))->assertOk();
        $this->actingAs($user, 'web')->get(route('tenant.purchase-orders.show', $order))->assertOk()->assertSee('PO-2026-0001');
        $this->actingAs($user, 'web')->get(route('tenant.purchase-orders.pdf', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=PO-2026-0001.pdf');
        $this->actingAs($user, 'web')->getJson(route('tenant.purchase-orders.data', [
            'search' => ['value' => 'PO-2026'],
            'start' => 0,
            'length' => 10,
            'order' => [['column' => 2, 'dir' => 'desc']],
        ]))->assertOk()->assertJsonPath('recordsFiltered', 1);
    }

    private function createOrder(Tenant $tenant, Customer $supplier): PurchaseOrder
    {
        tenancy()->initialize($tenant);
        $order = PurchaseOrder::create([
            'order_number' => 'PO-2026-0001', 'supplier_id' => $supplier->id,
            'supplier_name' => $supplier->name, 'supplier_code' => $supplier->code,
            'supplier_snapshot' => $supplier->only(['name', 'code']), 'order_date' => '2026-12-01',
            'status' => 'draft', 'grand_total' => 100, 'created_by_user_id' => 1,
        ]);
        $order->items()->create(['line_number' => 1, 'description' => 'Initial item', 'quantity' => 1, 'unit' => 'Nos', 'unit_price' => 100, 'line_total' => 100, 'supply_type' => 'purchase']);
        tenancy()->end();

        return $order;
    }

    private function createReferences(Tenant $tenant): array
    {
        tenancy()->initialize($tenant);
        $supplier = Customer::create(['name' => 'Precision Suppliers', 'code' => 'SUP-001']);
        $model = ValveModel::create(['name' => 'Gate Valve', 'valve_category' => 'Manual Isolation', 'valve_type' => 'Gate', 'design_standard' => 'API 600', 'testing_standard' => 'API 598', 'is_active' => true]);
        $dimension = ValveDimension::create(['valve_model_id' => $model->id, 'size_inch' => '4"', 'size_dn' => 'DN100', 'pressure_class' => 'Class 150', 'end_connection' => 'Flanged RF']);
        tenancy()->end();

        return [$supplier, $model, $dimension];
    }

    private function createTenantUser(): array
    {
        $tenant = Tenant::factory()->create(['company_name' => 'Purchase Order Company']);
        $user = User::create(['tenant_id' => $tenant->tenant_uid, 'name' => 'Purchasing User', 'email' => 'poc-'.str_replace('-', '', $tenant->tenant_uid).'@example.test', 'password' => 'secure-password', 'role' => 'admin', 'is_active' => true]);

        return [$tenant, $user];
    }

    private function prepareTenantDatabase(Tenant $tenant): void
    {
        $path = database_path($tenant->database()->getName());
        $this->tenantDatabaseFiles[] = $path;
        file_put_contents($path, '');
        tenancy()->initialize($tenant);
        Artisan::call('migrate', ['--database' => 'tenant', '--path' => database_path('migrations/tenant'), '--realpath' => true, '--force' => true, '--no-interaction' => true]);
        app(TenantDatabaseSeeder::class)->run();
        tenancy()->end();
    }
}
