<x-layouts.dashboard :page-title="'Dashboard'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <section class="stat-grid stat-grid--4" aria-label="Workspace summary">
            <article class="stat-card">
                <p class="stat-label">Company</p>
                <p class="stat-value stat-value--sm">{{ $tenant->company_name }}</p>
                <p class="stat-sub">Your isolated workspace</p>
            </article>
            <article class="stat-card">
                <p class="stat-label">Your role</p>
                <p class="stat-value stat-value--sm" style="text-transform: capitalize;">{{ $user->role }}</p>
                <p class="stat-sub">{{ $user->email }}</p>
            </article>
            <article class="stat-card">
                <p class="stat-label">Plan</p>
                <p class="stat-value stat-value--sm">{{ $tenant->subscription?->plan_name ?? 'No plan assigned' }}</p>
                <p class="stat-sub">
                    @if ($tenant->subscription?->period_ends_at)
                        Until {{ $tenant->subscription->period_ends_at->format('M j, Y') }}
                    @else
                        No scheduled end date
                    @endif
                </p>
            </article>
            <article class="stat-card">
                <p class="stat-label">Workspace status</p>
                <p class="stat-value stat-value--sm text-success">Connected</p>
                <p class="stat-sub">Tenant database verified for this request</p>
            </article>
        </section>

        <section class="panel mt-6" style="overflow: hidden;">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Workspace setup</h2>
                    <p class="panel-subtitle">Your technical catalog and datasheet tools will appear here as they are configured.</p>
                </div>
            </div>
            <div class="divider-list">
                @foreach ([
                    ['1', 'Valve models and dimensions', "Define your company's valve models, ratings, and dimensional standards."],
                    ['2', 'Materials and bill of materials', 'Build reusable material catalogs and valve component templates.'],
                    ['3', 'Technical datasheets', 'Configure, revise, and export customer datasheets.'],
                ] as [$step, $title, $description])
                    <div class="setup-step">
                        <span class="setup-step-num">{{ $step }}</span>
                        <div class="setup-step-body">
                            <h3 class="setup-step-title">{{ $title }}</h3>
                            <p class="setup-step-desc">{{ $description }}</p>
                        </div>
                        <span class="badge badge-slate" style="flex-shrink: 0;">{{ $step === '3' ? 'Available' : 'Configured' }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</x-layouts.dashboard>
