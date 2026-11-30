<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TenantPlan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeTenantPlanRequest;
use App\Models\Admin;
use App\Models\Tenant;
use App\Support\TenantPlanHistoryManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class TenantPlanHistoryController extends Controller
{
    public function store(
        ChangeTenantPlanRequest $request,
        Tenant $tenant,
        TenantPlanHistoryManager $planHistory,
    ): RedirectResponse {
        Gate::authorize('changePlan', $tenant);

        $actor = Auth::guard('admin')->user();
        abort_unless($actor instanceof Admin, 403);

        $validated = $request->validated();
        $changed = $planHistory->changePlan(
            $tenant,
            TenantPlan::from($validated['plan']),
            (string) $validated['price'],
            $actor,
        );

        return redirect()->route('admin.tenants.edit', $tenant)->with(
            'status',
            $changed ? 'Tenant plan updated.' : 'The tenant already has this plan and price.',
        );
    }
}
