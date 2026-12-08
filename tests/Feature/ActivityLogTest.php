<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Material;
use App\Models\Tenant;
use App\Models\User;
use App\Support\UserActivityService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActivityLogTest extends TestCase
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

    public function test_activity_log_stores_module_reference_message_and_creation_time(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);
        $this->travelTo('2026-12-08 10:30:00');

        tenancy()->initialize($tenant);
        $log = ActivityLog::create([
            'user_id' => $user->id,
            'module' => 'sales_order',
            'module_ref_id' => 42,
            'message' => 'Sales order SO-0042 was created.',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'id' => $log->id,
            'user_id' => $user->id,
            'module' => 'sales_order',
            'module_ref_id' => 42,
            'message' => 'Sales order SO-0042 was created.',
        ], 'tenant');
        $this->assertSame('2026-12-08 10:30:00', $log->created_at->format('Y-m-d H:i:s'));
    }

    public function test_activity_log_allows_nullable_module_reference_and_message(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        $log = ActivityLog::create([
            'user_id' => $user->id,
            'module' => null,
            'module_ref_id' => null,
            'message' => null,
        ]);

        $this->assertNull($log->module);
        $this->assertNull($log->module_ref_id);
        $this->assertNull($log->message);
    }

    public function test_activity_log_requires_a_user_id(): void
    {
        [$tenant] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);

        $this->expectException(QueryException::class);

        ActivityLog::create([
            'module' => 'material',
            'message' => 'Material was updated.',
        ]);
    }

    public function test_activity_service_adds_an_activity_to_the_tenant_database(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        $service = app(UserActivityService::class);
        $log = $service->addActivity(
            $user->id,
            'valve',
            17,
            'Valve model VG-17 was updated.',
        );

        $this->assertModelExists($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('valve', $log->module);
        $this->assertSame(17, $log->module_ref_id);
        $this->assertSame('Valve model VG-17 was updated.', $log->message);
    }

    public function test_activity_service_retrieves_activities_newest_first_with_a_limit(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        $service = app(UserActivityService::class);

        $this->travelTo('2026-12-08 10:30:00');
        $oldest = $service->addActivity($user->id, 'material', 1, 'Created.');

        $this->travelTo('2026-12-08 10:31:00');
        $second = $service->addActivity($user->id, 'material', 2, 'Updated.');

        $this->travelTo('2026-12-08 10:32:00');
        $latest = $service->addActivity($user->id, 'material', 3, 'Archived.');

        $activities = $service->getRecentActivities(2);

        expect($activities->pluck('id')->all())->toBe([$latest->id, $second->id]);
        $this->assertNotContains($oldest->id, $activities->pluck('id')->all());
    }

    public function test_activity_service_filters_activities_by_module_reference_and_user(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        tenancy()->initialize($tenant);
        $service = app(UserActivityService::class);
        $matching = $service->addActivity($user->id, 'sales_order', 42, 'Created.');
        $service->addActivity($user->id, 'sales_order', 43, 'Created.');
        $service->addActivity($user->id + 1, 'sales_order', 42, 'Created.');
        $service->addActivity($user->id, 'material', 42, 'Created.');

        $activities = $service->retrieveActivities(
            module: 'sales_order',
            moduleRefId: 42,
            userId: $user->id,
        );

        expect($activities->pluck('id')->all())->toBe([$matching->id]);
    }

    public function test_logout_logs_the_activity_and_resets_tenant_context(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        $this->actingAs($user, 'web')
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertFalse(tenancy()->initialized);

        tenancy()->initialize($tenant);
        $activity = ActivityLog::where('message', 'User logged out.')
            ->where('user_id', $user->id)
            ->first();
        tenancy()->end();

        $this->assertModelExists($activity);
    }

    public function test_material_creation_logs_the_active_status(): void
    {
        [$tenant, $user] = $this->createTenantUser();
        $this->prepareTenantDatabase($tenant);

        $this->actingAs($user, 'web')
            ->post(route('tenant.materials.store'), [
                'code' => 'ACTIVITY-316',
                'name' => 'Activity Stainless',
                'category' => 'Trim/Stem',
                'unit' => 'Kg',
                'is_active' => 1,
            ])
            ->assertRedirect(route('tenant.materials.index'));

        tenancy()->initialize($tenant);
        $material = Material::where('code', 'ACTIVITY-316')->firstOrFail();
        $activity = ActivityLog::where('module', 'material')
            ->where('module_ref_id', $material->id)
            ->firstOrFail();

        expect($activity->user_id)->toBe($user->id)
            ->and($activity->message)->toBe('Material Activity Stainless created as active.');
    }

    private function createTenantUser(): array
    {
        $tenant = Tenant::factory()->create([
            'company_name' => 'North Plant',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->tenant_uid,
            'name' => 'Tenant Admin',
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
        tenancy()->end();
    }
}
