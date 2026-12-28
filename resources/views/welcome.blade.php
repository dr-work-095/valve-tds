<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="mkt-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ValveDesk helps industrial valve companies manage datasheets, sales orders, purchase orders, deliveries, and reports in one workspace.">
    <link rel="canonical" href="https://valvedesk.in">
    <title>ValveDesk · Valve datasheets, orders &amp; reports</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="mkt-body mkt-theme-blue">
    <div class="mkt-shell">
        <div class="mkt-bg-top"></div>
        <div class="mkt-blob-left"></div>
        <div class="mkt-blob-right"></div>

        <x-public-navigation />

        <main class="mkt-container">
            <div class="mkt-hero mkt-hero--home">
                <section>
                    <div class="mkt-pill-badge">
                        <span class="mkt-pill-dot"></span>
                        For valve manufacturers &amp; traders
                    </div>
                    <h1 class="mkt-h1">
                        Datasheets &amp; orders, <span>made simple.</span>
                    </h1>
                    <p class="mkt-lead">
                        Manage valve datasheets, sales orders, purchase orders, challans, and GST reports in one clean workspace.
                    </p>
                    <div class="mkt-hero-actions">
                        <a href="{{ route('login') }}" class="mkt-btn-primary">
                            Sign in to workspace
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M5 12h14m-5-5 5 5-5 5"/>
                            </svg>
                        </a>
                        <a href="#features" class="mkt-btn-secondary">Explore features</a>
                    </div>
                    <div class="mkt-benefit-pills">
                        <span class="mkt-benefit-pill"><span class="mkt-dot-blue"></span>Datasheets &amp; PDFs</span>
                        <span class="mkt-benefit-pill"><span class="mkt-dot-emerald"></span>SO &amp; PO tracking</span>
                        <span class="mkt-benefit-pill"><span class="mkt-dot-cyan"></span>GST-ready reports</span>
                    </div>
                </section>

                <section class="mkt-preview-wrap" aria-label="ValveDesk workspace preview">
                    <div class="mkt-preview-glow"></div>
                    <div class="mkt-preview-card">
                        <div class="mkt-preview-head">
                            <div>
                                <p class="mkt-kv-label mkt-preview-title">Datasheet workspace</p>
                                <p class="mkt-kv-label">Document overview</p>
                            </div>
                            <span class="mkt-badge-ready">Ready</span>
                        </div>
                        <div class="mkt-preview-body">
                            <div class="mkt-preview-subcard">
                                <div class="mkt-preview-subcard-head">
                                    <div>
                                        <p class="mkt-eyebrow mkt-preview-eyebrow">Technical datasheet</p>
                                        <h2 class="mkt-preview-doc-title">Control Valve</h2>
                                        <p class="mkt-kv-label mkt-preview-doc-ref">VD-CS-001 · Revision 02</p>
                                    </div>
                                    <span class="mkt-brand-icon mkt-preview-doc-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path d="M3 8h5l3-3h2l3 3h5v8h-5l-3 3h-2l-3-3H3z"/>
                                            <path d="M8 8v8m8-8v8"/>
                                        </svg>
                                    </span>
                                </div>
                                <div class="mkt-kv-grid">
                                    <div><p class="mkt-kv-label">Valve type</p><p class="mkt-kv-val">Globe control</p></div>
                                    <div><p class="mkt-kv-label">Line size</p><p class="mkt-kv-val">2 inch</p></div>
                                    <div><p class="mkt-kv-label">Pressure class</p><p class="mkt-kv-val">ASME 300</p></div>
                                    <div><p class="mkt-kv-label">Status</p><p class="mkt-kv-val">Ready to share</p></div>
                                </div>
                                <div class="mkt-progress-track">
                                    <div class="mkt-progress-fill" style="width: 100%;"></div>
                                </div>
                                <div class="mkt-progress-meta">
                                    <span>Datasheet complete</span>
                                    <strong>100%</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <section id="features" class="mkt-section mkt-section--top-border" aria-labelledby="features-heading">
                <div class="mkt-split">
                    <div>
                        <p class="mkt-eyebrow">Everything in one place</p>
                        <h2 id="features-heading" class="mkt-h2">Built for daily valve sales, engineering, and purchase work</h2>
                        <p class="mkt-p">Stop switching between spreadsheets and Word files. Keep valve models, customer orders, supplier POs, and reports connected.</p>
                    </div>
                    <div class="mkt-feature-list">
                        <article class="mkt-feature-row">
                            <div class="mkt-card-icon mkt-theme-blue">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h5M8 16h7"/><path d="m14.5 10 4-4 2 2-4 4"/></svg>
                            </div>
                            <div>
                                <h3 class="mkt-card-title mkt-feature-title">Valve datasheets &amp; PDFs</h3>
                                <p class="mkt-card-text">Pick a saved valve model, fill project details, track revisions, and download a clean customer-ready PDF in seconds.</p>
                                <a href="{{ route('features.show', ['feature' => 'datasheets']) }}" class="mkt-feature-link">
                                    Learn more
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                                </a>
                            </div>
                        </article>
                        <article class="mkt-feature-row">
                            <div class="mkt-card-icon mkt-theme-cyan">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 3h12l2 3v15l-3-2-3 2-3-2-3 2-3-2V6z"/><path d="M9 9h6M9 13h6"/></svg>
                            </div>
                            <div>
                                <h3 class="mkt-card-title mkt-feature-title">Sales orders &amp; challans</h3>
                                <p class="mkt-card-text">Create GST sales orders, track production and dispatch status step by step, and record delivery challans against each item.</p>
                                <a href="{{ route('features.show', ['feature' => 'sales-orders']) }}" class="mkt-feature-link">
                                    Learn more
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                                </a>
                            </div>
                        </article>
                        <article class="mkt-feature-row">
                            <div class="mkt-card-icon mkt-theme-emerald">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M3 4h2l2.4 10.5a2 2 0 0 0 2 1.5h7.8a2 2 0 0 0 2-1.6L21 7H6"/></svg>
                            </div>
                            <div>
                                <h3 class="mkt-card-title mkt-feature-title">Purchase orders &amp; goods receipts</h3>
                                <p class="mkt-card-text">Raise POs for materials or outsourcing, link them to sales orders, and record accepted and rejected qty on arrival.</p>
                                <a href="{{ route('features.show', ['feature' => 'purchase-orders']) }}" class="mkt-feature-link">
                                    Learn more
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                                </a>
                            </div>
                        </article>
                        <article class="mkt-feature-row">
                            <div class="mkt-card-icon mkt-theme-violet">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                            </div>
                            <div>
                                <h3 class="mkt-card-title mkt-feature-title">Order &amp; GST reports</h3>
                                <p class="mkt-card-text">See pending deliveries, overdue items, supplier spend, HSN/SAC tax summaries, and export any table directly to CSV.</p>
                                <a href="{{ route('features.show', ['feature' => 'reports']) }}" class="mkt-feature-link">
                                    Learn more
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                                </a>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="how-it-works" class="mkt-section" aria-labelledby="how-it-works-heading">
                <div class="mkt-dark-band mkt-split">
                    <div>
                        <p class="mkt-eyebrow mkt-dark-eyebrow">How it works</p>
                        <h2 id="how-it-works-heading" class="mkt-h2">From catalog setup to dispatch in three simple steps</h2>
                        <p class="mkt-p">Set up your valve models once, then create accurate datasheets and orders faster every day.</p>
                    </div>
                    <ol class="mkt-step-list mkt-dark-step-list">
                        <li class="mkt-feature-row mkt-dark-step-row">
                            <span class="mkt-step-num mkt-dark-step-num">01</span>
                            <div>
                                <h3 class="mkt-dark-step-title">Add your models &amp; contacts</h3>
                                <p class="mkt-dark-step-text">Save valve models, dimensions, materials, tax slabs, and customer/supplier details once for your whole team.</p>
                            </div>
                        </li>
                        <li class="mkt-feature-row mkt-dark-step-row">
                            <span class="mkt-step-num mkt-dark-step-num">02</span>
                            <div>
                                <h3 class="mkt-dark-step-title">Create datasheets &amp; orders</h3>
                                <p class="mkt-dark-step-text">Generate revised TDS sheets and raise GST-calculated sales or purchase orders with live totals.</p>
                            </div>
                        </li>
                        <li class="mkt-feature-row mkt-dark-step-row">
                            <span class="mkt-step-num mkt-dark-step-num">03</span>
                            <div>
                                <h3 class="mkt-dark-step-title">Track delivery &amp; review reports</h3>
                                <p class="mkt-dark-step-text">Update order status, record challans or goods receipts, and check pending balances anytime.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </section>

            <section class="mkt-section mkt-section--flush-top" aria-labelledby="workspace-heading">
                <div class="mkt-cta-soft">
                    <div>
                        <p class="mkt-eyebrow">Your company workspace</p>
                        <h2 id="workspace-heading" class="mkt-h2 mkt-cta-soft-title">Ready to open your workspace?</h2>
                        <p class="mkt-p mkt-cta-soft-text">Sign in to access your isolated company catalog, orders, datasheets, and reports.</p>
                    </div>
                    <a href="{{ route('login') }}" class="mkt-btn-primary">
                        Sign in to ValveDesk
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </a>
                </div>
            </section>
        </main>

        <footer class="mkt-container mkt-footer">
            <p>&copy; {{ date('Y') }} ValveDesk</p>
            <nav class="mkt-footer-links" aria-label="Footer navigation">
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
