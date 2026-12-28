<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTenantRequest;
use App\Http\Requests\Admin\UpdateTenantRequest;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\Tenant;
use App\Support\TenantPlanLimits;
use App\Support\TenantProvisioningDispatcher;
use App\Support\TenantSubscriptionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use LogicException;

class TenantController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Tenant::class);

        return view('admin.tenants.index', [
            'plans' => Plan::query()->orderBy('sort_order')->orderBy('name')->get(),
            'isAdmin' => Auth::guard('admin')->user()->isSuperAdmin(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Tenant::class);

        return view('admin.tenants.create', [
            'plans' => Plan::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'isAdmin' => Auth::guard('admin')->user()->isSuperAdmin(),
        ]);
    }

    public function store(
        StoreTenantRequest $request,
        TenantPlanLimits $planLimits,
        TenantSubscriptionManager $subscriptions,
        TenantProvisioningDispatcher $provisioningDispatcher,
    ): RedirectResponse {
        $validated = $request->validated();
        $actor = Auth::guard('admin')->user();
        abort_unless($actor instanceof Admin, 403);

        $tenant = DB::connection('central')->transaction(function () use ($validated, $planLimits, $subscriptions, $actor): Tenant {
            $plan = Plan::on('central')->whereKey($validated['plan_id'])->lockForUpdate()->firstOrFail();
            $tenant = Tenant::createWithUniqueUid([
                'company_name' => $validated['company_name'],
                'created_by_admin_id' => $actor->getKey(),
                'admin_notes' => $validated['admin_notes'] ?? null,
            ]);

            if (! preg_match('/\Atenant_[a-z0-9]{1,47}\z/', (string) $tenant->tenant_uid)) {
                throw new LogicException('The generated tenant UID does not match the canonical format.');
            }

            $databaseName = $tenant->database()->getName();

            if (! preg_match('/\Avalvedesk_tenant_[a-z0-9]{1,47}\z/', (string) $databaseName)) {
                throw new LogicException('The generated tenant database name is invalid: '.$databaseName);
            }

            $tenant->setInternal('db_name', $databaseName);
            $tenant->setInternal('provisioning_status', 'pending');
            $tenant->setInternal('provisioning_error', null);
            $tenant->save();

            $planLimits->setLimits($tenant, $validated);
            $subscriptions->assignPlan($tenant, $plan, $actor);

            $planLimits->assertCanAddActiveUser($tenant);

            $tenant->users()->create([
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => $validated['temporary_password'],
                'role' => 'admin',
                'is_active' => true,
            ]);

            return $tenant;
        });

        if (! $provisioningDispatcher->dispatch($tenant)) {
            return redirect()->route('admin.tenants.edit', $tenant)->withErrors([
                'provisioning' => 'The tenant and Company Admin were saved, but provisioning could not be queued. Retry provisioning from this page.',
            ]);
        }

        return redirect()->route('admin.tenants.edit', $tenant)->with(
            'status',
            'Tenant and Company Admin created. Database provisioning is queued.',
        );
    }

    public function edit(Tenant $tenant): View
    {
        Gate::authorize('view', $tenant);
        $tenant->load('creator');

        return view('admin.tenants.edit', [
            'tenant' => $tenant,
            'isAdmin' => Auth::guard('admin')->user()->isSuperAdmin(),
        ]);
    }

    public function update(
        UpdateTenantRequest $request,
        Tenant $tenant,
    ): RedirectResponse {
        $validated = $request->validated();

        DB::connection('central')->transaction(function () use ($tenant, $validated): void {
            $lockedTenant = Tenant::on('central')->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();
            $lockedTenant->company_name = $validated['company_name'];
            $lockedTenant->save();
        });

        return redirect()->route('admin.tenants.edit', $tenant)->with('status', 'Tenant settings updated.');
    }

    public function retryProvisioning(
        Tenant $tenant,
        TenantProvisioningDispatcher $provisioningDispatcher,
    ): RedirectResponse {
        Gate::authorize('retryProvisioning', $tenant);

        $lockedTenant = DB::connection('central')->transaction(function () use ($tenant): ?Tenant {
            $lockedTenant = Tenant::on('central')->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedTenant->provisioningStatus() !== 'failed') {
                return null;
            }

            $lockedTenant->setInternal('provisioning_status', 'pending');
            $lockedTenant->setInternal('provisioning_error', null);
            $lockedTenant->save();

            return $lockedTenant;
        });

        if ($lockedTenant === null) {
            return back()->withErrors([
                'provisioning' => 'Only failed tenant provisioning can be retried.',
            ]);
        }

        if (! $provisioningDispatcher->dispatch($lockedTenant)) {
            return back()->withErrors([
                'provisioning' => 'Provisioning could not be queued. Check application logs and retry.',
            ]);
        }

        return back()->with('status', 'Tenant provisioning retry is queued.');
    }
}
