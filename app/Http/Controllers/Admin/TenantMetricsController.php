<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\SQLiteDatabaseDoesNotExistException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use PDOException;

class TenantMetricsController extends Controller
{
    public function __invoke(Tenant $tenant): View
    {
        Gate::authorize('view', $tenant);
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        $tenantUsers = User::on('central')->where('tenant_id', $tenant->tenant_uid);
        $userMetrics = [
            'total' => (clone $tenantUsers)->count(),
            'active' => (clone $tenantUsers)->where('is_active', true)->count(),
            'inactive' => (clone $tenantUsers)->where('is_active', false)->count(),
        ];
        $tenantMetrics = null;
        $metricsUnavailableMessage = null;

        if ($tenant->provisioningStatus() !== 'ready') {
            $metricsUnavailableMessage = sprintf(
                'Tenant database provisioning is %s. Metrics will be available when provisioning is ready.',
                $tenant->provisioningStatus(),
            );
        } else {
            try {
                tenancy()->initialize($tenant);
                $tenantDatabase = DB::connection('tenant');
                $tenantDatabase->getPdo();
                $monthStart = now()->startOfMonth();
                $nextMonthStart = $monthStart->copy()->addMonthNoOverflow();
                $datasheets = $tenantDatabase->table('generated_datasheets');
                $datasheetStatuses = (clone $datasheets)
                    ->select('status')
                    ->selectRaw('COUNT(*) AS total')
                    ->groupBy('status')
                    ->pluck('total', 'status')
                    ->map(static fn (mixed $total): int => (int) $total)
                    ->all();
                $valveModels = $tenantDatabase->table('valve_models');
                $materials = $tenantDatabase->table('materials');

                $tenantMetrics = [
                    'datasheets' => [
                        'documents' => (clone $datasheets)->whereNull('parent_datasheet_id')->count(),
                        'versions' => (clone $datasheets)->count(),
                        'created_this_month' => (clone $datasheets)
                            ->where('created_at', '>=', $monthStart)
                            ->where('created_at', '<', $nextMonthStart)
                            ->count(),
                        'by_status' => $datasheetStatuses,
                    ],
                    'valve_models' => [
                        'total' => (clone $valveModels)->count(),
                        'active' => (clone $valveModels)->where('is_active', true)->count(),
                    ],
                    'materials' => [
                        'total' => (clone $materials)->count(),
                        'active' => (clone $materials)->where('is_active', true)->count(),
                    ],
                    'dimensions' => $tenantDatabase->table('valve_dimensions')->count(),
                    'bom_templates' => $tenantDatabase->table('valve_bom_templates')->count(),
                ];
            } catch (QueryException|SQLiteDatabaseDoesNotExistException|PDOException $exception) {
                Log::error('Tenant metrics could not be loaded from the tenant database.', [
                    'tenant_id' => $tenant->getKey(),
                    'exception' => $exception,
                ]);
                $metricsUnavailableMessage = 'Tenant database metrics are temporarily unavailable. Check provisioning and database logs.';
            } finally {
                if (tenancy()->initialized) {
                    tenancy()->end();
                }
            }
        }

        return view('admin.tenants.metrics', [
            'tenant' => $tenant,
            'userMetrics' => $userMetrics,
            'tenantMetrics' => $tenantMetrics,
            'metricsUnavailableMessage' => $metricsUnavailableMessage,
            'isAdmin' => $admin->isSuperAdmin(),
        ]);
    }
}
