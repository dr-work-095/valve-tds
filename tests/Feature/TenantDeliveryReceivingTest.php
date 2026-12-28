<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\TenantDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantDeliveryReceivingTest extends TestCase
{
    use RefreshDatabase;

    private array $files = [];

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        DB::purge('tenant');
        foreach ($this->files as $p) {
            if (file_exists($p)) {
                unlink($p);
            }
        }
        parent::tearDown();
    }

    public function test_delivery_receipt_flow_and_reports(): void
    {
        [$tenant,$user] = $this->makeTenant('DR Plant');
        $this->prepare($tenant);
        tenancy()->initialize($tenant);
        $partner = Customer::create(['name' => 'Apex Valves', 'code' => 'APX-01', 'is_active' => true]);
        $so = SalesOrder::create(['order_number' => 'SO-2026-0010', 'customer_id' => $partner->id, 'customer_name' => 'Apex Valves', 'customer_code' => 'APX-01', 'customer_snapshot' => [], 'order_date' => now()->subDays(5)->toDateString(), 'requested_delivery_date' => now()->addDays(2)->toDateString(), 'status' => 'ready_for_dispatch', 'subtotal' => 1000, 'tax_total' => 0, 'grand_total' => 1000, 'created_by_user_id' => $user->id]);
        $soItem = $so->items()->create(['line_number' => 1, 'description' => 'Gate Valve', 'quantity' => 10, 'unit' => 'Nos', 'unit_price' => 100, 'line_total' => 1000, 'fulfilment_type' => 'manufacturing', 'delivery_date' => now()->addDays(2)->toDateString()]);
        $po = PurchaseOrder::create(['order_number' => 'PO-2026-0010', 'supplier_id' => $partner->id, 'supplier_name' => 'Apex Valves', 'supplier_code' => 'APX-01', 'supplier_snapshot' => [], 'order_date' => now()->subDays(5)->toDateString(), 'expected_delivery_date' => now()->addDays(2)->toDateString(), 'status' => 'approved', 'subtotal' => 600, 'grand_total' => 600, 'created_by_user_id' => $user->id]);
        $poItem = $po->items()->create(['line_number' => 1, 'item_type' => 'material', 'description' => 'Casting', 'quantity' => 10, 'unit' => 'Kg', 'unit_price' => 60, 'line_total' => 600, 'supply_type' => 'purchase', 'delivery_date' => now()->addDays(2)->toDateString()]);
        tenancy()->end();
        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.deliveries.store', $so), ['delivery_date' => now()->subDays(1)->toDateString(), 'lines' => [['item_id' => $soItem->id, 'quantity' => 4]]])->assertRedirect(route('tenant.sales-orders.show', $so));
        tenancy()->initialize($tenant);
        $soItem->refresh();
        $this->assertEquals(4.0, (float) $soItem->delivered_quantity);
        $this->assertEquals('partially_delivered', $soItem->fulfilment_status);
        tenancy()->end();
        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.deliveries.store', $so), ['delivery_date' => now()->toDateString(), 'lines' => [['item_id' => $soItem->id, 'quantity' => 7]]])->assertSessionHasErrors('lines');
        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.deliveries.store', $so), ['delivery_date' => now()->subDays(1)->toDateString(), 'lines' => [['item_id' => $soItem->id, 'quantity' => 6]]])->assertRedirect();
        tenancy()->initialize($tenant);
        $this->assertEquals('dispatched', $so->fresh()->status);
        tenancy()->end();
        $this->actingAs($user, 'web')->post(route('tenant.purchase-orders.receipts.store', $po), ['received_date' => now()->subDays(1)->toDateString(), 'lines' => [['item_id' => $poItem->id, 'accepted' => 6, 'rejected' => 2]]])->assertRedirect();
        tenancy()->initialize($tenant);
        $poItem->refresh();
        $this->assertEquals(6.0, (float) $poItem->received_quantity);
        $this->assertEquals(2.0, (float) $poItem->rejected_quantity);
        $this->assertEquals('partially_received', $poItem->receiving_status);
        tenancy()->end();
        $this->actingAs($user, 'web')->get(route('tenant.reports.orders.delivery-receiving'))->assertOk()->assertSee('Items still to send')->assertSee('Items still to receive')->assertSee('Delivered on time');
        $csv = $this->actingAs($user, 'web')->get(route('tenant.reports.orders.export.csv', ['section' => 'pending-receipts']));
        $csv->assertOk();
        $this->assertStringContainsString('Still to Receive', $csv->streamedContent());
        $this->actingAs($user, 'web')->get(route('tenant.reports.orders.export.pdf', ['tab' => 'delivery-receiving']))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_over_delivery_allowed_within_configured_limit(): void
    {
        [$tenant,$user] = $this->makeTenant('Limit Plant');
        $this->prepare($tenant);
        tenancy()->initialize($tenant);
        DB::connection('tenant')->table('company_settings')->updateOrInsert(['id' => 1], ['company_name' => 'Limit Plant', 'allow_over_delivery' => 1, 'over_delivery_limit_percent' => 10, 'updated_at' => now()]);
        $partner = Customer::create(['name' => 'Beta', 'code' => 'B-01', 'is_active' => true]);
        $so = SalesOrder::create(['order_number' => 'SO-2026-0020', 'customer_id' => $partner->id, 'customer_name' => 'Beta', 'customer_code' => 'B-01', 'customer_snapshot' => [], 'order_date' => now()->subDays(3)->toDateString(), 'status' => 'ready_for_dispatch', 'grand_total' => 1000, 'created_by_user_id' => $user->id]);
        $item = $so->items()->create(['line_number' => 1, 'description' => 'Valve', 'quantity' => 100, 'unit' => 'Nos', 'unit_price' => 10, 'line_total' => 1000, 'fulfilment_type' => 'trading']);
        tenancy()->end();
        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.deliveries.store', $so), ['delivery_date' => now()->toDateString(), 'lines' => [['item_id' => $item->id, 'quantity' => 105]]])->assertRedirect();
        tenancy()->initialize($tenant);
        $this->assertEquals(105.0, (float) $item->fresh()->delivered_quantity);
        tenancy()->end();
        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.deliveries.store', $so), ['delivery_date' => now()->toDateString(), 'lines' => [['item_id' => $item->id, 'quantity' => 10]]])->assertSessionHasErrors('lines');
    }

    public function test_full_delivery_moves_approved_order_through_ready_and_dispatched(): void
    {
        [$tenant, $user] = $this->makeTenant('Approved Delivery Plant');
        $this->prepare($tenant);
        tenancy()->initialize($tenant);
        $partner = Customer::create(['name' => 'Gamma Valves', 'code' => 'GAM-01', 'is_active' => true]);
        $order = SalesOrder::create(['order_number' => 'SO-2026-0030', 'customer_id' => $partner->id, 'customer_name' => 'Gamma Valves', 'customer_code' => 'GAM-01', 'customer_snapshot' => [], 'order_date' => now()->subDays(3)->toDateString(), 'status' => 'approved', 'grand_total' => 100, 'created_by_user_id' => $user->id]);
        $item = $order->items()->create(['line_number' => 1, 'description' => 'Trading Valve', 'quantity' => 10, 'unit' => 'Nos', 'unit_price' => 10, 'line_total' => 100, 'fulfilment_type' => 'trading']);
        tenancy()->end();

        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.deliveries.store', $order), [
            'delivery_date' => now()->toDateString(),
            'lines' => [['item_id' => $item->id, 'quantity' => 10]],
        ])->assertRedirect(route('tenant.sales-orders.show', $order));

        tenancy()->initialize($tenant);
        $this->assertSame('dispatched', $order->fresh()->status);
        $this->assertSame('delivered', $item->fresh()->fulfilment_status);
        tenancy()->end();
    }

    public function test_delivery_is_rejected_during_in_production(): void
    {
        [$tenant, $user] = $this->makeTenant('Production Delivery Plant');
        $this->prepare($tenant);
        tenancy()->initialize($tenant);
        $partner = Customer::create(['name' => 'Delta Valves', 'code' => 'DEL-01', 'is_active' => true]);
        $order = SalesOrder::create(['order_number' => 'SO-2026-0040', 'customer_id' => $partner->id, 'customer_name' => 'Delta Valves', 'customer_code' => 'DEL-01', 'customer_snapshot' => [], 'order_date' => now()->subDays(3)->toDateString(), 'status' => 'in_production', 'grand_total' => 100, 'created_by_user_id' => $user->id]);
        $item = $order->items()->create(['line_number' => 1, 'description' => 'Manufactured Valve', 'quantity' => 10, 'unit' => 'Nos', 'unit_price' => 10, 'line_total' => 100, 'fulfilment_type' => 'manufacturing']);
        tenancy()->end();

        $this->actingAs($user, 'web')->post(route('tenant.sales-orders.deliveries.store', $order), [
            'delivery_date' => now()->toDateString(),
            'lines' => [['item_id' => $item->id, 'quantity' => 10]],
        ])->assertSessionHasErrors('sales_order');

        tenancy()->initialize($tenant);
        $this->assertSame('in_production', $order->fresh()->status);
        $this->assertSame(0.0, (float) $item->fresh()->delivered_quantity);
        tenancy()->end();
    }

    private function makeTenant(string $name): array
    {
        $tenant = Tenant::factory()->create(['company_name' => $name]);
        $user = User::create(['tenant_id' => $tenant->tenant_uid, 'name' => 'DR User', 'email' => 'dr-'.str_replace('-', '', $tenant->tenant_uid).'@example.test', 'password' => 'secure-password', 'role' => 'admin', 'is_active' => true]);

        return [$tenant, $user];
    }

    private function prepare(Tenant $tenant): void
    {
        $path = database_path($tenant->database()->getName());
        $this->files[] = $path;
        file_put_contents($path, '');
        tenancy()->initialize($tenant);
        Artisan::call('migrate', ['--database' => 'tenant', '--path' => database_path('migrations/tenant'), '--realpath' => true, '--force' => true, '--no-interaction' => true]);
        app(TenantDatabaseSeeder::class)->run();
        tenancy()->end();
    }
}
