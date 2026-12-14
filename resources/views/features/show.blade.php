<x-layouts.marketing :page-title="$feature['title'].' · ValveDesk'" :description="$feature['description']">
    <div class="py-12 sm:py-16 lg:py-20">
        <nav class="mb-8 text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="transition hover:text-blue-700">Home</a>
            <span class="mx-2 text-slate-300">/</span>
            @if ($feature['is_report'] ?? false)
                <a href="{{ route('features.show', ['feature' => 'reports']) }}" class="transition hover:text-blue-700">Reports</a>
                <span class="mx-2 text-slate-300">/</span>
            @else
                <a href="{{ route('home') }}#features" class="transition hover:text-blue-700">Features</a>
                <span class="mx-2 text-slate-300">/</span>
            @endif
            <span class="font-medium text-slate-700">{{ $feature['title'] }}</span>
        </nav>

        <section class="grid gap-10 border-b border-slate-200 pb-12 lg:grid-cols-[1fr_auto] lg:items-end lg:gap-16 lg:pb-16" aria-labelledby="feature-title">
            <div class="max-w-3xl">
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-blue-600">{{ $feature['eyebrow'] }}</p>
                <h1 id="feature-title" class="mt-4 text-balance text-4xl font-semibold tracking-tight text-slate-950 sm:text-5xl">
                    {{ $feature['title'] }}
                </h1>
                <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-600">{{ $feature['description'] }}</p>
            </div>
            <a href="{{ route('login') }}" class="inline-flex h-12 w-fit items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 text-sm font-semibold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700 focus:outline-none focus:ring-3 focus:ring-blue-200">
                Sign in to your workspace
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                </svg>
            </a>
        </section>

        @if (! empty($feature['report_pages']))
            <section class="py-10 sm:py-12" aria-labelledby="report-pages-title">
                <div class="mb-6">
                    <h2 id="report-pages-title" class="text-xl font-semibold tracking-tight text-slate-950">Explore the report areas</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Each area focuses on a different part of order activity.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($feature['report_pages'] as $reportPage)
                        <a href="{{ route('features.reports.show', ['report' => $reportPage['slug']]) }}" class="group rounded-xl border border-slate-200 bg-white p-5 transition hover:border-blue-200 hover:bg-blue-50/50 focus:outline-none focus:ring-3 focus:ring-blue-100">
                            <h3 class="font-semibold text-slate-900 group-hover:text-blue-700">{{ $reportPage['title'] }}</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $reportPage['description'] }}</p>
                            <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-blue-700">
                                View report area
                                <span aria-hidden="true">→</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if (! empty($feature['included_sections']))
            <section class="border-t border-slate-200 py-10 sm:py-12" aria-labelledby="included-sections-title">
                <div class="mb-6 max-w-2xl">
                    <p class="text-sm font-bold uppercase tracking-[0.16em] text-blue-600">Datasheet structure</p>
                    <h2 id="included-sections-title" class="mt-2 text-xl font-semibold tracking-tight text-slate-950">The complete engineering and planning sections</h2>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($feature['included_sections'] as $section)
                        <article class="rounded-xl border border-slate-200 bg-white p-5">
                            <h3 class="text-sm font-semibold text-slate-900">{{ $section['title'] }}</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $section['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid gap-10 py-10 sm:py-12 lg:grid-cols-2 lg:gap-16">
            <section aria-labelledby="feature-highlights-title">
                <h2 id="feature-highlights-title" class="text-xl font-semibold tracking-tight text-slate-950">What it helps you do</h2>
                <ul class="mt-5 space-y-4">
                    @foreach ($feature['highlights'] as $highlight)
                        <li class="flex items-start gap-3 text-sm leading-6 text-slate-600">
                            <svg class="mt-1 h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m5 12 4 4L19 6"/>
                            </svg>
                            <span>{{ $highlight }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="feature-workflow-title">
                <h2 id="feature-workflow-title" class="text-xl font-semibold tracking-tight text-slate-950">A clear workflow</h2>
                <ol class="mt-5 space-y-4">
                    @foreach ($feature['steps'] as $index => $step)
                        <li class="flex items-start gap-3 text-sm leading-6 text-slate-600">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-blue-100 bg-blue-50 text-xs font-semibold text-blue-700">{{ $index + 1 }}</span>
                            <span class="pt-0.5">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        @if (! empty($feature['capabilities']))
            <section class="border-t border-slate-200 py-10 sm:py-12" aria-labelledby="feature-capabilities-title">
                <div class="mb-6 max-w-2xl">
                    <p class="text-sm font-bold uppercase tracking-[0.16em] text-blue-600">
                        {{ ($feature['is_report'] ?? false) ? 'Report scope' : 'Feature coverage' }}
                    </p>
                    <h2 id="feature-capabilities-title" class="mt-2 text-xl font-semibold tracking-tight text-slate-950">
                        {{ ($feature['is_report'] ?? false) ? 'Included reports and measures' : 'Complete feature capabilities' }}
                    </h2>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($feature['capabilities'] as $capability)
                        <article class="rounded-xl border border-slate-200 bg-white p-5 transition hover:border-blue-200 hover:bg-blue-50/30">
                            <h3 class="text-sm font-semibold text-slate-900">{{ $capability['title'] }}</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $capability['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if (! empty($feature['guardrails']))
            <section class="mb-10 rounded-2xl border border-slate-200 bg-slate-950 px-6 py-7 text-white sm:px-8" aria-labelledby="feature-controls-title">
                <div class="grid gap-6 lg:grid-cols-[0.55fr_1.45fr] lg:items-start">
                    <div>
                        <p class="text-sm font-bold uppercase tracking-[0.16em] text-blue-300">Controls and boundaries</p>
                        <h2 id="feature-controls-title" class="mt-2 text-xl font-semibold">What to know before using it</h2>
                    </div>
                    <ul class="grid gap-3 sm:grid-cols-2">
                        @foreach ($feature['guardrails'] as $guardrail)
                            <li class="flex items-start gap-3 text-sm leading-6 text-slate-300">
                                <svg class="mt-1 h-4 w-4 shrink-0 text-blue-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 11v5m0-8v.01"/>
                                </svg>
                                <span>{{ $guardrail }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @php
            $relatedLinks = match ($feature['slug'] ?? null) {
                'sales-orders' => [
                    ['title' => 'Purchase Orders', 'description' => 'Create and receive related supply commitments.', 'url' => route('features.show', ['feature' => 'purchase-orders'])],
                    ['title' => 'Reports', 'description' => 'Follow schedules, sales, links, and fulfilment.', 'url' => route('features.show', ['feature' => 'reports'])],
                ],
                'purchase-orders' => [
                    ['title' => 'Sales Orders', 'description' => 'Link supplier commitments to customer work.', 'url' => route('features.show', ['feature' => 'sales-orders'])],
                    ['title' => 'Reports', 'description' => 'Review spend, receiving, supplier, and cross-order activity.', 'url' => route('features.show', ['feature' => 'reports'])],
                ],
                'datasheets' => [
                    ['title' => 'Sales Orders', 'description' => 'Keep project and valve context connected to commercial work.', 'url' => route('features.show', ['feature' => 'sales-orders'])],
                    ['title' => 'Reports', 'description' => 'Check datasheet-to-Sales-Order references and engineering demand.', 'url' => route('features.show', ['feature' => 'reports'])],
                ],
                default => ($feature['is_report'] ?? false)
                    ? [
                        ['title' => 'Reports overview', 'description' => 'Explore all five guest-facing report areas.', 'url' => route('features.show', ['feature' => 'reports'])],
                        ['title' => 'Sales Orders', 'description' => 'Review the commercial records behind report activity.', 'url' => route('features.show', ['feature' => 'sales-orders'])],
                    ]
                    : [],
            };
        @endphp

        @if (! empty($relatedLinks))
            <section class="mb-10" aria-labelledby="related-feature-title">
                <h2 id="related-feature-title" class="text-xl font-semibold tracking-tight text-slate-950">Explore connected features</h2>
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    @foreach ($relatedLinks as $relatedLink)
                        <a href="{{ $relatedLink['url'] }}" class="group rounded-xl border border-slate-200 bg-white p-5 transition hover:border-blue-200 hover:bg-blue-50/30 focus:outline-none focus:ring-3 focus:ring-blue-100">
                            <h3 class="font-semibold text-slate-900 group-hover:text-blue-700">{{ $relatedLink['title'] }}</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $relatedLink['description'] }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="flex flex-col gap-5 rounded-2xl border border-blue-100 bg-blue-50 px-6 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-8" aria-label="Sign in to ValveDesk">
            <div>
                <h2 class="text-xl font-semibold tracking-tight text-slate-950">Ready to use {{ $feature['title'] }}?</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Sign in to open your company's secure ValveDesk workspace.</p>
            </div>
            <a href="{{ route('login') }}" class="inline-flex h-11 w-fit shrink-0 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-3 focus:ring-blue-200">
                Sign in
            </a>
        </section>
    </div>
</x-layouts.marketing>
