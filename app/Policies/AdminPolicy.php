<?php

namespace App\Policies;

use App\Enums\AdminRole;
use App\Models\Admin;

class AdminPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->role === AdminRole::Admin;
    }

    public function view(Admin $actor, Admin $admin): bool
    {
        return $actor->role === AdminRole::Admin;
    }

    public function create(Admin $actor): bool
    {
        return $actor->role === AdminRole::Admin;
    }

    public function update(Admin $actor, Admin $admin): bool
    {
        return $actor->role === AdminRole::Admin;
    }

    public function delete(Admin $actor, Admin $admin): bool
    {
        return $actor->role === AdminRole::Admin;
    }
}
