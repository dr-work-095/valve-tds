<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignTenantPlanRequest;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\Tenant;
use App\Support\TenantSubscriptionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class TenantSubscriptionController extends Controller
{
    public function store(
        AssignTenantPlanRequest $request,
        Tenant $tenant,
        TenantSubscriptionManager $subscriptions,
    ): RedirectResponse {
        Gate::authorize('changePlan', $tenant);
        $actor = Auth::guard('admin')->user();
        abort_unless($actor instanceof Admin, 403);

        $validated = $request->validated();
        $plan = Plan::query()->findOrFail($validated['plan_id']);
        $changed = $subscriptions->assignPlan($tenant, $plan, $actor);

        return redirect()->route('admin.tenants.edit', $tenant)->with(
            'status',
            $changed ? 'Tenant plan and subscription period updated.' : 'The tenant already has this plan and current terms.',
        );
    }

    public function renew(Tenant $tenant, TenantSubscriptionManager $subscriptions): RedirectResponse
    {
        Gate::authorize('changePlan', $tenant);
        $actor = Auth::guard('admin')->user();
        abort_unless($actor instanceof Admin, 403);

        $subscriptions->renew($tenant, $actor);

        return redirect()->route('admin.tenants.edit', $tenant)->with('status', 'Tenant subscription renewed.');
    }
}
