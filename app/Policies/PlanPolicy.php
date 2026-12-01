<?php

namespace App\Policies;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\Plan;

class PlanPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->role === AdminRole::Admin;
    }

    public function view(Admin $admin, Plan $plan): bool
    {
        return $admin->role === AdminRole::Admin;
    }

    public function create(Admin $admin): bool
    {
        return $admin->role === AdminRole::Admin;
    }

    public function update(Admin $admin, Plan $plan): bool
    {
        return $admin->role === AdminRole::Admin;
    }

    public function delete(Admin $admin, Plan $plan): bool
    {
        return $admin->role === AdminRole::Admin
            && ! $plan->tenantSubscriptions()->exists()
            && ! $plan->histories()->exists();
    }

    public function restore(Admin $admin, Plan $plan): bool
    {
        return false;
    }

    public function forceDelete(Admin $admin, Plan $plan): bool
    {
        return false;
    }
}
