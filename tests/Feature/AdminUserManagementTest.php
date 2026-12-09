<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_soft_delete_admin_accounts(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->get(route('admin.admin-users.index'))
            ->assertOk()
            ->assertSee('Manage Super Admin and Sales portal accounts.')
            ->assertSee('href="'.route('admin.tenants.create').'"', false)
            ->assertSee('aria-label="Create tenant"', false)
            ->assertSee('href="'.route('admin.plans.create').'"', false)
            ->assertSee('aria-label="Create plan"', false)
            ->assertSee('href="'.route('admin.admin-users.create').'"', false)
            ->assertSee('aria-label="Create admin user"', false);

        $this->post(route('admin.admin-users.store'), [
            'name' => 'Sales Operator',
            'email' => 'sales-operator@example.test',
            'role' => 'sales',
            'password' => 'temporary-sales-password',
            'password_confirmation' => 'temporary-sales-password',
            'is_active' => '1',
        ])->assertRedirect(route('admin.admin-users.index'));

        $sales = Admin::where('email', 'sales-operator@example.test')->firstOrFail();
        $this->assertSame(AdminRole::Sales, $sales->role);
        $this->assertTrue(Hash::check('temporary-sales-password', $sales->password));

        $this->put(route('admin.admin-users.update', $sales), [
            'name' => 'Updated Operator',
            'email' => 'sales-operator@example.test',
            'role' => 'admin',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
        ])->assertRedirect(route('admin.admin-users.index'));

        $sales->refresh();
        $this->assertSame('Updated Operator', $sales->name);
        $this->assertSame(AdminRole::Admin, $sales->role);

        $this->delete(route('admin.admin-users.destroy', $sales))
            ->assertRedirect(route('admin.admin-users.index'));

        $this->assertSoftDeleted('admins', ['id' => $sales->getKey()]);
    }

    public function test_sales_can_sign_in_but_cannot_access_admin_user_management(): void
    {
        $sales = Admin::create([
            'name' => 'Sales Operator',
            'email' => 'sales-operator@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
        ]);

        $this->post(route('admin.login.store'), [
            'email' => $sales->email,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('My tenant overview');

        $this->get(route('admin.admin-users.index'))->assertForbidden();
        $this->get(route('admin.admin-users.create'))->assertForbidden();
        $this->post(route('admin.admin-users.store'), [
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@example.test',
            'role' => 'sales',
            'password' => 'temporary-password',
            'password_confirmation' => 'temporary-password',
            'is_active' => '1',
        ])->assertForbidden();

        $this->assertDatabaseMissing('admins', ['email' => 'unauthorized@example.test']);

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $inactiveSales = Admin::create([
            'name' => 'Inactive Sales Operator',
            'email' => 'inactive-sales@example.test',
            'password' => 'secure-password',
            'role' => AdminRole::Sales,
            'is_active' => false,
        ]);
        $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => $inactiveSales->email,
            'password' => 'secure-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_demote_or_delete_their_own_account(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.admin-users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'sales',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors(['role' => 'You cannot deactivate or change the role of your own signed-in account.']);

        $this->assertSame(AdminRole::Admin, $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);

        $this->delete(route('admin.admin-users.destroy', $admin))
            ->assertSessionHasErrors(['admin_user' => 'You cannot delete your own signed-in account.']);

        $this->assertModelExists($admin->fresh());
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Central Operator',
            'email' => 'operator@example.test',
            'password' => 'secure-password',
        ]);
    }
}
