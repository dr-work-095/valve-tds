<x-layouts.dashboard :page-title="'Tenant metrics'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="p-4 sm:p-6 lg:p-8">
        @include('admin.tenants.partials.navigation', ['activeSection' => 'metrics'])

        <div class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Tenant metrics</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $tenant->company_name }} · <span class="font-mono">{{ $tenant->tenant_uid }}</span></p>
        </div>

        <section aria-labelledby="user-metrics-heading">
            <h2 id="user-metrics-heading" class="mb-3 text-base font-semibold text-slate-900 dark:text-white">Users</h2>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ([
                    'Total users' => $userMetrics['total'],
                    'Active users' => $userMetrics['active'],
                    'Inactive users' => $userMetrics['inactive'],
                ] as $label => $value)
                    <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $label }}</p>
                        <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ number_format($value) }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        @if ($tenantMetrics === null)
            <div role="status" class="mt-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                {{ $metricsUnavailableMessage }}
            </div>
        @else
            <section aria-labelledby="datasheet-metrics-heading" class="mt-6">
                <h2 id="datasheet-metrics-heading" class="mb-3 text-base font-semibold text-slate-900 dark:text-white">Datasheets</h2>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ([
                        'Documents' => $tenantMetrics['datasheets']['documents'],
                        'Stored versions' => $tenantMetrics['datasheets']['versions'],
                        'Created this month' => $tenantMetrics['datasheets']['created_this_month'],
                    ] as $label => $value)
                        <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $label }}</p>
                            <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ number_format($value) }}</p>
                        </article>
                    @endforeach
                    <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Status counts</p>
                        <ul class="mt-2 space-y-1 text-sm text-slate-700 dark:text-slate-200">
                            @forelse ($tenantMetrics['datasheets']['by_status'] as $status => $count)
                                <li class="flex justify-between gap-3">
                                    <span class="capitalize">{{ $status }}</span>
                                    <span class="font-semibold">{{ number_format($count) }}</span>
                                </li>
                            @empty
                                <li>No datasheets</li>
                            @endforelse
                        </ul>
                    </article>
                </div>
                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Documents count original datasheets. Stored versions include originals and revisions.</p>
            </section>

            <section aria-labelledby="catalog-metrics-heading" class="mt-6">
                <h2 id="catalog-metrics-heading" class="mb-3 text-base font-semibold text-slate-900 dark:text-white">Workspace catalogs</h2>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
                    @foreach ([
                        'Valve models' => $tenantMetrics['valve_models']['total'],
                        'Active valve models' => $tenantMetrics['valve_models']['active'],
                        'Materials' => $tenantMetrics['materials']['total'],
                        'Active materials' => $tenantMetrics['materials']['active'],
                        'Dimensions' => $tenantMetrics['dimensions'],
                        'BOM entries' => $tenantMetrics['bom_templates'],
                    ] as $label => $value)
                        <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $label }}</p>
                            <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ number_format($value) }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.dashboard>
