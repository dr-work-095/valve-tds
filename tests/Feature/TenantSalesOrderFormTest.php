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

class TenantSalesOrderFormTest extends TestCase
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

    public function test_sales_order_form_renders_with_dynamic_line_controls(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        Customer::create([
            'name' => 'Flow Control Industries',
            'code' => 'FCI-001',
        ]);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->get(route('tenant.sales-orders.create'))
            ->assertOk()
            ->assertSee('New sales order')
            ->assertSee('Add more')
            ->assertSee('Remove line item')
            ->assertSee('Valve / item selection')
            ->assertSee('data-load-url="'.route('tenant.contacts.lookup').'"', false)
            ->assertSee('data-open-modal="customer-quick-create-modal"', false)
            ->assertSee('Create customer')
            ->assertSee('tomselect.setValue', false)
            ->assertSee('itemTaxGroupId', false)
            ->assertDontSee('GST supply type')
            ->assertDontSee('Place of supply')
            ->assertDontSee('name="tax_supply_type"', false)
            ->assertDontSee('name="place_of_supply"', false)
            ->assertDontSee('Auto from valve model')
            ->assertSee('href="'.route('tenant.sales-orders.create').'"', false)
            ->assertSee('aria-label="Create sales order"', false)
            ->assertSee('href="'.route('tenant.purchase-orders.create').'"', false)
            ->assertSee('aria-label="Create purchase order"', false)
            ->assertSee('href="'.route('tenant.contacts.create').'"', false)
            ->assertSee('aria-label="Create contact"', false)
            ->assertSee('href="'.route('tenant.datasheets.create').'"', false)
            ->assertSee('aria-label="Create datasheet"', false);
    }

    private function createTenantUser(): array
    {
        $tenant = Tenant::factory()->create([
            'company_name' => 'Sales Order Form Company',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->tenant_uid,
            'name' => 'Sales User',
            'email' => 'sales-'.str_replace('-', '', $tenant->tenant_uid).'@example.test',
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
