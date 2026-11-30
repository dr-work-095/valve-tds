<?php

namespace App\Policies;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\Tenant;
use Illuminate\Auth\Access\Response;

class TenantPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function view(Admin $admin, Tenant $tenant): Response
    {
        return $this->canAccess($admin, $tenant)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(Admin $admin): bool
    {
        return true;
    }

    public function update(Admin $admin, Tenant $tenant): bool
    {
        return $admin->role === AdminRole::Admin;
    }

    public function changePlan(Admin $admin, Tenant $tenant): Response
    {
        return $this->canAccess($admin, $tenant)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function retryProvisioning(Admin $admin, Tenant $tenant): bool
    {
        return $admin->role === AdminRole::Admin;
    }

    private function canAccess(Admin $admin, Tenant $tenant): bool
    {
        return $admin->role === AdminRole::Admin
            || $tenant->created_by_admin_id === $admin->getKey();
    }
}
