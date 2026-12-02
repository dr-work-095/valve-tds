<?php

namespace Tests\Feature\Providers;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Telescope\Telescope;
use Tests\TestCase;

class TelescopeServiceProviderTest extends TestCase
{
    public function test_active_super_admin_can_access_telescope(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->assertTrue($this->telescopeIsAuthorized());
    }

    public function test_sales_admin_cannot_access_telescope(): void
    {
        $this->actingAs($this->admin(AdminRole::Sales), 'admin');

        $this->assertFalse($this->telescopeIsAuthorized());
    }

    public function test_inactive_super_admin_cannot_access_telescope(): void
    {
        $this->actingAs($this->admin(isActive: false), 'admin');

        $this->assertFalse($this->telescopeIsAuthorized());
    }

    public function test_tenant_user_cannot_access_telescope(): void
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Tenant Administrator',
            'email' => 'tenant-admin@example.test',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($user, 'web');

        $this->assertFalse($this->telescopeIsAuthorized());
    }

    public function test_guest_cannot_access_telescope_in_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->assertFalse($this->telescopeIsAuthorized());
    }

    private function admin(
        AdminRole $role = AdminRole::Admin,
        bool $isActive = true,
    ): Admin {
        $admin = new Admin;
        $admin->forceFill([
            'name' => 'Central Administrator',
            'email' => 'central-admin@example.test',
            'role' => $role,
            'is_active' => $isActive,
        ]);

        return $admin;
    }

    private function telescopeIsAuthorized(): bool
    {
        return Telescope::check(Request::create('/telescope'));
    }
}
