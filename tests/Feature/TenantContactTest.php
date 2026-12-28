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

class TenantContactTest extends TestCase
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

    public function test_tenant_sales_user_can_create_a_contact_with_optional_fields_left_blank(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);

        $this->actingAs($sales, 'web')->get(route('tenant.contacts.index'))->assertOk();
        $this->actingAs($sales, 'web')->get(route('tenant.contacts.create'))->assertOk();

        $this->actingAs($sales, 'web')
            ->post(route('tenant.contacts.store'), [
                'name' => 'Precision Castings',
            ])
            ->assertRedirect(route('tenant.contacts.index'))
            ->assertSessionHas('status', 'Contact created.');

        tenancy()->initialize($tenant);
        $contact = Customer::where('name', 'Precision Castings')->firstOrFail();
        $this->assertNull($contact->email);
        $this->assertTrue($contact->is_active);
        tenancy()->end();
    }

    public function test_contact_creation_requires_only_the_name(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        $this->actingAs($user, 'web')
            ->post(route('tenant.contacts.store'), [
                'email' => 'buyer@example.test',
                'phone' => '9876543210',
            ])
            ->assertSessionHasErrors('name');

        tenancy()->initialize($tenant);
        $this->assertSame(0, Customer::count());
        tenancy()->end();
    }

    public function test_contact_lookup_supports_tom_select_search_and_excludes_inactive_contacts(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        Customer::create([
            'name' => 'Flow Control Industries',
            'code' => 'FCI-001',
            'gstin' => '24AABCG1234A1Z9',
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'billing_address' => '123 Industrial Estate',
            'shipping_address' => '456 Dispatch Yard',
            'is_active' => true,
        ]);
        Customer::create([
            'name' => 'Inactive Flow Partner',
            'code' => 'IFP-001',
            'is_active' => false,
        ]);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->getJson(route('tenant.contacts.lookup', ['q' => 'flow']))
            ->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.text', 'Flow Control Industries — FCI-001')
            ->assertJsonPath('results.0.state_code', '24')
            ->assertJsonPath('results.0.state_name', 'Gujarat')
            ->assertJsonPath('results.0.billing_address', '123 Industrial Estate')
            ->assertJsonPath('results.0.shipping_address', '456 Dispatch Yard');
    }

    public function test_contact_quick_create_returns_json_and_resolves_state(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        $this->actingAs($user, 'web')
            ->postJson(route('tenant.contacts.store'), [
                'name' => 'New Gujarat Customer',
                'gstin' => '24AABCG1234A1Z9',
                'state_code' => '24',
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('contact.name', 'New Gujarat Customer')
            ->assertJsonPath('contact.state_code', '24')
            ->assertJsonPath('contact.state_name', 'Gujarat');

        tenancy()->initialize($tenant);
        $contact = Customer::where('name', 'New Gujarat Customer')->firstOrFail();
        $this->assertSame('24', $contact->state_code);
        $this->assertSame('Gujarat', $contact->state_name);
        tenancy()->end();
    }

    public function test_contact_names_and_codes_must_be_unique(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        $this->createContact($tenant);

        $this->actingAs($user, 'web')
            ->post(route('tenant.contacts.store'), [
                'name' => 'Flow Control Industries',
                'code' => 'DIFFERENT-CODE',
            ])
            ->assertSessionHasErrors('name');

        $this->actingAs($user, 'web')
            ->post(route('tenant.contacts.store'), [
                'name' => 'Different Contact',
                'code' => 'FCI-001',
            ])
            ->assertSessionHasErrors('code');

        tenancy()->initialize($tenant);
        $this->assertSame(1, Customer::count());
        tenancy()->end();
    }

    public function test_soft_deleted_contact_does_not_block_editing_an_active_contact(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        $contact = $this->createContact($tenant);

        tenancy()->initialize($tenant);
        Customer::create(['name' => 'Archived Flow Industries', 'code' => 'ARCHIVED-001'])->delete();
        $contact->update([
            'name' => 'Archived Flow Industries',
            'code' => 'ARCHIVED-001',
        ]);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->put(route('tenant.contacts.update', $contact), [
                'name' => 'Archived Flow Industries',
                'code' => 'ARCHIVED-001',
                'contact_name' => 'Updated owner',
                'is_active' => 1,
            ])
            ->assertRedirect(route('tenant.contacts.show', $contact));
    }

    public function test_tenant_user_can_view_and_update_a_contact(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        $contact = $this->createContact($tenant);

        $this->actingAs($user, 'web')
            ->get(route('tenant.contacts.show', $contact))
            ->assertOk()
            ->assertSee('Flow Control Industries');

        $this->actingAs($user, 'web')
            ->put(route('tenant.contacts.update', $contact), [
                'name' => 'Flow Control Industries Pvt Ltd',
                'code' => 'FCI-001',
                'contact_name' => 'Dhruv Patel',
                'email' => 'dhruv@example.test',
                'phone' => '9876543210',
                'is_active' => 0,
            ])
            ->assertRedirect(route('tenant.contacts.show', $contact));

        tenancy()->initialize($tenant);
        $contact->refresh();
        $this->assertSame('Flow Control Industries Pvt Ltd', $contact->name);
        $this->assertSame('Dhruv Patel', $contact->contact_name);
        $this->assertFalse($contact->is_active);
        tenancy()->end();
    }

    public function test_contact_detail_shows_related_order_metrics_and_scoped_ajax_listings(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        $customer = $this->createContact($tenant);

        tenancy()->initialize($tenant);
        $otherCustomer = Customer::create([
            'name' => 'Other Contact',
            'code' => 'OTHER-001',
        ]);
        SalesOrder::create([
            'order_number' => 'SO-CUSTOMER-1',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_code' => $customer->code,
            'customer_snapshot' => $customer->only(['name', 'code']),
            'order_date' => '2026-12-01',
            'status' => 'approved',
            'grand_total' => 118.50,
            'created_by_user_id' => 1,
        ]);
        SalesOrder::create([
            'order_number' => 'SO-OTHER-1',
            'customer_id' => $otherCustomer->id,
            'customer_name' => $otherCustomer->name,
            'customer_code' => $otherCustomer->code,
            'customer_snapshot' => $otherCustomer->only(['name', 'code']),
            'order_date' => '2026-12-02',
            'status' => 'approved',
            'grand_total' => 999.99,
            'created_by_user_id' => 1,
        ]);
        PurchaseOrder::create([
            'order_number' => 'PO-CUSTOMER-1',
            'supplier_id' => $customer->id,
            'supplier_name' => $customer->name,
            'supplier_code' => $customer->code,
            'supplier_snapshot' => $customer->only(['name', 'code']),
            'order_date' => '2026-12-01',
            'status' => 'approved',
            'grand_total' => 250.75,
            'created_by_user_id' => 1,
        ]);
        PurchaseOrder::create([
            'order_number' => 'PO-OTHER-1',
            'supplier_id' => $otherCustomer->id,
            'supplier_name' => $otherCustomer->name,
            'supplier_code' => $otherCustomer->code,
            'supplier_snapshot' => $otherCustomer->only(['name', 'code']),
            'order_date' => '2026-12-02',
            'status' => 'approved',
            'grand_total' => 999.99,
            'created_by_user_id' => 1,
        ]);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->get(route('tenant.contacts.show', $customer))
            ->assertOk()
            ->assertSee('Sales order value')
            ->assertSee('118.50')
            ->assertSee('Purchase order value')
            ->assertSee('250.75')
            ->assertDontSee('999.99');

        $this->actingAs($user, 'web')
            ->getJson(route('tenant.contacts.sales-orders.data', $customer))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_number', 'SO-CUSTOMER-1');

        $this->actingAs($user, 'web')
            ->getJson(route('tenant.contacts.purchase-orders.data', $customer))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_number', 'PO-CUSTOMER-1');
    }

    public function test_contact_listing_supports_search_and_rejects_unsafe_ordering(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        $this->createContact($tenant);

        $this->actingAs($user, 'web')
            ->getJson(route('tenant.contacts.data', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'search' => ['value' => 'flow'],
                'order' => [['column' => 0, 'dir' => 'asc']],
            ]))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.name', 'Flow Control Industries');

        $this->actingAs($user, 'web')
            ->getJson(route('tenant.contacts.data', [
                'order' => [['column' => 'name desc; drop table customers', 'dir' => 'asc']],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('order.0.column');
    }

    public function test_contact_from_another_tenant_is_not_visible(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        [$otherTenant] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        $this->prepareTenantDatabase($otherTenant);
        $contact = $this->createContact($tenant);

        $this->actingAs($user, 'web')
            ->get(route('tenant.contacts.show', $contact))
            ->assertOk();

        tenancy()->initialize($otherTenant);
        Customer::create(['name' => 'First tenant B contact']);
        $otherContact = Customer::create(['name' => 'Other tenant contact']);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->get(route('tenant.contacts.show', $otherContact))
            ->assertNotFound();
    }

    private function createContact(Tenant $tenant): Customer
    {
        tenancy()->initialize($tenant);
        $contact = Customer::create([
            'name' => 'Flow Control Industries',
            'code' => 'FCI-001',
        ]);
        tenancy()->end();

        return $contact;
    }

    private function createTenantUser(string $role = 'admin'): array
    {
        $tenant = Tenant::factory()->create([
            'company_name' => 'Contact Test Company',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->tenant_uid,
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.str_replace('-', '', $tenant->tenant_uid).'@example.test',
            'password' => 'secure-password',
            'role' => $role,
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
