<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TenantSubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignTenantPlanRequest;
use App\Http\Requests\Admin\UpdateTenantBillingRequest;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\Tenant;
use App\Support\TenantPlanLimits;
use App\Support\TenantSubscriptionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TenantSubscriptionController extends Controller
{
    public function show(Tenant $tenant): View
    {
        Gate::authorize('view', $tenant);
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);
        $tenant->load('subscription.plan');

        return view('admin.tenants.billing', [
            'tenant' => $tenant,
            'subscription' => $tenant->subscription,
            'plans' => Plan::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'statuses' => [
                TenantSubscriptionStatus::Active,
                TenantSubscriptionStatus::Suspended,
            ],
            'planHistories' => $tenant->planHistories()->get(),
            'isAdmin' => $admin->isSuperAdmin(),
        ]);
    }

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

        return redirect()->route('admin.tenants.billing.show', $tenant)->with(
            'status',
            $changed ? 'Tenant plan and subscription period updated.' : 'The tenant already has this plan and current terms.',
        );
    }

    public function update(
        UpdateTenantBillingRequest $request,
        Tenant $tenant,
        TenantPlanLimits $planLimits,
        TenantSubscriptionManager $subscriptions,
    ): RedirectResponse {
        $validated = $request->validated();
        $actor = Auth::guard('admin')->user();
        abort_unless($actor instanceof Admin, 403);

        DB::connection('central')->transaction(function () use (
            $tenant,
            $validated,
            $planLimits,
            $subscriptions,
            $actor,
        ): void {
            $lockedTenant = Tenant::on('central')->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();

            if (filled($validated['status'] ?? null)) {
                $subscriptions->setStatus(
                    $lockedTenant,
                    TenantSubscriptionStatus::from($validated['status']),
                );
            }

            $paymentNote = trim((string) ($validated['payment_note'] ?? ''));

            if ($paymentNote !== '') {
                $entry = sprintf('[%s] %s: %s', now()->format('Y-m-d H:i:s'), $actor->name, $paymentNote);
                $existingNotes = trim((string) $lockedTenant->admin_notes);

                $lockedTenant->admin_notes = $existingNotes === ''
                    ? $entry
                    : $existingNotes.PHP_EOL.PHP_EOL.$entry;
                $lockedTenant->save();
            }

            $limitFields = [
                'active_users_limit' => 'active_users',
                'active_valve_models_limit' => 'active_valve_models',
                'monthly_pdfs_limit' => 'monthly_pdfs',
            ];
            $limits = [];

            foreach ($limitFields as $field => $resource) {
                $limits[$field] = array_key_exists($field, $validated)
                    ? $validated[$field]
                    : $planLimits->override($lockedTenant, $resource);
            }

            $planLimits->setLimits($lockedTenant, $limits);
        });

        return redirect()->route('admin.tenants.billing.show', $tenant)->with('status', 'Tenant billing settings updated.');
    }

    public function renew(Tenant $tenant, TenantSubscriptionManager $subscriptions): RedirectResponse
    {
        Gate::authorize('changePlan', $tenant);
        $actor = Auth::guard('admin')->user();
        abort_unless($actor instanceof Admin, 403);

        $subscriptions->renew($tenant, $actor);

        return redirect()->route('admin.tenants.billing.show', $tenant)->with('status', 'Tenant subscription renewed.');
    }
}
