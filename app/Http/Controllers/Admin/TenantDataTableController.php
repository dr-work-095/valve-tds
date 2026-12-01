<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TenantDataTableRequest;
use App\Models\Admin;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class TenantDataTableController extends Controller
{
    private const ORDERABLE_COLUMNS = [
        0 => 'tenants.company_name',
        1 => 'tenant_subscriptions.plan_name',
        2 => 'tenant_subscriptions.status',
        3 => 'tenant_subscriptions.period_ends_at',
    ];

    public function __invoke(TenantDataTableRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);

        $validated = $request->validated();
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        $query = Tenant::on('central')
            ->leftJoin('tenant_subscriptions', 'tenant_subscriptions.tenant_id', '=', 'tenants.id')
            ->select('tenants.*')
            ->with('subscription.plan')
            ->visibleToAdmin($admin);
        $recordsTotal = (clone $query)->count();
        $search = trim((string) data_get($validated, 'search.value', ''));

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('tenants.company_name', 'like', '%'.$search.'%')
                    ->orWhere('tenants.tenant_uid', 'like', '%'.$search.'%')
                    ->orWhere('tenants.id', 'like', '%'.$search.'%')
                    ->orWhere('tenant_subscriptions.plan_name', 'like', '%'.$search.'%');
            });
        }

        if (isset($validated['plan_id'])) {
            $query->where('tenant_subscriptions.plan_id', $validated['plan_id']);
        }

        if (isset($validated['status'])) {
            $query->where('tenant_subscriptions.status', $validated['status']);
        }

        $recordsFiltered = (clone $query)->count();
        $orderColumn = (int) data_get($validated, 'order.0.column', 0);
        $orderDirection = data_get($validated, 'order.0.dir', 'asc');

        if (! isset(self::ORDERABLE_COLUMNS[$orderColumn])) {
            $orderColumn = 0;
        }

        $tenants = $query
            ->orderBy(self::ORDERABLE_COLUMNS[$orderColumn], $orderDirection)
            ->orderBy('tenants.id')
            ->skip((int) ($validated['start'] ?? 0))
            ->take((int) ($validated['length'] ?? 10))
            ->get();

        return response()->json([
            'draw' => (int) ($validated['draw'] ?? 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $tenants->map(fn (Tenant $tenant): array => [
                'id' => $tenant->tenant_uid,
                'company_name' => $tenant->company_name,
                'plan' => $tenant->subscription?->plan_name ?? 'No plan assigned',
                'status' => $tenant->subscription?->status?->label() ?? 'No status',
                'period_ends_at' => $tenant->subscription?->period_ends_at?->format('M j, Y') ?? 'No end date',
                'provisioning_status' => $tenant->provisioningStatus(),
                'edit_url' => route('admin.tenants.edit', ['tenant' => $tenant->getKey()]),
            ]),
        ]);
    }
}
