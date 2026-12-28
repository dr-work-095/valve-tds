@php
    $featuresActive = request()->routeIs('features.show', 'features.reports.show');
    $reportsActive = request()->routeIs('features.reports.show')
        || (request()->routeIs('features.show') && request()->route('feature') === 'reports');
@endphp

<header class="mkt-header-wrap">
    <div class="mkt-container mkt-header">
        <a href="{{ route('home') }}" class="mkt-brand" aria-label="ValveDesk home">
            <span class="mkt-brand-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                    <circle cx="8" cy="7" r="2" fill="currentColor" stroke="none"/>
                    <circle cx="16" cy="12" r="2" fill="currentColor" stroke="none"/>
                    <circle cx="10" cy="17" r="2" fill="currentColor" stroke="none"/>
                </svg>
            </span>
            <span class="mkt-brand-text">Valve<span>Desk</span></span>
        </a>

        <div class="mkt-header-right">
            <nav class="mkt-nav" aria-label="Main navigation">
                <details class="mkt-nav-details">
                    <summary aria-label="Features" @class(['mkt-nav-summary', 'is-active' => $featuresActive])>
                    <svg class="mkt-nav-mobile-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <span class="mkt-nav-desktop-label">Features</span>
                    <svg class="mkt-nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="m7 10 5 5 5-5"/>
                    </svg>
                </summary>

                <div class="mkt-dropdown">
                    <a href="{{ route('home') }}#features" class="mkt-dropdown-link mkt-dropdown-link--all">
                        All features
                    </a>
                    <a href="{{ route('features.show', ['feature' => 'sales-orders']) }}"
                        @class(['mkt-dropdown-link', 'is-active' => request()->routeIs('features.show') && request()->route('feature') === 'sales-orders'])
                        @if (request()->routeIs('features.show') && request()->route('feature') === 'sales-orders') aria-current="page" @endif>
                        Sales Orders
                    </a>
                    <a href="{{ route('features.show', ['feature' => 'purchase-orders']) }}"
                        @class(['mkt-dropdown-link', 'is-active' => request()->routeIs('features.show') && request()->route('feature') === 'purchase-orders'])
                        @if (request()->routeIs('features.show') && request()->route('feature') === 'purchase-orders') aria-current="page" @endif>
                        Purchase Orders
                    </a>
                    <details @if ($reportsActive) open @endif>
                        <summary class="mkt-dropdown-subsummary">
                            <span @class(['font-semibold' => $reportsActive])>Reports</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="m7 10 5 5 5-5"/>
                            </svg>
                        </summary>
                        <div class="mkt-dropdown-sublist">
                            <a href="{{ route('features.show', ['feature' => 'reports']) }}"
                                @class(['mkt-dropdown-link mkt-dropdown-link--sub', 'is-active' => request()->routeIs('features.show') && request()->route('feature') === 'reports'])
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
                                    @class(['mkt-dropdown-link mkt-dropdown-link--sub', 'is-active' => request()->routeIs('features.reports.show') && request()->route('report') === $reportSlug])
                                    @if (request()->routeIs('features.reports.show') && request()->route('report') === $reportSlug) aria-current="page" @endif>
                                    {{ $reportTitle }}
                                </a>
                            @endforeach
                        </div>
                    </details>
                    <a href="{{ route('features.show', ['feature' => 'datasheets']) }}"
                        @class(['mkt-dropdown-link', 'is-active' => request()->routeIs('features.show') && request()->route('feature') === 'datasheets'])
                        @if (request()->routeIs('features.show') && request()->route('feature') === 'datasheets') aria-current="page" @endif>
                        Datasheets
                    </a>
                    <a href="{{ route('home') }}#how-it-works" class="mkt-dropdown-link mkt-dropdown-link--mobile-only">
                        How it works
                    </a>
                </div>
            </details>
            <a href="{{ route('home') }}#how-it-works" class="mkt-nav-desktop-link">How it works</a>
        </nav>

        <a href="{{ route('login') }}" class="mkt-nav-signin">
            Sign in
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="m9 18 6-6-6-6"/>
            </svg>
        </a>
    </div>
    </div>
</header>
