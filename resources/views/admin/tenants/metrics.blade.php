<x-layouts.dashboard :page-title="'Tenant metrics'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="page-container--compact">
        @include('admin.tenants.partials.navigation', ['activeSection' => 'metrics'])

        <div class="mb-4">
            <h1 class="page-title">Tenant metrics</h1>
            <p class="page-subtitle">{{ $tenant->company_name }} · <span class="font-mono">{{ $tenant->tenant_uid }}</span></p>
        </div>

        <div class="section-stack" style="max-width: 64rem;">
            <section aria-labelledby="user-metrics-heading">
                <h2 id="user-metrics-heading" class="section-heading">Users</h2>
                <dl class="meta-grid meta-grid--3 mt-2">
                    @foreach ([
                        'Total users' => $userMetrics['total'],
                        'Active users' => $userMetrics['active'],
                        'Inactive users' => $userMetrics['inactive'],
                    ] as $label => $value)
                        <div class="divider-row" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.75rem 0;">
                            <dt class="text-sm text-muted">{{ $label }}</dt>
                            <dd class="font-semibold text-primary-strong" style="font-size: 1.125rem;">{{ number_format($value) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            @if ($tenantMetrics === null)
                <p role="status" class="alert alert-warning mt-4">
                    {{ $metricsUnavailableMessage }}
                </p>
            @else
                <section aria-labelledby="datasheet-metrics-heading">
                    <h2 id="datasheet-metrics-heading" class="section-heading">Datasheets</h2>
                    <dl class="meta-grid meta-grid--3 mt-2">
                        @foreach ([
                            'Documents' => $tenantMetrics['datasheets']['documents'],
                            'Stored versions' => $tenantMetrics['datasheets']['versions'],
                            'Created this month' => $tenantMetrics['datasheets']['created_this_month'],
                        ] as $label => $value)
                            <div class="divider-row" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.75rem 0;">
                                <dt class="text-sm text-muted">{{ $label }}</dt>
                                <dd class="font-semibold text-primary-strong" style="font-size: 1.125rem;">{{ number_format($value) }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="mt-4">
                        <h3 class="report-subheading">By status</h3>
                        @if ($tenantMetrics['datasheets']['by_status'] !== [])
                            <dl class="meta-grid meta-grid--3 mt-1">
                                @foreach ($tenantMetrics['datasheets']['by_status'] as $status => $count)
                                    <div class="divider-row" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.5rem 0;">
                                        <dt class="text-sm text-muted" style="text-transform: capitalize;">{{ $status }}</dt>
                                        <dd class="text-sm font-semibold text-primary-strong">{{ number_format($count) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @else
                            <p class="text-sm text-muted mt-1">No datasheets.</p>
                        @endif
                    </div>

                    <p class="text-xs text-muted mt-3">Documents count original datasheets. Stored versions include originals and revisions.</p>
                </section>

                <section aria-labelledby="catalog-metrics-heading">
                    <h2 id="catalog-metrics-heading" class="section-heading">Workspace catalogs</h2>
                    <dl class="meta-grid meta-grid--3 mt-2">
                        @foreach ([
                            'Valve models' => $tenantMetrics['valve_models']['total'],
                            'Active valve models' => $tenantMetrics['valve_models']['active'],
                            'Materials' => $tenantMetrics['materials']['total'],
                            'Active materials' => $tenantMetrics['materials']['active'],
                            'Dimensions' => $tenantMetrics['dimensions'],
                            'BOM entries' => $tenantMetrics['bom_templates'],
                        ] as $label => $value)
                            <div class="divider-row" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.75rem 0;">
                                <dt class="text-sm text-muted">{{ $label }}</dt>
                                <dd class="font-semibold text-primary-strong" style="font-size: 1.125rem;">{{ number_format($value) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif
        </div>
    </div>
</x-layouts.dashboard>
