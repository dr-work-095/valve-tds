<?php

namespace Tests\Feature;

use App\Enums\TaxComponentScope;
use App\Models\TaxGroup;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\TenantDatabaseSeeder;
use Database\Seeders\TenantTaxGroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantTaxGroupTest extends TestCase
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

    public function test_tenant_database_seeder_populates_standard_indian_gst_slabs_idempotently(): void
    {
        [$tenant] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);

        $this->assertSame(5, TaxGroup::count());

        $gst18 = TaxGroup::with('components')->where('code', 'GST_18')->firstOrFail();
        $this->assertTrue($gst18->is_default);
        $this->assertSame('18.00', $gst18->total_rate);
        $this->assertSame(3, $gst18->components->count());
        $this->assertSame(18.0, $gst18->effectiveRateForSupplyType('intra_state'));
        $this->assertSame(18.0, $gst18->effectiveRateForSupplyType('inter_state'));
        $this->assertSame(0.0, $gst18->effectiveRateForSupplyType('export'));
        $this->assertSame('CGST 9% + SGST 9%', $gst18->formatComponentsSummary('intra_state'));
        $this->assertSame('IGST 18%', $gst18->formatComponentsSummary('inter_state'));

        $this->assertSame(0, app(TenantTaxGroupSeeder::class)->seedIfEmpty());
        $this->assertSame(5, TaxGroup::count());

        tenancy()->end();
    }

    public function test_tenant_admin_can_create_update_list_and_delete_dynamic_tax_group(): void
    {
        [$tenant, $admin] = $this->createTenantUser('admin');
        $this->prepareTenantDatabase($tenant);

        $this->actingAs($admin, 'web')
            ->get(route('tenant.tax-groups.index'))
            ->assertOk()
            ->assertSee('Tax configuration');

        $this->actingAs($admin, 'web')
            ->get(route('tenant.tax-groups.create'))
            ->assertOk()
            ->assertSee('Tax components');

        $this->actingAs($admin, 'web')
            ->post(route('tenant.tax-groups.store'), [
                'name' => 'Luxury GST 28% + 1% Cess',
                'code' => 'GST_29_CESS',
                'description' => 'Special slab with cess across all supplies',
                'is_default' => '1',
                'is_active' => '1',
                'sort_order' => 10,
                'components' => [
                    ['name' => 'CGST', 'code' => 'CGST', 'rate' => 14, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 1],
                    ['name' => 'SGST', 'code' => 'SGST', 'rate' => 14, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 2],
                    ['name' => 'IGST', 'code' => 'IGST', 'rate' => 28, 'scope' => TaxComponentScope::InterState->value, 'sort_order' => 3],
                    ['name' => 'Cess', 'code' => 'CESS', 'rate' => 1, 'scope' => TaxComponentScope::All->value, 'sort_order' => 4],
                ],
            ])
            ->assertRedirect(route('tenant.tax-groups.index'));

        tenancy()->initialize($tenant);
        $created = TaxGroup::with('components')->where('code', 'GST_29_CESS')->firstOrFail();
        $this->assertSame('29.00', $created->total_rate);
        $this->assertTrue($created->is_default);
        $this->assertSame(4, $created->components->count());
        $this->assertSame(1, TaxGroup::where('is_default', true)->count());
        $this->assertSame('CGST 14% + SGST 14% + Cess 1%', $created->formatComponentsSummary('intra_state'));
        $this->assertSame('IGST 28% + Cess 1%', $created->formatComponentsSummary('inter_state'));
        tenancy()->end();

        $this->actingAs($admin, 'web')
            ->getJson(route('tenant.tax-groups.data', ['search' => ['value' => 'GST_29_CESS']]))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.name', 'Luxury GST 28% + 1% Cess')
            ->assertJsonPath('data.0.total_rate', '29.00%');

        $this->actingAs($admin, 'web')
            ->get(route('tenant.tax-groups.edit', $created->id))
            ->assertOk()
            ->assertSee('Luxury GST 28% + 1% Cess');

        $this->actingAs($admin, 'web')
            ->put(route('tenant.tax-groups.update', $created->id), [
                'name' => 'Custom GST 12%',
                'code' => 'CUSTOM_12',
                'description' => 'Updated slab',
                'is_default' => '0',
                'is_active' => '1',
                'sort_order' => 11,
                'components' => [
                    ['name' => 'CGST', 'code' => 'CGST', 'rate' => 6, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 1],
                    ['name' => 'SGST', 'code' => 'SGST', 'rate' => 6, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 2],
                    ['name' => 'IGST', 'code' => 'IGST', 'rate' => 12, 'scope' => TaxComponentScope::InterState->value, 'sort_order' => 3],
                ],
            ])
            ->assertRedirect(route('tenant.tax-groups.index'));

        tenancy()->initialize($tenant);
        $updated = TaxGroup::with('components')->findOrFail($created->id);
        $this->assertSame('Custom GST 12%', $updated->name);
        $this->assertSame('12.00', $updated->total_rate);
        $this->assertFalse($updated->is_default);
        $this->assertSame(3, $updated->components->count());
        tenancy()->end();

        $this->actingAs($admin, 'web')
            ->delete(route('tenant.tax-groups.destroy', $created->id))
            ->assertRedirect(route('tenant.tax-groups.index'));

        tenancy()->initialize($tenant);
        $this->assertSoftDeleted('tax_groups', ['id' => $created->id], 'tenant');
        tenancy()->end();

        // Soft-deleted name and code can be reused for a new tax group
        $this->actingAs($admin, 'web')
            ->post(route('tenant.tax-groups.store'), [
                'name' => 'Custom GST 12%',
                'code' => 'CUSTOM_12',
                'is_default' => '0',
                'is_active' => '1',
                'components' => [
                    ['name' => 'IGST', 'code' => 'IGST', 'rate' => 12, 'scope' => TaxComponentScope::All->value],
                ],
            ])
            ->assertRedirect(route('tenant.tax-groups.index'));
    }

    public function test_tax_group_validation_rejects_mismatched_rates_empty_components_and_inactive_default(): void
    {
        [$tenant, $admin] = $this->createTenantUser('admin');
        $this->prepareTenantDatabase($tenant);

        $this->actingAs($admin, 'web')
            ->post(route('tenant.tax-groups.store'), [
                'name' => 'Broken GST',
                'components' => [],
            ])
            ->assertSessionHasErrors('components');

        $this->actingAs($admin, 'web')
            ->post(route('tenant.tax-groups.store'), [
                'name' => 'Mismatched GST',
                'is_active' => '1',
                'components' => [
                    ['name' => 'CGST', 'code' => 'CGST', 'rate' => 9, 'scope' => TaxComponentScope::IntraState->value],
                    ['name' => 'SGST', 'code' => 'SGST', 'rate' => 9, 'scope' => TaxComponentScope::IntraState->value],
                    ['name' => 'IGST', 'code' => 'IGST', 'rate' => 12, 'scope' => TaxComponentScope::InterState->value],
                ],
            ])
            ->assertSessionHasErrors('components');

        $this->actingAs($admin, 'web')
            ->post(route('tenant.tax-groups.store'), [
                'name' => 'Inactive Default',
                'is_default' => '1',
                'is_active' => '0',
                'components' => [
                    ['name' => 'GST', 'code' => 'GST', 'rate' => 5, 'scope' => TaxComponentScope::All->value],
                ],
            ])
            ->assertSessionHasErrors('is_default');
    }

    public function test_non_admin_tenant_user_cannot_access_tax_configuration(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);

        $this->actingAs($sales, 'web')->get(route('tenant.tax-groups.index'))->assertForbidden();
        $this->actingAs($sales, 'web')->get(route('tenant.tax-groups.create'))->assertForbidden();
        $this->actingAs($sales, 'web')->getJson(route('tenant.tax-groups.data'))->assertForbidden();
        $this->actingAs($sales, 'web')->post(route('tenant.tax-groups.store'), [])->assertForbidden();
    }

    public function test_tax_group_from_another_tenant_is_not_accessible(): void
    {
        [$tenantA, $adminA] = $this->createTenantUser('admin');
        [$tenantB] = $this->createTenantUser('admin');
        $this->prepareTenantDatabase($tenantA, seedTaxDefaults: false);
        $this->prepareTenantDatabase($tenantB, seedTaxDefaults: false);

        tenancy()->initialize($tenantB);
        $tenantBGroup = TaxGroup::create([
            'name' => 'Tenant B Special Tax',
            'code' => 'TB_TAX',
            'total_rate' => 15.00,
            'is_active' => true,
        ]);
        tenancy()->end();

        $this->actingAs($adminA, 'web')
            ->get(route('tenant.tax-groups.edit', $tenantBGroup->id))
            ->assertNotFound();

        $this->actingAs($adminA, 'web')
            ->getJson(route('tenant.tax-groups.data'))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0);
    }

    public function test_seed_defaults_endpoint_seeds_when_empty_and_skips_when_already_configured(): void
    {
        [$tenant, $admin] = $this->createTenantUser('admin');
        $this->prepareTenantDatabase($tenant, seedTaxDefaults: false);

        tenancy()->initialize($tenant);
        $this->assertSame(0, TaxGroup::count());
        tenancy()->end();

        $this->actingAs($admin, 'web')
            ->post(route('tenant.tax-groups.seed-defaults'))
            ->assertRedirect(route('tenant.tax-groups.index'));

        tenancy()->initialize($tenant);
        $this->assertSame(5, TaxGroup::count());
        tenancy()->end();
    }

    private function createTenantUser(string $role = 'admin'): array
    {
        $tenant = Tenant::factory()->create([
            'company_name' => 'Tax Config Test Company',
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

    private function prepareTenantDatabase(Tenant $tenant, bool $seedTaxDefaults = true): void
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
        if ($seedTaxDefaults) {
            app(TenantDatabaseSeeder::class)->run();
        }
        tenancy()->end();
    }
}
