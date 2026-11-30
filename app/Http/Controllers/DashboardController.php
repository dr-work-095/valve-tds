<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function tenant(): View
    {
        $user = Auth::guard('web')->user();
        $tenant = Tenant::on('central')->where('tenant_uid', $user->tenant_id)->firstOrFail();

        return view('dashboard.tenant', compact('tenant', 'user'));
    }

    public function admin(): View
    {
        $now = now();
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);
        $tenants = Tenant::on('central')->visibleToAdmin($admin);

        return view('dashboard.admin', [
            'totalTenants' => (clone $tenants)->count(),
            'activeTenants' => (clone $tenants)->where('status', 'active')->count(),
            'expiringTenants' => (clone $tenants)
                ->whereIn('status', ['active', 'trial'])
                ->whereNotNull('subscription_ends_at')
                ->whereBetween('subscription_ends_at', [$now, $now->copy()->addDays(7)])
                ->count(),
            'tenants' => (clone $tenants)->latest()->limit(5)->get(),
            'user' => $admin,
        ]);
    }
}
