<?php

namespace Tests\Feature;

use App\Enums\Unit;
use App\Models\Customer;
use App\Models\Material;
use App\Models\State;
use App\Models\TaxGroup;
use App\Models\Tenant;
use App\Models\User;
use App\Models\ValveModel;
use App\Support\IndianGstHelper;
use Database\Seeders\TenantDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantGstMasterFieldsTest extends TestCase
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

    public function test_central_states_table_is_seeded_and_gst_helper_resolves_supply_types(): void
    {
        $gujarat = State::where('code', '24')->first();
        $maharashtra = State::where('code', '27')->first();

        $this->assertNotNull($gujarat);
        $this->assertSame('Gujarat', $gujarat->name);
        $this->assertNotNull($maharashtra);
        $this->assertSame('24 - Gujarat', $gujarat->displayLabel());

        $this->assertSame('24', IndianGstHelper::inferStateCodeFromGstin('24AABCU9603R1ZM'));
        $this->assertNull(IndianGstHelper::inferStateCodeFromGstin('99AABCU9603R1ZM'));
        $this->assertNull(IndianGstHelper::inferStateCodeFromGstin('invalid'));

        $this->assertSame('intra_state', IndianGstHelper::resolveSupplyType('24', '24'));
        $this->assertSame('inter_state', IndianGstHelper::resolveSupplyType('24', '27'));
        $this->assertSame('export', IndianGstHelper::resolveSupplyType('24', '96'));
        $this->assertSame('intra_state', IndianGstHelper::resolveSupplyType(null, '27'));
    }

    public function test_company_settings_persists_state_from_central_states_master(): void
    {
        [$tenant, $admin] = $this->createTenantUser('admin');
        $this->prepareTenantDatabase($tenant);

        $this->actingAs($admin, 'web')
            ->get(route('tenant.settings.edit'))
            ->assertOk()
            ->assertSee('24 - Gujarat');

        $this->actingAs($admin, 'web')
            ->put(route('tenant.settings.update'), [
                'company_name' => 'Apex Valve Works',
                'address' => 'GIDC Vatva, Ahmedabad',
                'tax_id_gst' => '24AABCA1234A1Z5',
                'state_code' => '24',
            ])
            ->assertRedirect(route('tenant.settings.edit'));

        tenancy()->initialize($tenant);
        $settings = DB::connection('tenant')->table('company_settings')->where('id', 1)->first();
        $this->assertSame('24', $settings->state_code);
        $this->assertSame('Gujarat', $settings->state_name);
        tenancy()->end();

        $this->actingAs($admin, 'web')
            ->put(route('tenant.settings.update'), [
                'company_name' => 'Apex Valve Works',
                'state_code' => '99',
            ])
            ->assertSessionHasErrors('state_code');
    }

    public function test_contact_persists_and_displays_central_state(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);

        $this->actingAs($sales, 'web')
            ->get(route('tenant.contacts.create'))
            ->assertOk()
            ->assertSee('27 - Maharashtra')
            ->assertSee('Auto-filled from GSTIN');

        $this->actingAs($sales, 'web')
            ->post(route('tenant.contacts.store'), [
                'name' => 'Mumbai Industrial Corp',
                'gstin' => '27AABCM1234B1Z9',
                'is_active' => '1',
            ])
            ->assertRedirect(route('tenant.contacts.index'));

        tenancy()->initialize($tenant);
        $contact = Customer::where('name', 'Mumbai Industrial Corp')->firstOrFail();
        $this->assertSame('27', $contact->state_code);
        $this->assertSame('Maharashtra', $contact->state_name);
        tenancy()->end();

        $this->actingAs($sales, 'web')
            ->get(route('tenant.contacts.show', $contact->id))
            ->assertOk()
            ->assertSee('27 - Maharashtra');

        $this->actingAs($sales, 'web')
            ->put(route('tenant.contacts.update', $contact->id), [
                'name' => 'Mumbai Industrial Corp',
                'state_code' => '33',
                'is_active' => '1',
            ])
            ->assertRedirect(route('tenant.contacts.show', $contact->id));

        tenancy()->initialize($tenant);
        $contact->refresh();
        $this->assertSame('33', $contact->state_code);
        $this->assertSame('Tamil Nadu', $contact->state_name);
        tenancy()->end();
    }

    public function test_valve_model_and_material_save_hsn_code_and_default_tax_group(): void
    {
        [$tenant, $admin] = $this->createTenantUser('admin');
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        $gst18 = TaxGroup::where('code', 'GST_18')->firstOrFail();
        $gst12 = TaxGroup::where('code', 'GST_12')->firstOrFail();
        tenancy()->end();

        $this->actingAs($admin, 'web')
            ->post(route('tenant.valve-models.store'), [
                'name' => 'API 600 Gate Valve',
                'valve_category' => 'Manual Isolation',
                'valve_type' => 'Gate',
                'design_standard' => 'API 600',
                'testing_standard' => 'API 598',
                'hsn_code' => '84818030',
                'default_tax_group_id' => $gst18->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('tenant.valve-models.index'));

        tenancy()->initialize($tenant);
        $valve = ValveModel::where('name', 'API 600 Gate Valve')->firstOrFail();
        $this->assertSame('84818030', $valve->hsn_code);
        $this->assertSame($gst18->id, $valve->default_tax_group_id);
        tenancy()->end();

        $this->actingAs($admin, 'web')
            ->get(route('tenant.valve-models.show', $valve->id))
            ->assertOk()
            ->assertSee('84818030')
            ->assertSee('GST 18% (18.00%)');

        $this->actingAs($admin, 'web')
            ->post(route('tenant.materials.store'), [
                'code' => 'SS-316-BAR',
                'name' => 'Stainless Steel 316 Bar',
                'category' => 'Trim/Stem',
                'unit' => Unit::Kg->value,
                'hsn_code' => '7222',
                'default_tax_group_id' => $gst12->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('tenant.materials.index'));

        tenancy()->initialize($tenant);
        $material = Material::where('code', 'SS-316-BAR')->firstOrFail();
        $this->assertSame('7222', $material->hsn_code);
        $this->assertSame($gst12->id, $material->default_tax_group_id);
        tenancy()->end();

        $this->actingAs($admin, 'web')
            ->getJson(route('tenant.materials.data', ['search' => ['value' => '7222']]))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.hsn_code', '7222');

        $this->actingAs($admin, 'web')
            ->post(route('tenant.materials.store'), [
                'code' => 'BAD-HSN',
                'category' => 'Trim/Stem',
                'hsn_code' => '12',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('hsn_code');
    }

    private function createTenantUser(string $role = 'admin'): array
    {
        $tenant = Tenant::factory()->create([
            'company_name' => 'GST Master Test Company',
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
