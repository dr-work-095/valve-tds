<x-layouts.dashboard :page-title="'Tenant metrics'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="p-4 sm:p-6 lg:p-8">
        @include('admin.tenants.partials.navigation', ['activeSection' => 'metrics'])

        <div class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Tenant metrics</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $tenant->company_name }} · <span class="font-mono">{{ $tenant->tenant_uid }}</span></p>
        </div>

        <section aria-labelledby="user-metrics-heading" class="max-w-5xl border-b border-slate-200 pb-6 dark:border-slate-700">
            <h2 id="user-metrics-heading" class="text-base font-semibold text-slate-900 dark:text-white">Users</h2>
            <dl class="mt-2 grid gap-x-8 sm:grid-cols-3">
                @foreach ([
                    'Total users' => $userMetrics['total'],
                    'Active users' => $userMetrics['active'],
                    'Inactive users' => $userMetrics['inactive'],
                ] as $label => $value)
                    <div class="flex items-center justify-between gap-4 border-b border-slate-100 py-3 dark:border-slate-700">
                        <dt class="text-sm text-slate-600 dark:text-slate-300">{{ $label }}</dt>
                        <dd class="text-lg font-semibold text-slate-900 dark:text-white">{{ number_format($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        @if ($tenantMetrics === null)
            <p role="status" class="mt-6 max-w-5xl border-l-2 border-amber-500 pl-3 text-sm text-amber-800 dark:text-amber-200">
                {{ $metricsUnavailableMessage }}
            </p>
        @else
            <section aria-labelledby="datasheet-metrics-heading" class="max-w-5xl border-b border-slate-200 py-6 dark:border-slate-700">
                <h2 id="datasheet-metrics-heading" class="text-base font-semibold text-slate-900 dark:text-white">Datasheets</h2>
                <dl class="mt-2 grid gap-x-8 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ([
                        'Documents' => $tenantMetrics['datasheets']['documents'],
                        'Stored versions' => $tenantMetrics['datasheets']['versions'],
                        'Created this month' => $tenantMetrics['datasheets']['created_this_month'],
                    ] as $label => $value)
                        <div class="flex items-center justify-between gap-4 border-b border-slate-100 py-3 dark:border-slate-700">
                            <dt class="text-sm text-slate-600 dark:text-slate-300">{{ $label }}</dt>
                            <dd class="text-lg font-semibold text-slate-900 dark:text-white">{{ number_format($value) }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-4">
                    <h3 class="text-sm font-medium text-slate-700 dark:text-slate-200">By status</h3>
                    @if ($tenantMetrics['datasheets']['by_status'] !== [])
                        <dl class="mt-1 grid gap-x-8 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($tenantMetrics['datasheets']['by_status'] as $status => $count)
                                <div class="flex items-center justify-between gap-4 border-b border-slate-100 py-2 dark:border-slate-700">
                                    <dt class="text-sm capitalize text-slate-600 dark:text-slate-300">{{ $status }}</dt>
                                    <dd class="text-sm font-semibold text-slate-900 dark:text-white">{{ number_format($count) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @else
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">No datasheets.</p>
                    @endif
                </div>

                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">Documents count original datasheets. Stored versions include originals and revisions.</p>
            </section>

            <section aria-labelledby="catalog-metrics-heading" class="max-w-5xl py-6">
                <h2 id="catalog-metrics-heading" class="text-base font-semibold text-slate-900 dark:text-white">Workspace catalogs</h2>
                <dl class="mt-2 grid gap-x-8 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ([
                        'Valve models' => $tenantMetrics['valve_models']['total'],
                        'Active valve models' => $tenantMetrics['valve_models']['active'],
                        'Materials' => $tenantMetrics['materials']['total'],
                        'Active materials' => $tenantMetrics['materials']['active'],
                        'Dimensions' => $tenantMetrics['dimensions'],
                        'BOM entries' => $tenantMetrics['bom_templates'],
                    ] as $label => $value)
                        <div class="flex items-center justify-between gap-4 border-b border-slate-100 py-3 dark:border-slate-700">
                            <dt class="text-sm text-slate-600 dark:text-slate-300">{{ $label }}</dt>
                            <dd class="text-lg font-semibold text-slate-900 dark:text-white">{{ number_format($value) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif
    </div>
</x-layouts.dashboard>
