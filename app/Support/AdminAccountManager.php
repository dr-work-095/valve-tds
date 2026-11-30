<?php

namespace App\Support;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminAccountManager
{
    /**
     * @param  array{name: string, email: string, role: string, is_active: bool|string, password?: string|null}  $attributes
     */
    public function update(Admin $actor, Admin $admin, array $attributes): void
    {
        DB::connection('central')->transaction(function () use ($actor, $admin, $attributes): void {
            $activeAdminCount = $this->lockActiveAdmins();
            $lockedAdmin = Admin::on('central')->whereKey($admin->getKey())->lockForUpdate()->firstOrFail();
            $nextRole = AdminRole::from($attributes['role']);
            $nextIsActive = (bool) $attributes['is_active'];
            $willRemainActiveAdmin = $nextRole === AdminRole::Admin && $nextIsActive;

            if ($actor->is($lockedAdmin) && ! $willRemainActiveAdmin) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot deactivate or change the role of your own signed-in account.',
                ]);
            }

            if (
                $lockedAdmin->role === AdminRole::Admin
                && $lockedAdmin->is_active
                && ! $willRemainActiveAdmin
                && $activeAdminCount <= 1
            ) {
                throw ValidationException::withMessages([
                    'role' => 'At least one active Admin account must remain.',
                ]);
            }

            $lockedAdmin->fill($attributes);
            $lockedAdmin->save();
        });
    }

    public function delete(Admin $actor, Admin $admin): void
    {
        DB::connection('central')->transaction(function () use ($actor, $admin): void {
            $activeAdminCount = $this->lockActiveAdmins();
            $lockedAdmin = Admin::on('central')->whereKey($admin->getKey())->lockForUpdate()->firstOrFail();

            if ($actor->is($lockedAdmin)) {
                throw ValidationException::withMessages([
                    'admin_user' => 'You cannot delete your own signed-in account.',
                ]);
            }

            if (
                $lockedAdmin->role === AdminRole::Admin
                && $lockedAdmin->is_active
                && $activeAdminCount <= 1
            ) {
                throw ValidationException::withMessages([
                    'admin_user' => 'At least one active Admin account must remain.',
                ]);
            }

            $lockedAdmin->delete();
        });
    }

    private function lockActiveAdmins(): int
    {
        return Admin::on('central')
            ->where('role', AdminRole::Admin->value)
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id'])
            ->count();
    }
}
