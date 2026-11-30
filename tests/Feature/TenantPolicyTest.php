<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class TenantPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_manage_any_tenant(): void
    {
        $admin = Admin::create([
            'name' => 'Central Operator',
            'email' => 'operator@example.test',
            'password' => 'secure-password',
        ]);
        $tenant = $this->createTenant('North Plant');

        expect(Gate::forUser($admin)->allows('viewAny', Tenant::class))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('create', Tenant::class))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('view', $tenant))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $tenant))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('changePlan', $tenant))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('retryProvisioning', $tenant))->toBeTrue();
    }

    public function test_sales_can_manage_plans_only_for_tenants_they_created(): void
    {
        $sales = Admin::create([
            'name' => 'Sales Operator',
            'email' => 'sales-operator@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
        ]);
        $tenant = Tenant::create([
            'company_name' => 'Owned Plant',
            'created_by_admin_id' => $sales->getKey(),
            'plan' => 'monthly',
            'status' => 'trial',
        ]);
        $otherTenant = $this->createTenant('Other Plant');

        expect(Gate::forUser($sales)->allows('viewAny', Tenant::class))->toBeTrue()
            ->and(Gate::forUser($sales)->allows('create', Tenant::class))->toBeTrue()
            ->and(Gate::forUser($sales)->allows('view', $tenant))->toBeTrue()
            ->and(Gate::forUser($sales)->allows('changePlan', $tenant))->toBeTrue()
            ->and(Gate::forUser($sales)->allows('update', $tenant))->toBeFalse()
            ->and(Gate::forUser($sales)->allows('retryProvisioning', $tenant))->toBeFalse()
            ->and(Gate::forUser($sales)->allows('view', $otherTenant))->toBeFalse()
            ->and(Gate::forUser($sales)->allows('changePlan', $otherTenant))->toBeFalse();
    }

    private function createTenant(string $companyName): Tenant
    {
        return Tenant::create([
            'company_name' => $companyName,
            'plan' => 'starter',
            'status' => 'trial',
        ]);
    }
}
