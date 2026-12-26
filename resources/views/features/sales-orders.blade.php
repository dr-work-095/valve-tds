<x-layouts.marketing
    page-title="Sales Orders · ValveDesk"
    description="Create sales orders, calculate GST and totals, follow production, and record deliveries in one simple workspace."
>
    <div class="mkt-page mkt-theme-blue">
        <nav class="mkt-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span class="mkt-breadcrumb-sep">/</span>
            <a href="{{ route('home') }}#features">Features</a>
            <span class="mkt-breadcrumb-sep">/</span>
            <span class="mkt-breadcrumb-current">Sales Orders</span>
        </nav>

        <section class="mkt-hero" aria-labelledby="feature-title">
            <div>
                <div class="mkt-pill-badge mkt-theme-orange">
                    <span class="mkt-pill-dot"></span>
                    From customer enquiry to delivery
                </div>
                <h1 id="feature-title" class="mkt-h1">
                    Every sales order, <span>clear and under control.</span>
                </h1>
                <p class="mkt-lead">
                    Add customer details, products, prices, GST and delivery dates. Then follow the order from approval to final delivery — all in one place.
                </p>
                <div class="mkt-hero-actions">
                    <a href="{{ route('login') }}" class="mkt-btn-primary">
                        Open your workspace
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </a>
                    <span class="mkt-hero-note">For Indian valve businesses</span>
                </div>
                <div class="mkt-benefit-pills">
                    <span class="mkt-benefit-pill"><span class="mkt-dot-blue"></span>Customer PO</span>
                    <span class="mkt-benefit-pill"><span class="mkt-dot-emerald"></span>GST ready</span>
                    <span class="mkt-benefit-pill"><span class="mkt-dot-orange"></span>Delivery tracking</span>
                </div>
            </div>

            <div class="mkt-preview-wrap">
                <div class="mkt-preview-glow"></div>
                <div class="mkt-preview-card">
                    <div class="mkt-preview-head">
                        <div>
                            <p class="mkt-kv-label">Sales order</p>
                            <p class="mkt-kv-val" style="font-size: 1rem;">SO-2026-0048</p>
                        </div>
                        <span class="mkt-badge-ready">Approved</span>
                    </div>
                    <div class="mkt-preview-body">
                        <div class="mkt-preview-subcard">
                            <p class="mkt-kv-label">Customer</p>
                            <p class="mkt-kv-val" style="font-size: 1.125rem;">Apex Process Systems</p>
                            <p class="mkt-kv-label" style="color: #475569; margin-top: 0.25rem;">Customer PO: APS-PO-1182</p>
                        </div>
                        <div class="mkt-preview-subcard" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
                            <div>
                                <p class="mkt-kv-val">Globe control valve</p>
                                <p class="mkt-kv-label" style="color: #475569; margin-top: 0.25rem;">2 inch · 300 class · 12 nos</p>
                            </div>
                            <p class="mkt-kv-val" style="font-size: 1.125rem;">₹8,85,000</p>
                        </div>
                        <div class="mkt-preview-dark">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <span style="font-size: 0.875rem; font-weight: 700; color: #cbd5e1;">Order total with GST</span>
                                <span style="font-size: 1.5rem; font-weight: 800;">₹10,44,300</span>
                            </div>
                            <div class="mkt-progress-track mkt-progress-track--dark" style="margin-top: 1.25rem;">
                                <div class="mkt-progress-fill" style="width: 75%;"></div>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-top: 0.75rem; font-size: 0.75rem; font-weight: 700; color: #cbd5e1;">
                                <span>Production</span>
                                <span>Expected: 24 Dec</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mkt-section mkt-section--bordered" aria-labelledby="sales-problems-title">
            <div class="mkt-section-center">
                <p class="mkt-eyebrow">One simple workflow</p>
                <h2 id="sales-problems-title" class="mkt-h2">No more chasing files, sheets and follow-ups</h2>
                <p class="mkt-p">Your team sees the same customer order, price, delivery date and latest progress.</p>
            </div>
            <div class="mkt-grid-3" style="margin-top: 3rem;">
                <article class="mkt-card mkt-card--tinted mkt-theme-blue">
                    <span class="mkt-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h16v16H4zM8 9h8M8 13h5"/></svg></span>
                    <h3 class="mkt-card-title">Easy order entry</h3>
                    <p class="mkt-card-text">Choose a saved customer and product, or add a custom item. Enter quantity, rate, discount, GST and delivery date.</p>
                </article>
                <article class="mkt-card mkt-card--tinted mkt-theme-emerald">
                    <span class="mkt-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg></span>
                    <h3 class="mkt-card-title">Correct totals</h3>
                    <p class="mkt-card-text">ValveDesk calculates the subtotal, discount, GST and final amount. No manual Excel formula work.</p>
                </article>
                <article class="mkt-card mkt-card--tinted mkt-theme-orange">
                    <span class="mkt-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <h3 class="mkt-card-title">Clear follow-up</h3>
                    <p class="mkt-card-text">See what is approved, in production, on hold, ready to dispatch, partly delivered or completed.</p>
                </article>
            </div>
        </section>

        <section class="mkt-section" aria-labelledby="sales-journey-title">
            <div class="mkt-split">
                <div>
                    <p class="mkt-eyebrow mkt-theme-orange">How it works</p>
                    <h2 id="sales-journey-title" class="mkt-h2">A sales order is ready in a few simple steps</h2>
                    <p class="mkt-p">Review everything before approval. Once approved, price and quantity details stay safely locked.</p>
                </div>
                <ol class="mkt-grid-2 mkt-step-list">
                    @foreach ([
                        ['01', 'Choose customer', 'Select an existing customer or use a saved business contact. Add the customer PO and project name.'],
                        ['02', 'Add items', 'Choose valves from your product list or add manufacturing, trading, outsourcing and service work.'],
                        ['03', 'Check price and GST', 'Review quantity, rate, discount, GST, amount and delivery date for every item.'],
                        ['04', 'Approve and follow', 'Approve the order, update progress, create a Purchase Order when needed, and record deliveries.'],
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

        <section class="mkt-dark-band" aria-labelledby="delivery-status-title">
            <div class="mkt-split" style="align-items: center;">
                <div>
                    <p class="mkt-eyebrow" style="color: #67e8f9;">Stay on time</p>
                    <h2 id="delivery-status-title" class="mkt-h2">Everyone knows the next step</h2>
                    <p class="mkt-p">Sales, production and dispatch teams can quickly see where each order stands.</p>
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
                    @foreach (['Draft', 'Approved', 'In Production', 'On Hold', 'Ready to Dispatch', 'Partly Delivered', 'Completed'] as $status)
                        <span class="mkt-chip">{{ $status }}</span>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="mkt-section" aria-labelledby="sales-benefits-title">
            <div class="mkt-split mkt-split--even">
                <div>
                    <p class="mkt-eyebrow">Built for daily work</p>
                    <h2 id="sales-benefits-title" class="mkt-h2">Everything your team needs after an order is booked</h2>
                </div>
                <ul class="mkt-grid-2 mkt-step-list">
                    @foreach ([
                        'Professional PDF for customers',
                        'Delivery challan entry',
                        'Pending quantity tracking',
                        'Linked Purchase Orders',
                        'Customer and product history saved',
                        'Reports for late and due orders',
                    ] as $benefit)
                        <li class="mkt-card" style="display: flex; align-items: center; gap: 0.75rem; padding: 1rem; font-size: 0.875rem; font-weight: 700;">
                            <span class="mkt-dark-check" style="background: #d1fae5; color: #047857;">✓</span>
                            {{ $benefit }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="mkt-cta-band" aria-labelledby="sales-cta-title">
            <div class="mkt-cta-inner">
                <div>
                    <h2 id="sales-cta-title">Make every customer commitment easy to follow</h2>
                    <p>Sign in to create Sales Orders, manage deliveries and keep your team updated.</p>
                </div>
                <a href="{{ route('login') }}" class="mkt-btn-white">
                    Sign in to ValveDesk
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                </a>
            </div>
        </section>
    </div>
</x-layouts.marketing>
