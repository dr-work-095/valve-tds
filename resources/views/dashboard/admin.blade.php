<x-layouts.dashboard :page-title="'Dashboard'" :admin-mode="true" :tenant="null" :user="$user">
    <div class="page-container--compact">
        <div class="mb-4">
            <p class="page-eyebrow">Administration</p>
            <h1 class="page-title mt-1">{{ $user->isSuperAdmin() ? 'Tenant overview' : 'My tenant overview' }}</h1>
            <p class="page-subtitle">{{ $user->isSuperAdmin() ? 'A central view of company workspaces and subscription status.' : 'A view of the workspaces you created and their subscription status.' }}</p>
        </div>

        <section class="stat-grid stat-grid--3" aria-label="Tenant summary">
            <article class="stat-card">
                <p class="stat-label">{{ $user->isSuperAdmin() ? 'Total tenants' : 'My tenants' }}</p>
                <p class="stat-value">{{ number_format($totalTenants) }}</p>
                <p class="stat-sub">Registered workspaces</p>
            </article>
            <article class="stat-card">
                <p class="stat-label">{{ $user->isSuperAdmin() ? 'Active tenants' : 'My active tenants' }}</p>
                <p class="stat-value">{{ number_format($activeTenants) }}</p>
                <p class="stat-sub text-success">Subscription status active</p>
            </article>
            <article class="stat-card">
                <p class="stat-label">Expiring in 7 days</p>
                <p class="stat-value">{{ number_format($expiringTenants) }}</p>
                <p class="stat-sub text-warning">Active or trial subscriptions</p>
            </article>
        </section>

        <section class="panel mt-6" style="overflow: hidden;">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">{{ $user->isSuperAdmin() ? 'Recently added tenants' : 'Tenants you created' }}</h2>
                    <p class="panel-subtitle">{{ $user->isSuperAdmin() ? 'Review recently created workspaces and their subscription status.' : 'Review your workspaces and their subscription status.' }}</p>
                </div>
                <a href="{{ route('admin.tenants.index') }}" class="btn btn-outline-primary btn-sm">Manage tenants</a>
            </div>
            <div class="table-scroll">
                <table class="data-table data-table--report">
                    <thead>
                        <tr>
                            <th scope="col">Company</th>
                            <th scope="col">Plan</th>
                            <th scope="col">Status</th>
                            <th scope="col">Subscription ends</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tenants as $tenant)
                            <tr>
                                <td class="font-medium">
                                    <a href="{{ route('admin.tenants.edit', $tenant) }}" class="table-name-link">{{ $tenant->company_name }}</a>
                                </td>
                                <td class="text-muted">{{ $tenant->subscription?->plan_name ?? 'No plan assigned' }}</td>
                                <td>
                                    @php
                                        $subscriptionStatus = $tenant->subscription?->status;
                                        $statusStyle = match ($subscriptionStatus) {
                                            \App\Enums\TenantSubscriptionStatus::Active,
                                            \App\Enums\TenantSubscriptionStatus::Trialing => 'badge badge-emerald',
                                            \App\Enums\TenantSubscriptionStatus::Suspended => 'badge badge-amber',
                                            default => 'badge badge-slate',
                                        };
                                    @endphp
                                    <span class="{{ $statusStyle }}" style="text-transform: capitalize;">{{ $subscriptionStatus?->label() ?? 'No status' }}</span>
                                </td>
                                <td class="text-muted">{{ $tenant->subscription?->period_ends_at?->format('M j, Y') ?? 'No end date' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="report-cell-empty">
                                    <p class="font-medium text-primary-strong">{{ $user->isSuperAdmin() ? 'No tenants yet' : 'You have not created any tenants yet' }}</p>
                                    <p class="text-sm text-muted mt-1">Create the first tenant workspace to get started.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.dashboard>
