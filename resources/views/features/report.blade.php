<x-layouts.marketing
    :page-title="$feature['title'].' · ValveDesk'"
    :description="$feature['description']"
>
    @php
        $stories = [
            'overview-schedule' => [
                'eyebrow' => 'Work order and delivery schedule',
                'heading' => 'Know what is due and what needs approval.',
                'intro' => 'See orders in production, items due for delivery or receipt, drafts waiting and work that may become late.',
                'theme' => 'mkt-theme-blue',
                'preview' => ['title' => 'Today’s work', 'items' => [['label' => 'Due for delivery', 'value' => '₹6.8 lakh'], ['label' => 'Purchase receiving', 'value' => '₹3.4 lakh'], ['label' => 'Draft orders', 'value' => '4 orders']]],
                'benefits' => [
                    ['title' => 'Follow production', 'description' => 'Check every Sales Order stage, from approval to dispatch and completion.'],
                    ['title' => 'Find due items', 'description' => 'See which customer delivery or supplier receiving date is close or late.'],
                    ['title' => 'Clear old drafts', 'description' => 'Find orders that have not been approved and may be holding up work.'],
                ],
            ],
            'sales-analytics' => [
                'eyebrow' => 'Sales and customer review',
                'heading' => 'Understand where sales are coming from.',
                'intro' => 'Review customer, project, valve, GST and team sales information in simple sections.',
                'theme' => 'mkt-theme-emerald',
                'preview' => ['title' => 'December sales', 'items' => [['label' => 'Approved sales', 'value' => '₹24.6 lakh'], ['label' => 'Top customer', 'value' => '₹8.2 lakh'], ['label' => 'Open orders', 'value' => '18 orders']]],
                'benefits' => [
                    ['title' => 'Customer performance', 'description' => 'See repeat customers, sales value and recent order activity.'],
                    ['title' => 'Project review', 'description' => 'Check the value and status of work for each customer project.'],
                    ['title' => 'Valve demand', 'description' => 'Identify popular valve types, sizes, pressure classes and quantities.'],
                ],
            ],
            'procurement-analytics' => [
                'eyebrow' => 'Supplier and purchase review',
                'heading' => 'Know where purchase money is going.',
                'intro' => 'Compare suppliers, monthly spending, materials, GST and purchase team activity in clear views.',
                'theme' => 'mkt-theme-cyan',
                'preview' => ['title' => 'December purchasing', 'items' => [['label' => 'Approved purchase', 'value' => '₹13.2 lakh'], ['label' => 'Top supplier', 'value' => '₹4.8 lakh'], ['label' => 'Open POs', 'value' => '11 orders']]],
                'benefits' => [
                    ['title' => 'Supplier comparison', 'description' => 'See supplier spend and average delivery time before placing the next order.'],
                    ['title' => 'Item demand', 'description' => 'Review valves, castings, materials and custom items purchased most often.'],
                    ['title' => 'Purchase control', 'description' => 'Check discounts, GST, due receiving and team purchase activity.'],
                ],
            ],
            'cross-order-links' => [
                'eyebrow' => 'Sales and purchase connection',
                'heading' => 'Connect customer work with supplier buying.',
                'intro' => 'Match Sales Orders and Purchase Orders so no external or trading work is missed.',
                'theme' => 'mkt-theme-violet',
                'preview' => ['title' => 'Linked work', 'items' => [['label' => 'Linked orders', 'value' => '8 pairs'], ['label' => 'Buying still needed', 'value' => '3 orders'], ['label' => 'Schedule risk', 'value' => '2 items']]],
                'benefits' => [
                    ['title' => 'Check linked orders', 'description' => 'Compare customer dates and supplier expected dates side by side.'],
                    ['title' => 'Find missing buying', 'description' => 'Spot trading or outsourcing sales work that does not yet have a Purchase Order.'],
                    ['title' => 'Review partners', 'description' => 'See contacts who buy from you and also supply goods or job work to you.'],
                ],
            ],
            'delivery-receiving' => [
                'eyebrow' => 'Dispatch and goods receiving',
                'heading' => 'Track what is still to send or receive.',
                'intro' => 'Follow delivered quantity, goods received, rejected quantity, pending quantity and dispatch records.',
                'theme' => 'mkt-theme-orange',
                'preview' => ['title' => 'Movement today', 'items' => [['label' => 'Still to send', 'value' => '₹6.8 lakh'], ['label' => 'Still to receive', 'value' => '₹3.4 lakh'], ['label' => 'Overdue', 'value' => '5 items']]],
                'benefits' => [
                    ['title' => 'Dispatch follow-up', 'description' => 'See remaining Sales Order quantity, date and partial delivery status.'],
                    ['title' => 'Goods receiving', 'description' => 'Check accepted, rejected and pending purchase quantities for every supplier.'],
                    ['title' => 'Movement register', 'description' => 'Review challans and goods receipts with date, number and note details.'],
                ],
            ],
        ];
        $story = $stories[$feature['slug']];
    @endphp

    <div class="mkt-page {{ $story['theme'] }}">
        <nav class="mkt-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span class="mkt-breadcrumb-sep">/</span>
            <a href="{{ route('features.show', ['feature' => 'reports']) }}">Reports</a>
            <span class="mkt-breadcrumb-sep">/</span>
            <span class="mkt-breadcrumb-current">{{ $feature['title'] }}</span>
        </nav>

        <section class="mkt-hero" aria-labelledby="feature-title">
            <div>
                <div class="mkt-pill-badge">
                    <span class="mkt-pill-dot"></span>
                    {{ $story['eyebrow'] }}
                </div>
                <h1 id="feature-title" class="mkt-h1">{{ $story['heading'] }}</h1>
                <p class="mkt-lead">{{ $story['intro'] }}</p>
                <div class="mkt-hero-actions">
                    <a href="{{ route('login') }}" class="mkt-btn-primary">
                        Open your workspace
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </a>
                    <span class="mkt-hero-note">Clear, practical and easy to read</span>
                </div>
            </div>

            <div class="mkt-preview-wrap">
                <div class="mkt-preview-glow"></div>
                <div class="mkt-preview-card">
                    <div class="mkt-preview-head">
                        <div>
                            <p class="mkt-kv-label">Report preview</p>
                            <p class="mkt-kv-val" style="font-size: 1rem;">{{ $story['preview']['title'] }}</p>
                        </div>
                        <span class="mkt-badge-neutral">This month</span>
                    </div>
                    <div class="mkt-preview-body">
                        @foreach ($story['preview']['items'] as $item)
                            <div class="mkt-preview-subcard" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
                                <p class="mkt-kv-label" style="color: #475569; font-size: 0.875rem;">{{ $item['label'] }}</p>
                                <p class="mkt-kv-val" style="font-size: 1.125rem; margin: 0;">{{ $item['value'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section class="mkt-section mkt-section--bordered" aria-labelledby="report-benefits-title">
            <div class="mkt-section-center">
                <p class="mkt-eyebrow">How this report helps</p>
                <h2 id="report-benefits-title" class="mkt-h2">Turn business numbers into the next action</h2>
            </div>
            <div class="mkt-grid-3" style="margin-top: 3rem;">
                @foreach ($story['benefits'] as $benefit)
                    <article class="mkt-card mkt-card--tinted">
                        <span class="mkt-card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 19V9m5 10V5m5 14v-7m5 7V3"/></svg>
                        </span>
                        <h3 class="mkt-card-title">{{ $benefit['title'] }}</h3>
                        <p class="mkt-card-text">{{ $benefit['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="mkt-section" aria-labelledby="report-workflow-title">
            <div class="mkt-split">
                <div>
                    <p class="mkt-eyebrow">How to use it</p>
                    <h2 id="report-workflow-title" class="mkt-h2">A clear answer in four steps</h2>
                </div>
                <ol class="mkt-grid-2 mkt-step-list">
                    @foreach ([
                        ['01', 'Choose the period', 'Select the date range and date basis that match your question.'],
                        ['02', 'Apply filters', 'Narrow the view by customer, supplier, project, product or team member.'],
                        ['03', 'Read totals and rows', 'Check the summary first, then open the detailed table or section.'],
                        ['04', 'Export or share', 'Download an Excel CSV section or save the report as PDF.'],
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

        <section class="mkt-dark-band" aria-labelledby="report-details-title">
            <div class="mkt-split" style="align-items: center;">
                <div>
                    <p class="mkt-eyebrow" style="color: #93c5fd;">Good to know</p>
                    <h2 id="report-details-title" class="mkt-h2">Private and practical</h2>
                </div>
                <ul class="mkt-grid-2 mkt-step-list">
                    @foreach ([
                        'Only your company data is shown',
                        'Date and status filters update the result',
                        'Excel CSV files are ready to open',
                        'PDF downloads use the same selected filters',
                    ] as $point)
                        <li class="mkt-dark-item">
                            <span class="mkt-dark-check">✓</span>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="mkt-section">
            <div class="mkt-cta-band">
                <div class="mkt-cta-inner">
                    <div>
                        <h2>See the result and take action</h2>
                        <p>Sign in to open {{ $feature['title'] }} and review your latest business data.</p>
                    </div>
                    <a href="{{ route('login') }}" class="mkt-btn-white">
                        Sign in to ValveDesk
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </a>
                </div>
            </div>
        </section>
    </div>
</x-layouts.marketing>
