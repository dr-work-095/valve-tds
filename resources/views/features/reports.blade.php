<x-layouts.marketing
    page-title="Reports & Metrics · ValveDesk"
    description="See sales, purchasing, due orders, deliveries and receiving clearly with simple reports."
>
    <div class="mkt-page mkt-theme-emerald">
        <nav class="mkt-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span class="mkt-breadcrumb-sep">/</span>
            <a href="{{ route('home') }}#features">Features</a>
            <span class="mkt-breadcrumb-sep">/</span>
            <span class="mkt-breadcrumb-current">Reports</span>
        </nav>

        <section class="mkt-hero" aria-labelledby="feature-title">
            <div>
                <div class="mkt-pill-badge">
                    <span class="mkt-pill-dot"></span>
                    Simple answers for daily decisions
                </div>
                <h1 id="feature-title" class="mkt-h1">
                    See the whole business, <span>without confusing charts.</span>
                </h1>
                <p class="mkt-lead">
                    Check due sales, supplier purchases, customer activity, pending delivery and receiving work in easy-to-read reports.
                </p>
                <div class="mkt-hero-actions">
                    <a href="{{ route('login') }}" class="mkt-btn-primary">
                        Open your workspace
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </a>
                    <span class="mkt-hero-note">Clear reports for owners and teams</span>
                </div>
                <div class="mkt-benefit-pills">
                    <span class="mkt-benefit-pill"><span class="mkt-dot-emerald"></span>Simple totals</span>
                    <span class="mkt-benefit-pill"><span class="mkt-dot-blue"></span>Excel CSV</span>
                    <span class="mkt-benefit-pill"><span class="mkt-dot-orange"></span>PDF download</span>
                </div>
            </div>

            <div class="mkt-preview-wrap">
                <div class="mkt-preview-glow"></div>
                <div class="mkt-preview-card">
                    <div class="mkt-preview-head">
                        <div>
                            <p class="mkt-kv-label">Business view</p>
                            <p class="mkt-kv-val" style="font-size: 1rem;">December 2026</p>
                        </div>
                        <span class="mkt-badge-ready">Up to date</span>
                    </div>
                    <div class="mkt-preview-body">
                        <div class="mkt-grid-2">
                            <div class="mkt-preview-subcard">
                                <p class="mkt-kv-label">Sales approved</p>
                                <p class="mkt-kv-val" style="font-size: 1.5rem;">₹24.6 lakh</p>
                                <p style="margin: 0.25rem 0 0; font-size: 0.875rem; font-weight: 700; color: #047857;">18 orders</p>
                            </div>
                            <div class="mkt-preview-subcard">
                                <p class="mkt-kv-label">Purchase approved</p>
                                <p class="mkt-kv-val" style="font-size: 1.5rem;">₹13.2 lakh</p>
                                <p style="margin: 0.25rem 0 0; font-size: 0.875rem; font-weight: 700; color: #0e7490;">11 orders</p>
                            </div>
                            <div class="mkt-preview-subcard mkt-card--tinted mkt-theme-orange">
                                <p class="mkt-kv-label" style="color: #c2410c;">Due for delivery</p>
                                <p class="mkt-kv-val" style="font-size: 1.5rem;">₹6.8 lakh</p>
                                <p style="margin: 0.25rem 0 0; font-size: 0.875rem; font-weight: 700; color: #c2410c;">5 items</p>
                            </div>
                            <div class="mkt-preview-subcard mkt-card--tinted mkt-theme-blue">
                                <p class="mkt-kv-label" style="color: #1d4ed8;">Still to receive</p>
                                <p class="mkt-kv-val" style="font-size: 1.5rem;">₹3.4 lakh</p>
                                <p style="margin: 0.25rem 0 0; font-size: 0.875rem; font-weight: 700; color: #1d4ed8;">7 items</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mkt-section" aria-labelledby="report-areas-title">
            <div class="mkt-section-center">
                <p class="mkt-eyebrow">Choose what you want to see</p>
                <h2 id="report-areas-title" class="mkt-h2">Five reports for the questions you ask every day</h2>
            </div>
            <div class="mkt-grid-3" style="margin-top: 3rem;">
                @foreach ([
                    ['slug' => 'overview-schedule', 'number' => '01', 'title' => 'Overview & Schedule', 'description' => 'See work in production, due orders and drafts waiting for approval.', 'theme' => 'mkt-theme-blue'],
                    ['slug' => 'sales-analytics', 'number' => '02', 'title' => 'Sales Analytics', 'description' => 'Review customers, projects, valves, sales value and team activity.', 'theme' => 'mkt-theme-emerald'],
                    ['slug' => 'procurement-analytics', 'number' => '03', 'title' => 'Purchase Analytics', 'description' => 'Compare suppliers, spend, materials, GST and purchase activity.', 'theme' => 'mkt-theme-cyan'],
                    ['slug' => 'cross-order-links', 'number' => '04', 'title' => 'Linked Orders', 'description' => 'Match Sales Orders with Purchase Orders and spot missing buying work.', 'theme' => 'mkt-theme-violet'],
                    ['slug' => 'delivery-receiving', 'number' => '05', 'title' => 'Delivery & Receiving', 'description' => 'Follow what is still to send, receive or record in the register.', 'theme' => 'mkt-theme-orange'],
                ] as $report)
                    <a href="{{ route('features.reports.show', ['report' => $report['slug']]) }}" class="mkt-card mkt-card--tinted mkt-card--link {{ $report['theme'] }}">
                        <span class="mkt-step-num">{{ $report['number'] }}</span>
                        <h3 class="mkt-card-title">{{ $report['title'] }}</h3>
                        <p class="mkt-card-text">{{ $report['description'] }}</p>
                        <span style="display: inline-flex; margin-top: 1.25rem; font-size: 0.875rem; font-weight: 800; color: #020617;">View report &rarr;</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="mkt-section mkt-section--bordered" aria-labelledby="reports-simple-title">
            <div class="mkt-split">
                <div>
                    <p class="mkt-eyebrow mkt-theme-blue">Made for action</p>
                    <h2 id="reports-simple-title" class="mkt-h2">From a question to a clear answer</h2>
                </div>
                <ol class="mkt-grid-2 mkt-step-list">
                    @foreach ([
                        ['01', 'Choose a report', 'Select overview, sales, purchase, linked order or delivery and receiving.'],
                        ['02', 'Apply filters', 'Narrow the view by date, customer, supplier, product, project or team member.'],
                        ['03', 'Read the result', 'See totals and rows together so the next follow-up is clear.'],
                        ['04', 'Save or share', 'Export one section to Excel CSV or download the report as PDF.'],
                    ] as [$number, $title, $description])
                        <li class="mkt-card">
                            <span class="mkt-step-num">{{ $number }}</span>
                            <h3 class="mkt-card-title" style="margin-top: 0.75rem;">{{ $title }}</h3>
                            <p class="mkt-card-text">{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="mkt-section">
            <div class="mkt-grid-4">
                @foreach ([
                    ['title' => 'No extra spreadsheets', 'description' => 'Reports use the order and delivery data already entered.'],
                    ['title' => 'Filters on demand', 'description' => 'View only the date, customer or item range you need.'],
                    ['title' => 'Excel friendly', 'description' => 'Download sections into CSV and continue working in Excel.'],
                    ['title' => 'PDF ready', 'description' => 'Download the current report for a meeting or record.'],
                ] as $point)
                    <article class="mkt-card">
                        <h3 class="mkt-card-title" style="margin: 0; font-size: 1rem;">{{ $point['title'] }}</h3>
                        <p class="mkt-card-text">{{ $point['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="mkt-cta-band" style="margin-bottom: 2rem;">
            <div class="mkt-cta-inner">
                <div>
                    <h2>Know what needs attention today</h2>
                    <p>Sign in to open the reports and follow your next sales, purchase or delivery action.</p>
                </div>
                <a href="{{ route('login') }}" class="mkt-btn-white">
                    Sign in to ValveDesk
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                </a>
            </div>
        </section>
    </div>
</x-layouts.marketing>
