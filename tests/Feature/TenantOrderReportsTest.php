<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\GeneratedDatasheet;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\SalesOrderPurchaseOrderReference;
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

class TenantOrderReportsTest extends TestCase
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

    public function test_all_phase_a_report_tabs_render_metrics_and_exports_work(): void
    {
        [$tenant, $user] = $this->createTenantUser('Reporting Plant');
        $this->prepareTenantDatabase($tenant);
        $this->seedSampleOrders($tenant, $user);

        // Overview tab (A1, A2, A3, A3b)
        $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.index'))
            ->assertOk()
            ->assertSee('Order reports')
            ->assertSee('Sales work progress')
            ->assertSee('SO-2026-0002') // On hold order
            ->assertSee('PO-2026-0001')
            ->assertDontSee('Due Today')
            ->assertDontSee('Next 7 Days');

        // Sales tab (A4-A10)
        $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.sales'))
            ->assertOk()
            ->assertSee('Monthly sales orders and money received')
            ->assertSee('Apex Valves')
            ->assertSee('PRJ-VALVE-99')
            ->assertSee('Gate Valve');

        // Procurement tab (A11-A14)
        $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.procurement'))
            ->assertOk()
            ->assertSee('Monthly purchase summary')
            ->assertSee('Apex Valves')
            ->assertSee('ASTM A216 WCB');

        // Cross-Order tab (A15-A18)
        $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.cross-order'))
            ->assertOk()
            ->assertSee('Profit on sales orders linked to purchase orders')
            ->assertSee('Sales orders still waiting for a purchase order')
            ->assertSee('SO-2026-0003') // Uncovered outsourcing SO
            ->assertSee('Both roles');

        // CSV Export + formula-injection neutralization
        $csvResponse = $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.export.csv', ['section' => 'customers']));
        $csvResponse->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csvBody = $csvResponse->streamedContent();
        $this->assertStringContainsString('Apex Valves', $csvBody);
        $this->assertStringContainsString("'=FORMULA(1+1)", $csvBody);

        // PDF Export
        $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.export.pdf', ['tab' => 'overview']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=order-report-overview.pdf');
    }

    public function test_reports_respect_filters_and_enforce_tenant_isolation(): void
    {
        [$tenantA, $userA] = $this->createTenantUser('Tenant Alpha');
        $this->prepareTenantDatabase($tenantA);
        $this->seedSampleOrders($tenantA, $userA);

        [$tenantB, $userB] = $this->createTenantUser('Tenant Beta');
        $this->prepareTenantDatabase($tenantB);

        // Tenant B must not see Tenant A data
        $this->actingAs($userB, 'web')
            ->get(route('tenant.reports.orders.sales'))
            ->assertOk()
            ->assertDontSee('Apex Valves')
            ->assertDontSee('PRJ-VALVE-99');

        // Filter by project_reference on Tenant A
        $this->actingAs($userA, 'web')
            ->get(route('tenant.reports.orders.sales', ['project_reference' => 'NON-EXISTENT']))
            ->assertOk()
            ->assertSee('No sales orders match the selected filters.')
            ->assertSee('No sales order items found.');
    }

    private function seedSampleOrders(Tenant $tenant, User $user): void
    {
        tenancy()->initialize($tenant);

        $partner = Customer::create([
            'name' => 'Apex Valves',
            'code' => 'APX-01',
            'gstin' => '24ABCDE1234F1Z5',
            'is_active' => true,
        ]);
        $formulaCustomer = Customer::create([
            'name' => '=FORMULA(1+1)',
            'code' => 'FRM-01',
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
        $material = Material::first();

        GeneratedDatasheet::create([
            'created_by_user_id' => $user->getKey(),
            'valve_model_id' => $model->getKey(),
            'document_number' => 'TDS-2026-0001',
            'revision' => 'Rev 0',
            'client_name' => 'Apex Valves',
            'project_reference' => 'PRJ-VALVE-99',
            'selected_specs' => ['notes' => []],
            'status' => 'generated',
        ]);

        // SO 1: In Production, linked to PO
        $so1 = SalesOrder::create([
            'order_number' => 'SO-2026-0001',
            'customer_id' => $partner->getKey(),
            'customer_name' => $partner->name,
            'customer_code' => $partner->code,
            'customer_snapshot' => $partner->only(['name', 'code', 'gstin']),
            'customer_po_number' => 'CPO-100',
            'project_reference' => 'PRJ-VALVE-99',
            'order_date' => now()->subDays(10)->toDateString(),
            'requested_delivery_date' => now()->subDays(2)->toDateString(),
            'status' => 'in_production',
            'subtotal' => 1000,
            'discount_total' => 0,
            'tax_total' => 180,
            'grand_total' => 1180,
            'created_by_user_id' => $user->getKey(),
        ]);
        $so1->items()->create([
            'line_number' => 1,
            'valve_model_id' => $model->getKey(),
            'valve_dimension_id' => $dimension->getKey(),
            'valve_snapshot' => ['model_name' => 'Gate Valve', 'size_dn' => 'DN100', 'size_inch' => '4"', 'pressure_class' => 'Class 150', 'end_connection' => 'Flanged RF'],
            'description' => 'Gate Valve DN100',
            'quantity' => 2,
            'unit' => 'Nos',
            'unit_price' => 500,
            'tax_percentage' => 18,
            'tax_amount' => 180,
            'line_total' => 1180,
            'delivery_date' => now()->subDays(2)->toDateString(),
            'fulfilment_type' => 'manufacturing',
        ]);

        // SO 2: On Hold
        $so2 = SalesOrder::create([
            'order_number' => 'SO-2026-0002',
            'customer_id' => $formulaCustomer->getKey(),
            'customer_name' => $formulaCustomer->name,
            'customer_code' => $formulaCustomer->code,
            'customer_snapshot' => $formulaCustomer->only(['name', 'code']),
            'order_date' => now()->subDays(5)->toDateString(),
            'requested_delivery_date' => now()->addDays(5)->toDateString(),
            'status' => 'on_hold',
            'subtotal' => 500,
            'tax_total' => 90,
            'grand_total' => 590,
            'created_by_user_id' => $user->getKey(),
        ]);
        $so2->items()->create([
            'line_number' => 1,
            'description' => 'Custom Valve Package',
            'quantity' => 1,
            'unit' => 'Lot',
            'unit_price' => 500,
            'tax_percentage' => 18,
            'tax_amount' => 90,
            'line_total' => 590,
            'fulfilment_type' => 'trading',
        ]);

        // SO 3: Approved outsourcing without PO
        $so3 = SalesOrder::create([
            'order_number' => 'SO-2026-0003',
            'customer_id' => $partner->getKey(),
            'customer_name' => $partner->name,
            'customer_code' => $partner->code,
            'customer_snapshot' => $partner->only(['name', 'code']),
            'order_date' => now()->subDays(3)->toDateString(),
            'requested_delivery_date' => now()->addDays(10)->toDateString(),
            'status' => 'approved',
            'subtotal' => 400,
            'tax_total' => 72,
            'grand_total' => 472,
            'created_by_user_id' => $user->getKey(),
        ]);
        $so3->items()->create([
            'line_number' => 1,
            'description' => 'Outsourced Machining',
            'quantity' => 1,
            'unit' => 'Lot',
            'unit_price' => 400,
            'tax_percentage' => 18,
            'tax_amount' => 72,
            'line_total' => 472,
            'fulfilment_type' => 'outsourcing',
        ]);

        // PO 1: Approved, linked to SO 1
        $po1 = PurchaseOrder::create([
            'order_number' => 'PO-2026-0001',
            'supplier_id' => $partner->getKey(),
            'supplier_name' => $partner->name,
            'supplier_code' => $partner->code,
            'supplier_snapshot' => $partner->only(['name', 'code', 'gstin']),
            'order_date' => now()->subDays(8)->toDateString(),
            'expected_delivery_date' => now()->addDays(3)->toDateString(),
            'status' => 'approved',
            'subtotal' => 600,
            'tax_total' => 108,
            'grand_total' => 708,
            'created_by_user_id' => $user->getKey(),
        ]);
        $po1->items()->create([
            'line_number' => 1,
            'item_type' => 'material',
            'item_id' => $material?->getKey(),
            'material_id' => $material?->getKey(),
            'item_snapshot' => $material ? ['type' => 'material', 'code' => $material->code, 'name' => $material->name] : null,
            'description' => 'ASTM A216 WCB Casting',
            'quantity' => 10,
            'unit' => 'Kg',
            'unit_price' => 60,
            'tax_percentage' => 18,
            'tax_amount' => 108,
            'line_total' => 708,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'supply_type' => 'purchase',
        ]);

        SalesOrderPurchaseOrderReference::create([
            'sales_order_id' => $so1->getKey(),
            'purchase_order_id' => $po1->getKey(),
            'created_by_user_id' => $user->getKey(),
        ]);

        tenancy()->end();
    }

    public function test_gst_component_breakdown_and_hsn_summary_reports_and_csv_exports(): void
    {
        [$tenant, $user] = $this->createTenantUser('GST Reporting Plant');
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        DB::connection('tenant')->table('company_settings')->where('id', 1)->update([
            'state_code' => '24',
            'state_name' => 'Gujarat',
        ]);
        $localParty = Customer::create([
            'name' => 'Surat Valves Co',
            'state_code' => '24',
            'state_name' => 'Gujarat',
        ]);
        $interParty = Customer::create([
            'name' => 'Pune Forgings Co',
            'state_code' => '27',
            'state_name' => 'Maharashtra',
        ]);
        $gst18 = TaxGroup::where('code', 'GST_18')->firstOrFail();
        $gst12 = TaxGroup::where('code', 'GST_12')->firstOrFail();
        tenancy()->end();

        // Intra-state SO (CGST 9% + SGST 9% = 180.00)
        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.store'), [
            'customer_id' => $localParty->id,
            'order_date' => '2026-12-18',
            'action' => 'approve',
            'items' => [[
                'description' => 'Ball Valve',
                'hsn_code' => '84818030',
                'quantity' => 1,
                'unit' => 'Nos',
                'unit_price' => 1000,
                'discount_percentage' => 0,
                'tax_group_id' => $gst18->id,
                'fulfilment_type' => 'manufacturing',
            ]],
        ])->assertRedirect();

        // Inter-state PO (IGST 12% = 240.00)
        $this->actingAs($user, 'web')->post(route('tenant.purchase-orders.store'), [
            'supplier_id' => $interParty->id,
            'order_date' => '2026-12-18',
            'action' => 'approve',
            'items' => [[
                'description' => 'Forged Body',
                'hsn_code' => '7307',
                'quantity' => 2,
                'unit' => 'Nos',
                'unit_price' => 1000,
                'discount_percentage' => 0,
                'tax_group_id' => $gst12->id,
                'supply_type' => 'purchase',
            ]],
        ])->assertRedirect();

        $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.sales'))
            ->assertOk()
            ->assertSee('Sales HSN / SAC summary')
            ->assertSee('84818030')
            ->assertSee('90.00');

        $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.procurement'))
            ->assertOk()
            ->assertSee('Purchase HSN / SAC summary')
            ->assertSee('7307')
            ->assertSee('240.00');

        $salesTaxCsv = $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.export.csv', ['section' => 'sales-tax-register']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('CGST,SGST,IGST', $salesTaxCsv);
        $this->assertStringContainsString('18,1,0,1000,90,90,0,180,1180', $salesTaxCsv);

        $salesHsnCsv = $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.export.csv', ['section' => 'sales-hsn-summary']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('84818030,1,1,1000,90,90,0,0,180,1180', $salesHsnCsv);

        $poTaxCsv = $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.export.csv', ['section' => 'purchase-tax-register']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('12,1,0,2000,0,0,240,240,2240', $poTaxCsv);

        $poHsnCsv = $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.export.csv', ['section' => 'purchase-hsn-summary']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('7307,1,2,2000,0,0,240,0,240,2240', $poHsnCsv);

        $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.export.pdf', ['tab' => 'sales']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user, 'web')
            ->get(route('tenant.reports.orders.export.pdf', ['tab' => 'procurement']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    private function createTenantUser(string $companyName): array
    {
        $tenant = Tenant::factory()->create(['company_name' => $companyName]);
        $user = User::create([
            'tenant_id' => $tenant->tenant_uid,
            'name' => 'Report User',
            'email' => 'report-'.str_replace('-', '', $tenant->tenant_uid).'@example.test',
            'password' => 'secure-password',
            'role' => 'sales',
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
