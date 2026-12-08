<?php

namespace App\Http\Controllers;

use App\Enums\TenantSubscriptionStatus;
use App\Models\Admin;
use App\Models\Tenant;
use App\Support\UserActivityService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private UserActivityService $activities) {}

    public function tenant(): View
    {
        $user = Auth::guard('web')->user();
        $tenant = Tenant::on('central')
            ->with('subscription')
            ->where('tenant_uid', $user->tenant_id)
            ->firstOrFail();

        $this->activities->addActivityForCurrentUser(
            'dashboard',
            null,
            'Visited dashboard.',
        );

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
            'activeTenants' => (clone $tenants)->whereHas('subscription', fn ($query) => $query
                ->where('status', TenantSubscriptionStatus::Active->value))->count(),
            'expiringTenants' => (clone $tenants)
                ->whereHas('subscription', fn ($query) => $query
                    ->whereIn('status', [
                        TenantSubscriptionStatus::Active->value,
                        TenantSubscriptionStatus::Trialing->value,
                    ])
                    ->whereNotNull('period_ends_at')
                    ->whereBetween('period_ends_at', [$now, $now->copy()->addDays(7)]))
                ->count(),
            'tenants' => (clone $tenants)->with('subscription')->latest()->limit(5)->get(),
            'user' => $admin,
        ]);
    }
}
