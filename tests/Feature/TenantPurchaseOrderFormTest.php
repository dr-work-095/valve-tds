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

class TenantPurchaseOrderFormTest extends TestCase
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

    public function test_purchase_order_form_renders_with_supplier_and_line_controls(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        Customer::create(['name' => 'Precision Suppliers', 'code' => 'SUP-001']);
        tenancy()->end();

        $this->actingAs($user, 'web')
            ->get(route('tenant.purchase-orders.create'))
            ->assertOk()
            ->assertSee('New purchase order')
            ->assertSee('Precision Suppliers')
            ->assertSee('Item')
            ->assertSee('Remove purchase item')
            ->assertSee('Add more');
    }

    private function createTenantUser(): array
    {
        $tenant = Tenant::factory()->create(['company_name' => 'Purchase Order Company']);
        $user = User::create([
            'tenant_id' => $tenant->tenant_uid,
            'name' => 'Purchasing User',
            'email' => 'po-'.str_replace('-', '', $tenant->tenant_uid).'@example.test',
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
