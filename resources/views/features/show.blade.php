<x-layouts.marketing :page-title="$feature['title'].' · ValveDesk'" :description="$feature['description']">
    <div class="mkt-page mkt-theme-blue">
        <nav class="mkt-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span class="mkt-breadcrumb-sep">/</span>
            @if ($feature['is_report'] ?? false)
                <a href="{{ route('features.show', ['feature' => 'reports']) }}">Reports</a>
                <span class="mkt-breadcrumb-sep">/</span>
            @else
                <a href="{{ route('home') }}#features">Features</a>
                <span class="mkt-breadcrumb-sep">/</span>
            @endif
            <span class="mkt-breadcrumb-current">{{ $feature['title'] }}</span>
        </nav>

        <section class="mkt-split mkt-split--hero mkt-section" style="padding-top: 0; border-bottom: 1px solid #e2e8f0;" aria-labelledby="feature-title">
            <div>
                <p class="mkt-eyebrow">{{ $feature['eyebrow'] }}</p>
                <h1 id="feature-title" class="mkt-h1 mkt-h1--sm">{{ $feature['title'] }}</h1>
                <p class="mkt-lead">{{ $feature['description'] }}</p>
            </div>
            <a href="{{ route('login') }}" class="mkt-btn-primary">
                Sign in to your workspace
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
            </a>
        </section>

        @if (! empty($feature['report_pages']))
            <section class="mkt-section" aria-labelledby="report-pages-title">
                <div style="margin-bottom: 1.5rem;">
                    <h2 id="report-pages-title" class="mkt-h2" style="font-size: 1.5rem;">Explore the report areas</h2>
                    <p class="mkt-p" style="margin-top: 0.5rem;">Each area focuses on a different part of order activity.</p>
                </div>
                <div class="mkt-grid-3">
                    @foreach ($feature['report_pages'] as $reportPage)
                        <a href="{{ route('features.reports.show', ['report' => $reportPage['slug']]) }}" class="mkt-card mkt-card--link">
                            <h3 class="mkt-card-title" style="margin: 0;">{{ $reportPage['title'] }}</h3>
                            <p class="mkt-card-text">{{ $reportPage['description'] }}</p>
                            <span class="mkt-step-num" style="display: inline-flex; margin-top: 1rem;">View report area &rarr;</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if (! empty($feature['included_sections']))
            <section class="mkt-section mkt-section--top-border" aria-labelledby="included-sections-title">
                <div style="margin-bottom: 1.5rem;">
                    <p class="mkt-eyebrow">Datasheet structure</p>
                    <h2 id="included-sections-title" class="mkt-h2" style="font-size: 1.5rem;">The complete engineering and planning sections</h2>
                </div>
                <div class="mkt-grid-4">
                    @foreach ($feature['included_sections'] as $section)
                        <article class="mkt-card">
                            <h3 class="mkt-card-title" style="margin: 0; font-size: 0.9375rem;">{{ $section['title'] }}</h3>
                            <p class="mkt-card-text">{{ $section['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="mkt-split mkt-split--even mkt-section">
            <section aria-labelledby="feature-highlights-title">
                <h2 id="feature-highlights-title" class="mkt-h2" style="font-size: 1.5rem;">What it helps you do</h2>
                <ul class="mkt-list-plain">
                    @foreach ($feature['highlights'] as $highlight)
                        <li class="mkt-list-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                            <span>{{ $highlight }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="feature-workflow-title">
                <h2 id="feature-workflow-title" class="mkt-h2" style="font-size: 1.5rem;">A clear workflow</h2>
                <ol class="mkt-list-plain">
                    @foreach ($feature['steps'] as $index => $step)
                        <li class="mkt-list-item">
                            <span class="mkt-step-circle">{{ $index + 1 }}</span>
                            <span>{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        @if (! empty($feature['capabilities']))
            <section class="mkt-section mkt-section--top-border" aria-labelledby="feature-capabilities-title">
                <div style="margin-bottom: 1.5rem;">
                    <p class="mkt-eyebrow">{{ ($feature['is_report'] ?? false) ? 'Report scope' : 'Feature coverage' }}</p>
                    <h2 id="feature-capabilities-title" class="mkt-h2" style="font-size: 1.5rem;">
                        {{ ($feature['is_report'] ?? false) ? 'Included reports and measures' : 'Complete feature capabilities' }}
                    </h2>
                </div>
                <div class="mkt-grid-3">
                    @foreach ($feature['capabilities'] as $capability)
                        <article class="mkt-card">
                            <h3 class="mkt-card-title" style="margin: 0; font-size: 0.9375rem;">{{ $capability['title'] }}</h3>
                            <p class="mkt-card-text">{{ $capability['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if (! empty($feature['guardrails']))
            <section class="mkt-dark-band" style="margin-bottom: 2.5rem;" aria-labelledby="feature-controls-title">
                <div class="mkt-split">
                    <div>
                        <p class="mkt-eyebrow" style="color: #93c5fd;">Controls and boundaries</p>
                        <h2 id="feature-controls-title" class="mkt-h2" style="font-size: 1.5rem;">What to know before using it</h2>
                    </div>
                    <ul class="mkt-grid-2 mkt-step-list">
                        @foreach ($feature['guardrails'] as $guardrail)
                            <li class="mkt-dark-item">{{ $guardrail }}</li>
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
            <section style="margin-bottom: 2.5rem;" aria-labelledby="related-feature-title">
                <h2 id="related-feature-title" class="mkt-h2" style="font-size: 1.5rem;">Explore connected features</h2>
                <div class="mkt-grid-2" style="margin-top: 1.25rem;">
                    @foreach ($relatedLinks as $relatedLink)
                        <a href="{{ $relatedLink['url'] }}" class="mkt-card mkt-card--link">
                            <h3 class="mkt-card-title" style="margin: 0;">{{ $relatedLink['title'] }}</h3>
                            <p class="mkt-card-text">{{ $relatedLink['description'] }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mkt-cta-soft" aria-label="Sign in to ValveDesk">
            <div>
                <h2 class="mkt-h2" style="font-size: 1.375rem; margin: 0;">Ready to use {{ $feature['title'] }}?</h2>
                <p class="mkt-p" style="margin-top: 0.5rem;">Sign in to open your company's secure ValveDesk workspace.</p>
            </div>
            <a href="{{ route('login') }}" class="mkt-btn-primary">Sign in</a>
        </section>
    </div>
</x-layouts.marketing>
