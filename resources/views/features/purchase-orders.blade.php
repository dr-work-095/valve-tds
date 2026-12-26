<x-layouts.marketing
    page-title="Purchase Orders · ValveDesk"
    description="Create clear supplier orders, follow expected delivery dates and record goods received in one simple workspace."
>
    <div class="mkt-page mkt-theme-cyan">
        <nav class="mkt-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span class="mkt-breadcrumb-sep">/</span>
            <a href="{{ route('home') }}#features">Features</a>
            <span class="mkt-breadcrumb-sep">/</span>
            <span class="mkt-breadcrumb-current">Purchase Orders</span>
        </nav>

        <section class="mkt-hero" aria-labelledby="feature-title">
            <div>
                <div class="mkt-pill-badge">
                    <span class="mkt-pill-dot"></span>
                    From supplier selection to goods received
                </div>
                <h1 id="feature-title" class="mkt-h1">
                    Every purchase, <span>planned and traceable.</span>
                </h1>
                <p class="mkt-lead">
                    Create supplier orders, check prices and GST, record expected delivery dates and follow every item until goods arrive.
                </p>
                <div class="mkt-hero-actions">
                    <a href="{{ route('login') }}" class="mkt-btn-primary">
                        Open your workspace
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </a>
                    <span class="mkt-hero-note">For Indian purchase teams</span>
                </div>
                <div class="mkt-benefit-pills">
                    <span class="mkt-benefit-pill"><span class="mkt-dot-cyan"></span>Supplier PO</span>
                    <span class="mkt-benefit-pill"><span class="mkt-dot-emerald"></span>GST ready</span>
                    <span class="mkt-benefit-pill"><span class="mkt-dot-orange"></span>Goods receipt</span>
                </div>
            </div>

            <div class="mkt-preview-wrap">
                <div class="mkt-preview-glow"></div>
                <div class="mkt-preview-card">
                    <div class="mkt-preview-head">
                        <div>
                            <p class="mkt-kv-label">Purchase order</p>
                            <p class="mkt-kv-val" style="font-size: 1rem;">PO-2026-0031</p>
                        </div>
                        <span class="mkt-badge-neutral" style="background: #cffafe; color: #155e75;">Approved</span>
                    </div>
                    <div class="mkt-preview-body">
                        <div class="mkt-preview-subcard">
                            <p class="mkt-kv-label">Supplier</p>
                            <p class="mkt-kv-val" style="font-size: 1.125rem;">Precision Castings Ltd.</p>
                            <p class="mkt-kv-label" style="color: #475569; margin-top: 0.25rem;">Expected: 18 Dec 2026</p>
                        </div>
                        <div class="mkt-preview-subcard">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
                                <div>
                                    <p class="mkt-kv-val">Globe valve body castings</p>
                                    <p class="mkt-kv-label" style="color: #475569; margin-top: 0.25rem;">12 nos · 18% GST · 8 received</p>
                                </div>
                                <p class="mkt-kv-val" style="font-size: 1.125rem;">₹5,42,800</p>
                            </div>
                            <div class="mkt-progress-track" style="margin-top: 1rem;">
                                <div class="mkt-progress-fill" style="width: 67%; background: linear-gradient(to right, #0891b2, #34d399);"></div>
                            </div>
                        </div>
                        <div class="mkt-stat-row">
                            <div class="mkt-mini-stat mkt-mini-stat--dark"><p style="margin: 0; font-size: 1.25rem; font-weight: 800;">12</p><p style="margin: 0.25rem 0 0; font-size: 0.75rem; opacity: 0.8;">Ordered</p></div>
                            <div class="mkt-mini-stat mkt-mini-stat--emerald"><p style="margin: 0; font-size: 1.25rem; font-weight: 800;">8</p><p style="margin: 0.25rem 0 0; font-size: 0.75rem; opacity: 0.85;">Received</p></div>
                            <div class="mkt-mini-stat mkt-mini-stat--orange"><p style="margin: 0; font-size: 1.25rem; font-weight: 800;">4</p><p style="margin: 0.25rem 0 0; font-size: 0.75rem; opacity: 0.85;">Pending</p></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mkt-section mkt-section--bordered" aria-labelledby="purchase-benefits-title">
            <div class="mkt-section-center">
                <p class="mkt-eyebrow">One clear buying process</p>
                <h2 id="purchase-benefits-title" class="mkt-h2">Know what to buy, what arrived and what is pending</h2>
                <p class="mkt-p">Keep suppliers, products, prices, due dates and goods receipt records together.</p>
            </div>
            <div class="mkt-grid-3" style="margin-top: 3rem;">
                <article class="mkt-card mkt-card--tinted mkt-theme-cyan">
                    <span class="mkt-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg></span>
                    <h3 class="mkt-card-title">Easy supplier entry</h3>
                    <p class="mkt-card-text">Choose a saved supplier, add products or work, and enter quantity, rate, discount, GST and expected date.</p>
                </article>
                <article class="mkt-card mkt-card--tinted mkt-theme-emerald">
                    <span class="mkt-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg></span>
                    <h3 class="mkt-card-title">Correct totals</h3>
                    <p class="mkt-card-text">ValveDesk calculates the total, discount and GST clearly so purchase decisions stay consistent.</p>
                </article>
                <article class="mkt-card mkt-card--tinted mkt-theme-orange">
                    <span class="mkt-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg></span>
                    <h3 class="mkt-card-title">Goods follow-up</h3>
                    <p class="mkt-card-text">Record received quantity, rejected quantity and supplier challan details for every part delivery.</p>
                </article>
            </div>
        </section>

        <section class="mkt-section" aria-labelledby="purchase-journey-title">
            <div class="mkt-split">
                <div>
                    <p class="mkt-eyebrow mkt-theme-orange">How it works</p>
                    <h2 id="purchase-journey-title" class="mkt-h2">Create and receive a Purchase Order</h2>
                    <p class="mkt-p">Review commercial details before approval. Approved details stay locked while goods continue to arrive.</p>
                </div>
                <ol class="mkt-grid-2 mkt-step-list">
                    @foreach ([
                        ['01', 'Choose supplier', 'Select a saved supplier and enter the order and expected delivery dates.'],
                        ['02', 'Add items', 'Choose valves or materials, or enter a custom purchase, job work or service item.'],
                        ['03', 'Review and approve', 'Check quantity, rate, discount, GST and delivery date before locking the order.'],
                        ['04', 'Record goods arrival', 'Create a goods receipt, enter accepted and rejected quantity and close the line when complete.'],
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

        <section class="mkt-dark-band" aria-labelledby="purchase-daily-title">
            <div class="mkt-split" style="align-items: center;">
                <div>
                    <p class="mkt-eyebrow" style="color: #67e8f9;">Stay prepared</p>
                    <h2 id="purchase-daily-title" class="mkt-h2">Useful for daily purchase work</h2>
                </div>
                <ul class="mkt-grid-2 mkt-step-list">
                    @foreach ([
                        'Professional purchase PDF',
                        'Supplier and item history',
                        'Accepted and rejected quantity',
                        'Late delivery follow-up',
                        'Linked Sales Order work',
                        'Reports for supplier spend',
                    ] as $benefit)
                        <li class="mkt-dark-item">
                            <span class="mkt-dark-check" style="background: #22d3ee; color: #020617;">✓</span>
                            {{ $benefit }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="mkt-section">
            <div class="mkt-cta-band">
                <div class="mkt-cta-inner">
                    <div>
                        <h2>Keep every supplier commitment under control</h2>
                        <p>Sign in to create Purchase Orders and track goods until they arrive.</p>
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
