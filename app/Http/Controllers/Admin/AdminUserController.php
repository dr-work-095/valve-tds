<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Http\Requests\Admin\UpdateAdminUserRequest;
use App\Models\Admin;
use App\Support\AdminAccountManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Admin::class);

        return view('admin.admin-users.index', [
            'admins' => Admin::on('central')->orderBy('name')->orderBy('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Admin::class);

        return view('admin.admin-users.create', [
            'roles' => AdminRole::cases(),
        ]);
    }

    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        Admin::create($request->validated());

        return redirect()->route('admin.admin-users.index')->with('status', 'Admin account created.');
    }

    public function edit(Admin $adminUser): View
    {
        Gate::authorize('view', $adminUser);

        return view('admin.admin-users.edit', [
            'adminUser' => $adminUser,
            'roles' => AdminRole::cases(),
        ]);
    }

    public function update(
        UpdateAdminUserRequest $request,
        Admin $adminUser,
        AdminAccountManager $accountManager,
    ): RedirectResponse {
        $validated = $request->validated();
        $password = $validated['password'] ?? null;

        if ($password === null || $password === '') {
            unset($validated['password']);
        }

        $actor = Auth::guard('admin')->user();
        abort_unless($actor instanceof Admin, 403);
        $accountManager->update($actor, $adminUser, $validated);

        return redirect()->route('admin.admin-users.index')->with('status', 'Admin account updated.');
    }

    public function destroy(Admin $adminUser, AdminAccountManager $accountManager): RedirectResponse
    {
        Gate::authorize('delete', $adminUser);

        $actor = Auth::guard('admin')->user();
        abort_unless($actor instanceof Admin, 403);
        $accountManager->delete($actor, $adminUser);

        return redirect()->route('admin.admin-users.index')->with('status', 'Admin account deleted.');
    }
}
