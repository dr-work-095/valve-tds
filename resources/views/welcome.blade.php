<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="mkt-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ValveDesk makes industrial valve technical datasheets simple, consistent, and easy to manage.">
    <link rel="canonical" href="https://valvedesk.in">
    <title>ValveDesk · Valve technical datasheets, made simple</title>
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
                        Valve technical datasheets
                    </div>
                    <h1 class="mkt-h1">
                        Technical datasheets, <span>made simple.</span>
                    </h1>
                    <p class="mkt-lead">
                        Create accurate, consistent valve datasheets in one focused workspace.
                    </p>
                    <div class="mkt-hero-actions">
                        <a href="{{ route('login') }}" class="mkt-btn-primary">
                            Open your workspace
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M5 12h14m-5-5 5 5-5 5"/>
                            </svg>
                        </a>
                        <span class="mkt-hero-note">Secure access for ValveDesk customers</span>
                    </div>
                    <div class="mkt-benefit-pills">
                        <span class="mkt-benefit-pill"><span class="mkt-dot-blue"></span>Consistent</span>
                        <span class="mkt-benefit-pill"><span class="mkt-dot-emerald"></span>Traceable</span>
                        <span class="mkt-benefit-pill"><span class="mkt-dot-cyan"></span>Ready to share</span>
                    </div>
                </section>

                <section class="mkt-preview-wrap" aria-label="ValveDesk datasheet preview">
                    <div class="mkt-preview-glow"></div>
                    <div class="mkt-preview-card">
                        <div class="mkt-preview-head">
                            <div>
                                <p class="mkt-kv-label" style="color: #0f172a; font-size: 0.875rem;">Datasheet workspace</p>
                                <p class="mkt-kv-label">Document overview</p>
                            </div>
                            <span class="mkt-badge-ready">Ready</span>
                        </div>
                        <div class="mkt-preview-body">
                            <div class="mkt-preview-subcard">
                                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 1.25rem;">
                                    <div>
                                        <p class="mkt-eyebrow" style="font-size: 0.65rem;">Technical datasheet</p>
                                        <h2 style="margin: 0.375rem 0 0; font-size: 1.25rem; font-weight: 600;">Control Valve</h2>
                                        <p class="mkt-kv-label" style="margin-top: 0.25rem;">VD-CS-001 · Revision 02</p>
                                    </div>
                                    <span class="mkt-brand-icon" style="background: #020617; box-shadow: none;">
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
                                    <div><p class="mkt-kv-label">Document status</p><p class="mkt-kv-val">For approval</p></div>
                                </div>
                                <div class="mkt-progress-track">
                                    <div class="mkt-progress-fill" style="width: 100%;"></div>
                                </div>
                                <div style="display: flex; justify-content: space-between; margin-top: 0.75rem; font-size: 0.75rem;">
                                    <span class="mkt-kv-label" style="color: #64748b;">Datasheet complete</span>
                                    <strong style="color: #2563eb;">100%</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <section id="features" class="mkt-section mkt-section--top-border" aria-labelledby="features-heading">
                <div class="mkt-split">
                    <div>
                        <p class="mkt-eyebrow">One connected workspace</p>
                        <h2 id="features-heading" class="mkt-h2">Everything needed to prepare reliable valve documentation</h2>
                        <p class="mkt-p">Keep engineering data organized, reuse approved details, and move from model selection to a finished datasheet without rebuilding the document each time.</p>
                    </div>
                    <div style="border-top: 1px solid #e2e8f0;">
                        <article class="mkt-feature-row">
                            <div class="mkt-card-icon mkt-theme-blue">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5.5h16v13H4zM4 10h16M9 10v8.5"/></svg>
                            </div>
                            <div>
                                <h3 class="mkt-card-title" style="margin: 0;">Reusable valve catalog</h3>
                                <p class="mkt-card-text">Maintain valve models, categories, design standards, pressure ratings, dimensions, materials, and component BOM templates in one searchable catalog.</p>
                            </div>
                        </article>
                        <article class="mkt-feature-row">
                            <div class="mkt-card-icon mkt-theme-cyan">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h5M8 16h7"/><path d="m14.5 10 4-4 2 2-4 4"/></svg>
                            </div>
                            <div>
                                <h3 class="mkt-card-title" style="margin: 0;">Guided datasheet editor</h3>
                                <p class="mkt-card-text">Start from an existing valve model, then complete process conditions, mechanical details, performance data, actuation, testing, compliance, and revision information.</p>
                            </div>
                        </article>
                        <article class="mkt-feature-row">
                            <div class="mkt-card-icon mkt-theme-violet">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h11M4 12h16M4 17h11"/><path d="m17 5 3 2-3 2"/></svg>
                            </div>
                            <div>
                                <h3 class="mkt-card-title" style="margin: 0;">Controlled revisions</h3>
                                <p class="mkt-card-text">Create a revision from an existing datasheet, update the required details, and keep the latest document alongside its revision history and status.</p>
                            </div>
                        </article>
                        <article class="mkt-feature-row">
                            <div class="mkt-card-icon mkt-theme-emerald">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v5h5M10 13h5M10 17h5"/></svg>
                            </div>
                            <div>
                                <h3 class="mkt-card-title" style="margin: 0;">Shareable PDF output</h3>
                                <p class="mkt-card-text">Preview the completed technical sheet, generate a consistent PDF, and download or regenerate it from a centralized document list.</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="how-it-works" class="mkt-section" aria-labelledby="how-it-works-heading">
                <div class="mkt-dark-band mkt-split">
                    <div>
                        <p class="mkt-eyebrow" style="color: #60a5fa;">How ValveDesk works</p>
                        <h2 id="how-it-works-heading" class="mkt-h2">From approved data to a customer-ready datasheet</h2>
                        <p class="mkt-p">A structured workflow turns your reusable engineering catalog into project-specific documentation.</p>
                    </div>
                    <ol class="mkt-step-list" style="border-top: 1px solid rgb(255 255 255 / 15%);">
                        <li class="mkt-feature-row" style="border-color: rgb(255 255 255 / 15%);">
                            <span class="mkt-step-num" style="color: #60a5fa;">01</span>
                            <div>
                                <h3 style="margin: 0; font-size: 1.125rem; font-weight: 600;">Set up your technical catalog</h3>
                                <p style="margin: 0.5rem 0 0; line-height: 1.7;">Add your valve models, dimensional data, materials, and BOM defaults once so engineering information stays consistent.</p>
                            </div>
                        </li>
                        <li class="mkt-feature-row" style="border-color: rgb(255 255 255 / 15%);">
                            <span class="mkt-step-num" style="color: #60a5fa;">02</span>
                            <div>
                                <h3 style="margin: 0; font-size: 1.125rem; font-weight: 600;">Configure the datasheet</h3>
                                <p style="margin: 0.5rem 0 0; line-height: 1.7;">Choose a model, enter project-specific operating details, and complete the structured technical sections.</p>
                            </div>
                        </li>
                        <li class="mkt-feature-row" style="border-color: rgb(255 255 255 / 15%);">
                            <span class="mkt-step-num" style="color: #60a5fa;">03</span>
                            <div>
                                <h3 style="margin: 0; font-size: 1.125rem; font-weight: 600;">Review, generate, and revise</h3>
                                <p style="margin: 0.5rem 0 0; line-height: 1.7;">Generate the PDF, track each document, and create a new revision whenever the engineering requirements change.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </section>

            <section class="mkt-section" style="padding-top: 0;" aria-labelledby="workspace-heading">
                <div class="mkt-cta-soft">
                    <div>
                        <p class="mkt-eyebrow">Your company workspace</p>
                        <h2 id="workspace-heading" class="mkt-h2" style="font-size: 1.5rem;">A focused place for your technical documentation</h2>
                        <p class="mkt-p" style="margin-top: 0.5rem;">Sign in to manage your isolated catalog, generate datasheets, and access the documents available to your team.</p>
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
            <a href="https://valvedesk.in">valvedesk.in</a>
        </footer>
    </div>
</body>
</html>
