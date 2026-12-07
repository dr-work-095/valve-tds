<?php

namespace Tests\Feature;

use App\Models\Customer;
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
