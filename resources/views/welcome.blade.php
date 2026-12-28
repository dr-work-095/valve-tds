<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="mkt-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo-meta
        page-key="home"
        fallback-title="ValveDesk · Valve datasheets, orders & reports"
        fallback-description="ValveDesk helps industrial valve companies manage datasheets, sales orders, purchase orders, deliveries, and reports in one workspace."
        fallback-canonical="https://valvedesk.in"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest-body">
    <div class="guest-shell">
        <x-public-navigation />

        <main>
            <section class="guest-container guest-hero">
                <div class="guest-eyebrow-pill">
                    <span class="guest-eyebrow-dot"></span>
                    For valve manufacturers &amp; traders
                </div>
                <h1 class="guest-hero-title">
                    One workspace for <span>datasheets, orders &amp; reports</span>
                </h1>
                <p class="guest-hero-lead">
                    Create valve technical datasheets, track sales and purchase orders, record challans, and check GST reports — all in one simple place.
                </p>
                <div class="guest-hero-actions">
                    <a href="{{ route('login') }}" class="guest-btn-primary">
                        Sign in to workspace
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                    <a href="#features" class="guest-btn-secondary">Explore features</a>
                </div>
                <div class="guest-trust-row">
                    <span class="guest-trust-item"><span class="guest-trust-check">✓</span>Datasheets &amp; revisions</span>
                    <span class="guest-trust-item"><span class="guest-trust-check">✓</span>Sales &amp; purchase tracking</span>
                    <span class="guest-trust-item"><span class="guest-trust-check">✓</span>GST-ready CSV reports</span>
                </div>
            </section>

            <section class="guest-container guest-mockup-wrap" aria-label="ValveDesk workspace preview">
                <div class="guest-mockup">
                    <div class="guest-mockup-bar">
                        <div class="guest-mockup-dots" aria-hidden="true">
                            <span></span><span></span><span></span>
                        </div>
                        <div class="guest-mockup-url">valvedesk.in / sales-orders</div>
                        <span class="guest-mockup-badge">Live workspace</span>
                    </div>
                    <div class="guest-mockup-body">
                        <div class="guest-mockup-sidebar" aria-hidden="true">
                            <span class="guest-mockup-nav">Dashboard</span>
                            <span class="guest-mockup-nav">Datasheets</span>
                            <span class="guest-mockup-nav is-active">Sales orders</span>
                            <span class="guest-mockup-nav">Purchase orders</span>
                            <span class="guest-mockup-nav">Contacts</span>
                            <span class="guest-mockup-nav">Reports</span>
                        </div>
                        <div class="guest-mockup-main">
                            <div class="guest-mockup-kpis">
                                <div class="guest-mockup-kpi">
                                    <p class="guest-mockup-kpi-label">Approved sales</p>
                                    <p class="guest-mockup-kpi-val">₹ 18,97,334</p>
                                    <p class="guest-mockup-kpi-sub">24 orders this month</p>
                                </div>
                                <div class="guest-mockup-kpi">
                                    <p class="guest-mockup-kpi-label">Pending dispatch</p>
                                    <p class="guest-mockup-kpi-val">6 orders</p>
                                    <p class="guest-mockup-kpi-sub">Ready for challan</p>
                                </div>
                                <div class="guest-mockup-kpi">
                                    <p class="guest-mockup-kpi-label">Datasheets made</p>
                                    <p class="guest-mockup-kpi-val">48 PDFs</p>
                                    <p class="guest-mockup-kpi-sub">All revisions saved</p>
                                </div>
                            </div>
                            <div class="guest-mockup-table">
                                <div class="guest-mockup-row guest-mockup-row--head">
                                    <span>Order no.</span>
                                    <span>Customer</span>
                                    <span>Amount</span>
                                    <span>Status</span>
                                </div>
                                <div class="guest-mockup-row">
                                    <strong>SO-2026-014</strong>
                                    <span>Flow Control Industries</span>
                                    <span>₹ 1,45,200</span>
                                    <span class="guest-pill guest-pill--green">Dispatched</span>
                                </div>
                                <div class="guest-mockup-row">
                                    <strong>SO-2026-015</strong>
                                    <span>Apex Valve Solutions</span>
                                    <span>₹ 82,450</span>
                                    <span class="guest-pill guest-pill--blue">In Production</span>
                                </div>
                                <div class="guest-mockup-row">
                                    <strong>SO-2026-016</strong>
                                    <span>Precision Piping Ltd</span>
                                    <span>₹ 2,18,900</span>
                                    <span class="guest-pill guest-pill--amber">Ready</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="features" class="guest-container guest-section" aria-labelledby="features-heading">
                <div class="guest-section-head">
                    <p class="guest-section-kicker">Features</p>
                    <h2 id="features-heading" class="guest-section-title">Everything your valve business needs daily</h2>
                    <p class="guest-section-desc">Replace scattered Excel sheets and Word files with four connected modules built for real shop-floor and office work.</p>
                </div>
                <div class="guest-bento">
                    <article class="guest-feature-card">
                        <div class="guest-feature-icon guest-feature-icon--blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h5M8 16h7"/><path d="m14.5 10 4-4 2 2-4 4"/></svg>
                        </div>
                        <h3 class="guest-feature-title">Valve datasheets &amp; PDFs</h3>
                        <p class="guest-feature-text">Start from a saved valve model, fill operating details, keep every revision, and download a clean PDF ready to send to customers.</p>
                        <a href="{{ route('features.show', ['feature' => 'datasheets']) }}" class="guest-feature-cta">
                            Explore datasheets
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                        </a>
                    </article>

                    <article class="guest-feature-card">
                        <div class="guest-feature-icon guest-feature-icon--cyan">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 3h12l2 3v15l-3-2-3 2-3-2-3 2-3-2V6z"/><path d="M9 9h6M9 13h6"/></svg>
                        </div>
                        <h3 class="guest-feature-title">Sales orders &amp; challans</h3>
                        <p class="guest-feature-text">Raise GST sales orders, update order status from production to dispatch, and record delivery challans item by item.</p>
                        <a href="{{ route('features.show', ['feature' => 'sales-orders']) }}" class="guest-feature-cta">
                            Explore sales orders
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                        </a>
                    </article>

                    <article class="guest-feature-card">
                        <div class="guest-feature-icon guest-feature-icon--green">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M3 4h2l2.4 10.5a2 2 0 0 0 2 1.5h7.8a2 2 0 0 0 2-1.6L21 7H6"/></svg>
                        </div>
                        <h3 class="guest-feature-title">Purchase orders &amp; goods receipts</h3>
                        <p class="guest-feature-text">Create POs for raw materials or outsourcing, link them directly to sales orders, and log accepted and rejected qty on arrival.</p>
                        <a href="{{ route('features.show', ['feature' => 'purchase-orders']) }}" class="guest-feature-cta">
                            Explore purchase orders
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                        </a>
                    </article>

                    <article class="guest-feature-card">
                        <div class="guest-feature-icon guest-feature-icon--violet">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                        </div>
                        <h3 class="guest-feature-title">Order &amp; GST reports</h3>
                        <p class="guest-feature-text">Check pending deliveries, overdue items, supplier spend, HSN/SAC tax summaries, and export any table directly to CSV.</p>
                        <a href="{{ route('features.show', ['feature' => 'reports']) }}" class="guest-feature-cta">
                            Explore reports
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                        </a>
                    </article>
                </div>
            </section>

            <section id="how-it-works" class="guest-section guest-steps-band" aria-labelledby="how-it-works-heading">
                <div class="guest-container">
                    <div class="guest-section-head">
                        <p class="guest-section-kicker">How it works</p>
                        <h2 id="how-it-works-heading" class="guest-section-title">Up and running in three simple steps</h2>
                        <p class="guest-section-desc">Set up your catalog once, then prepare datasheets and orders faster every single day.</p>
                    </div>
                    <ol class="guest-steps-grid">
                        <li class="guest-step-card">
                            <span class="guest-step-badge">01</span>
                            <h3 class="guest-step-title">Add models &amp; contacts</h3>
                            <p class="guest-step-text">Save your valve models, dimensions, materials, tax slabs, and customer/supplier details in one place.</p>
                        </li>
                        <li class="guest-step-card">
                            <span class="guest-step-badge">02</span>
                            <h3 class="guest-step-title">Create sheets &amp; orders</h3>
                            <p class="guest-step-text">Generate revised technical datasheets and GST-calculated sales or purchase orders with live totals.</p>
                        </li>
                        <li class="guest-step-card">
                            <span class="guest-step-badge">03</span>
                            <h3 class="guest-step-title">Track delivery &amp; reports</h3>
                            <p class="guest-step-text">Update order status, record challans or goods receipts, and check pending balances anytime.</p>
                        </li>
                    </ol>
                </div>
            </section>

            <section class="guest-container guest-section" aria-labelledby="workspace-heading">
                <div class="guest-cta-card">
                    <h2 id="workspace-heading" class="guest-cta-title">Ready to open your workspace?</h2>
                    <p class="guest-cta-text">Sign in to manage your company catalog, datasheets, orders, and GST reports in one secure place.</p>
                    <a href="{{ route('login') }}" class="guest-btn-primary">
                        Sign in to ValveDesk
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </a>
                </div>
            </section>
        </main>

        <footer class="guest-container guest-footer">
            <p>&copy; {{ date('Y') }} ValveDesk</p>
            <nav class="guest-footer-links" aria-label="Footer navigation">
                <a href="{{ route('features.show', ['feature' => 'datasheets']) }}">Datasheets</a>
                <a href="{{ route('features.show', ['feature' => 'sales-orders']) }}">Sales Orders</a>
                <a href="{{ route('features.show', ['feature' => 'purchase-orders']) }}">Purchase Orders</a>
                <a href="{{ route('features.show', ['feature' => 'reports']) }}">Reports</a>
                <a href="{{ route('login') }}">Sign in</a>
            </nav>
        </footer>
    </div>
</body>
</html>
