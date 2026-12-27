<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\TaxGroup;
use App\Models\Tenant;
use App\Models\User;
use App\Models\ValveDimension;
use App\Models\ValveModel;
use Database\Seeders\TenantDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantOrderGstSnapshotTest extends TestCase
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

    public function test_sales_order_saves_nested_cgst_sgst_snapshots_and_remains_immutable_when_tax_group_changes(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        DB::connection('tenant')->table('company_settings')->where('id', 1)->update([
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'tax_id_gst' => '24AABCA1234A1Z5',
        ]);
        $customer = Customer::create([
            'name' => 'Gujarat Process Valves',
            'gstin' => '24AABCG1234A1Z9',
            'state_code' => '24',
            'state_name' => 'Gujarat',
        ]);
        $gst18 = TaxGroup::where('code', 'GST_18')->firstOrFail();
        $model = ValveModel::create([
            'name' => 'API 600 Gate Valve',
            'valve_category' => 'Manual Isolation',
            'valve_type' => 'Gate',
            'design_standard' => 'API 600',
            'testing_standard' => 'API 598',
            'hsn_code' => '84818030',
            'default_tax_group_id' => $gst18->id,
            'is_active' => true,
        ]);
        $dimension = ValveDimension::create([
            'valve_model_id' => $model->id,
            'size_inch' => '4"',
            'size_dn' => 'DN100',
            'pressure_class' => 'Class 150',
            'end_connection' => 'RF',
        ]);
        tenancy()->end();

        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.store'), [
            'customer_id' => $customer->id,
            'order_date' => '2026-12-18',
            'tax_supply_type' => 'export',
            'place_of_supply' => '99 - Manually submitted value',
            'action' => 'approve',
            'items' => [[
                'valve_selection' => $model->id.':'.$dimension->id,
                'description' => 'Gate Valve DN100',
                'quantity' => 2,
                'unit' => 'Nos',
                'unit_price' => 1000,
                'discount_percentage' => 10,
                'fulfilment_type' => 'manufacturing',
            ]],
        ])->assertRedirect();

        tenancy()->initialize($tenant);
        $salesOrder = SalesOrder::with('items.taxes')->firstOrFail();
        $this->assertSame('intra_state', $salesOrder->tax_supply_type);
        $this->assertSame('24 - Gujarat', $salesOrder->place_of_supply);
        $this->assertSame('2000.00', $salesOrder->subtotal);
        $this->assertSame('200.00', $salesOrder->discount_total);
        $this->assertSame('1800.00', $salesOrder->taxable_total);
        $this->assertSame('324.00', $salesOrder->tax_total);
        $this->assertSame('2124.00', $salesOrder->grand_total);
        $this->assertCount(2, $salesOrder->tax_summary);
        $this->assertSame('CGST', $salesOrder->tax_summary[0]['code']);
        $this->assertEquals(162.0, $salesOrder->tax_summary[0]['tax_amount']);
        $this->assertSame('SGST', $salesOrder->tax_summary[1]['code']);
        $this->assertEquals(162.0, $salesOrder->tax_summary[1]['tax_amount']);

        $item = $salesOrder->items->first();
        $this->assertSame('84818030', $item->hsn_code);
        $this->assertSame($gst18->id, $item->tax_group_id);
        $this->assertSame('GST 18%', $item->tax_group_name);
        $this->assertSame('1800.00', $item->taxable_amount);
        $this->assertSame('18.00', $item->tax_percentage);
        $this->assertSame('324.00', $item->tax_amount);
        $this->assertCount(2, $item->taxes);

        // Now mutate and soft-delete the live TaxGroup + components
        $gst18->components()->update(['rate' => 25.00]);
        $gst18->update(['name' => 'Modified GST 50%', 'total_rate' => 50.00]);
        $gst18->delete();
        tenancy()->end();

        // Show page & PDF must still display original 9% CGST + 9% SGST (324.00)
        $this->actingAs($user, 'web')
            ->get(route('tenant.sales-orders.show', $salesOrder->id))
            ->assertOk()
            ->assertSee('84818030')
            ->assertSee('CGST 9.00% + SGST 9.00%')
            ->assertSee('162.00')
            ->assertSee('2,124.00');

        $this->actingAs($user, 'web')
            ->get(route('tenant.sales-orders.pdf', $salesOrder->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_inter_state_purchase_order_saves_igst_and_converts_to_sales_order_with_tax_snapshots(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        DB::connection('tenant')->table('company_settings')->where('id', 1)->update([
            'state_code' => '24',
            'state_name' => 'Gujarat',
        ]);
        $supplier = Customer::create([
            'name' => 'Pune Forgings Ltd',
            'gstin' => '27AABCP1234C1Z2',
            'state_code' => '27',
            'state_name' => 'Maharashtra',
        ]);
        $gst12 = TaxGroup::where('code', 'GST_12')->firstOrFail();
        $material = Material::create([
            'code' => 'A105-FORGE',
            'name' => 'Carbon Steel Forging',
            'category' => 'Body/Bonnet',
            'hsn_code' => '7307',
            'default_tax_group_id' => $gst12->id,
            'is_active' => true,
        ]);
        tenancy()->end();

        // Form renders HSN and tax slab controls
        $this->actingAs($user, 'web')
            ->get(route('tenant.purchase-orders.create'))
            ->assertOk()
            ->assertDontSee('GST supply type')
            ->assertDontSee('Place of supply')
            ->assertDontSee('name="tax_supply_type"', false)
            ->assertDontSee('name="place_of_supply"', false)
            ->assertSee('HSN / SAC')
            ->assertSee('Tax slab')
            ->assertSee('data-load-url="'.route('tenant.contacts.lookup').'"', false)
            ->assertSee('data-open-modal="supplier-quick-create-modal"', false)
            ->assertSee('Create supplier')
            ->assertSee('tomselect.setValue', false)
            ->assertSee('itemTaxGroupId', false);

        $this->actingAs($user, 'web')->post(route('tenant.purchase-orders.store'), [
            'supplier_id' => $supplier->id,
            'order_date' => '2026-12-18',
            'action' => 'approve',
            'items' => [[
                'item_selection' => 'material:'.$material->id,
                'description' => 'A105-FORGE / Carbon Steel Forging',
                'quantity' => 5,
                'unit' => 'Nos',
                'unit_price' => 400,
                'discount_percentage' => 0,
                'tax_group_id' => $gst12->id,
                'supply_type' => 'purchase',
            ]],
        ])->assertRedirect();

        tenancy()->initialize($tenant);
        $purchaseOrder = PurchaseOrder::with('items.taxes')->firstOrFail();
        $this->assertSame('inter_state', $purchaseOrder->tax_supply_type);
        $this->assertSame('27 - Maharashtra', $purchaseOrder->place_of_supply);
        $this->assertSame('2000.00', $purchaseOrder->taxable_total);
        $this->assertSame('240.00', $purchaseOrder->tax_total);
        $this->assertSame('2240.00', $purchaseOrder->grand_total);
        $this->assertCount(1, $purchaseOrder->tax_summary);
        $this->assertSame('IGST', $purchaseOrder->tax_summary[0]['code']);

        $poItem = $purchaseOrder->items->first();
        // HSN auto-resolved from material when omitted
        $this->assertSame('7307', $poItem->hsn_code);
        $this->assertCount(1, $poItem->taxes);
        $this->assertSame('IGST', $poItem->taxes->first()->component_code);
        $this->assertSame('240.00', $poItem->taxes->first()->tax_amount);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->get(route('tenant.purchase-orders.show', $purchaseOrder->id))
            ->assertOk()
            ->assertSee('IGST 12.00%')
            ->assertSee('7307');

        $this->actingAs($user, 'web')
            ->get(route('tenant.purchase-orders.pdf', $purchaseOrder->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Convert PO -> SO and verify HSN + tax_group_id + nested taxes carry over
        $this->actingAs($user, 'web')
            ->post(route('tenant.purchase-orders.convert-to-sales-order', $purchaseOrder->id))
            ->assertRedirect();

        tenancy()->initialize($tenant);
        $convertedSo = SalesOrder::with('items.taxes')->firstOrFail();
        $this->assertSame('inter_state', $convertedSo->tax_supply_type);
        $this->assertSame('240.00', $convertedSo->tax_total);
        $this->assertSame('7307', $convertedSo->items->first()->hsn_code);
        $this->assertSame($gst12->id, $convertedSo->items->first()->tax_group_id);
        $this->assertCount(1, $convertedSo->items->first()->taxes);
        tenancy()->end();
    }

    private function createTenantUser(): array
    {
        $tenant = Tenant::factory()->create([
            'company_name' => 'Order GST Snapshot Co',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->tenant_uid,
            'name' => 'Admin User',
            'email' => 'admin-'.str_replace('-', '', $tenant->tenant_uid).'@example.test',
            'password' => 'secure-password',
            'role' => 'admin',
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
