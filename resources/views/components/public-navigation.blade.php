@php
    $featuresActive = request()->routeIs('features.show', 'features.reports.show');
    $reportsActive = request()->routeIs('features.reports.show')
        || (request()->routeIs('features.show') && request()->route('feature') === 'reports');
@endphp

<header class="relative mx-auto flex w-full max-w-7xl items-center justify-between gap-3 px-5 py-6 sm:gap-4 sm:px-8 lg:px-10">
    <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3" aria-label="ValveDesk home">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-white shadow-lg shadow-blue-600/20">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M4 7h16M4 12h16M4 17h16"/>
                <circle cx="8" cy="7" r="2" fill="currentColor" stroke="none"/>
                <circle cx="16" cy="12" r="2" fill="currentColor" stroke="none"/>
                <circle cx="10" cy="17" r="2" fill="currentColor" stroke="none"/>
            </svg>
        </span>
        <span class="text-xl font-bold tracking-tight text-slate-950">Valve<span class="text-blue-600">Desk</span></span>
    </a>

    <div class="flex min-w-0 items-center gap-2 sm:gap-5">
        <nav class="flex items-center gap-3 text-sm font-medium text-slate-600 sm:gap-5" aria-label="Main navigation">
            <details @if ($featuresActive) open @endif class="group static sm:relative">
                <summary aria-label="Features" class="flex cursor-pointer list-none items-center justify-center gap-2 rounded-lg p-2 transition hover:bg-blue-50 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 sm:px-3 sm:py-2">
                    <svg class="h-5 w-5 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <span class="hidden sm:inline">Features</span>
                    <svg class="hidden h-4 w-4 sm:inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="m7 10 5 5 5-5"/>
                    </svg>
                </summary>

                <div class="absolute right-5 top-full z-50 mt-3 max-h-[calc(100vh-7rem)] w-80 max-w-[calc(100vw-2.5rem)] overflow-y-auto rounded-xl border border-slate-200 bg-white p-2 text-sm shadow-xl shadow-slate-900/10 sm:right-0">
                    <a href="{{ route('home') }}#features" class="block rounded-lg px-3 py-2.5 font-semibold text-blue-700 transition hover:bg-blue-50">
                        All features
                    </a>
                    <a href="{{ route('features.show', ['feature' => 'sales-orders']) }}"
                        @class([
                            'block rounded-lg px-3 py-2.5 transition hover:bg-blue-50 hover:text-blue-700',
                            'bg-blue-50 font-semibold text-blue-700' => request()->routeIs('features.show') && request()->route('feature') === 'sales-orders',
                        ])
                        @if (request()->routeIs('features.show') && request()->route('feature') === 'sales-orders') aria-current="page" @endif>
                        Sales Orders
                    </a>
                    <a href="{{ route('features.show', ['feature' => 'purchase-orders']) }}"
                        @class([
                            'block rounded-lg px-3 py-2.5 transition hover:bg-blue-50 hover:text-blue-700',
                            'bg-blue-50 font-semibold text-blue-700' => request()->routeIs('features.show') && request()->route('feature') === 'purchase-orders',
                        ])
                        @if (request()->routeIs('features.show') && request()->route('feature') === 'purchase-orders') aria-current="page" @endif>
                        Purchase Orders
                    </a>
                    <details @if ($reportsActive) open @endif class="rounded-lg">
                        <summary class="flex cursor-pointer list-none items-center justify-between rounded-lg px-3 py-2.5 transition hover:bg-blue-50 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            <span @class(['font-semibold text-blue-700' => $reportsActive])>Reports</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="m7 10 5 5 5-5"/>
                            </svg>
                        </summary>
                        <div class="ml-3 border-l border-slate-200 py-1 pl-2">
                            <a href="{{ route('features.show', ['feature' => 'reports']) }}"
                                @class([
                                    'block rounded-lg px-3 py-2 transition hover:bg-blue-50 hover:text-blue-700',
                                    'bg-blue-50 font-semibold text-blue-700' => request()->routeIs('features.show') && request()->route('feature') === 'reports',
                                ])
                                @if (request()->routeIs('features.show') && request()->route('feature') === 'reports') aria-current="page" @endif>
                                Reports overview
                            </a>
                            @foreach ([
                                'overview-schedule' => 'Overview & Schedule',
                                'sales-analytics' => 'Sales Analytics',
                                'procurement-analytics' => 'Procurement Analytics',
                                'cross-order-links' => 'Cross-Order & Links',
                                'delivery-receiving' => 'Delivery & Receiving',
                            ] as $reportSlug => $reportTitle)
                                <a href="{{ route('features.reports.show', ['report' => $reportSlug]) }}"
                                    @class([
                                        'block rounded-lg px-3 py-2 transition hover:bg-blue-50 hover:text-blue-700',
                                        'bg-blue-50 font-semibold text-blue-700' => request()->routeIs('features.reports.show') && request()->route('report') === $reportSlug,
                                    ])
                                    @if (request()->routeIs('features.reports.show') && request()->route('report') === $reportSlug) aria-current="page" @endif>
                                    {{ $reportTitle }}
                                </a>
                            @endforeach
                        </div>
                    </details>
                    <a href="{{ route('features.show', ['feature' => 'datasheets']) }}"
                        @class([
                            'block rounded-lg px-3 py-2.5 transition hover:bg-blue-50 hover:text-blue-700',
                            'bg-blue-50 font-semibold text-blue-700' => request()->routeIs('features.show') && request()->route('feature') === 'datasheets',
                        ])
                        @if (request()->routeIs('features.show') && request()->route('feature') === 'datasheets') aria-current="page" @endif>
                        Datasheets
                    </a>
                    <a href="{{ route('home') }}#how-it-works" class="block rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-blue-50 hover:text-blue-700 sm:hidden">
                        How it works
                    </a>
                </div>
            </details>
            <a href="{{ route('home') }}#how-it-works" class="hidden transition hover:text-slate-950 sm:inline">How it works</a>
        </nav>

        <a href="{{ route('login') }}" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus:ring-3 focus:ring-blue-100 sm:px-4">
            Sign in
            <svg class="hidden h-4 w-4 sm:inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="m9 18 6-6-6-6"/>
            </svg>
        </a>
    </div>
</header>
