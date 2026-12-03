<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ValveDesk makes industrial valve technical datasheets simple, consistent, and easy to manage.">
    <link rel="canonical" href="https://valvedesk.in">

    <title>ValveDesk · Valve technical datasheets, made simple</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-50 text-slate-950 antialiased selection:bg-blue-200">
    <div class="relative isolate min-h-screen overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[34rem] bg-linear-to-b from-blue-50 via-white to-transparent"></div>
        <div class="pointer-events-none absolute -left-28 top-40 -z-10 h-72 w-72 rounded-full bg-cyan-100/70 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-28 top-12 -z-10 h-80 w-80 rounded-full bg-blue-100/80 blur-3xl"></div>

        <header class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-5 py-6 sm:px-8 lg:px-10">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="ValveDesk home">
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

            <div class="flex items-center gap-5">
                <nav class="hidden items-center gap-5 text-sm font-medium text-slate-500 sm:flex" aria-label="Main navigation">
                    <a href="#features" class="transition hover:text-slate-950">Features</a>
                    <a href="#how-it-works" class="transition hover:text-slate-950">How it works</a>
                </nav>
                <a href="{{ route('login') }}" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus:ring-3 focus:ring-blue-100">
                    Sign in
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </a>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-5 sm:px-8 lg:px-10">
            <div class="grid items-center gap-14 pb-16 pt-10 sm:pb-20 sm:pt-16 lg:grid-cols-[1.02fr_0.98fr] lg:gap-20 lg:pb-24 lg:pt-20">
            <section class="flex max-w-2xl flex-col gap-7">
                <div class="inline-flex w-fit items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                    Valve technical datasheets
                </div>

                <div class="space-y-5">
                    <h1 class="text-balance text-5xl font-semibold tracking-[-0.04em] text-slate-950 sm:text-6xl lg:text-7xl">
                        Technical datasheets, <span class="text-blue-600">made simple.</span>
                    </h1>
                    <p class="max-w-xl text-pretty text-lg leading-8 text-slate-600 sm:text-xl">
                        Create accurate, consistent valve datasheets in one focused workspace.
                    </p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('login') }}" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 text-sm font-semibold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700 focus:outline-none focus:ring-3 focus:ring-blue-200">
                        Open your workspace
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                    <span class="px-1 text-sm text-slate-500">Secure access for ValveDesk customers</span>
                </div>

                <div class="flex flex-wrap gap-x-6 gap-y-3 border-t border-slate-200 pt-6 text-sm font-medium text-slate-600">
                    <span class="inline-flex items-center gap-2">
                        <svg class="h-4 w-4 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                        Consistent
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <svg class="h-4 w-4 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                        Traceable
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <svg class="h-4 w-4 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                        Ready to share
                    </span>
                </div>
            </section>

            <section class="relative mx-auto w-full max-w-xl" aria-label="ValveDesk datasheet preview">
                <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-linear-to-br from-blue-100 via-cyan-50 to-white blur-xl"></div>
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/10">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div class="flex items-center gap-3">
                            <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>
                            <div>
                                <p class="text-sm font-semibold text-slate-900">Datasheet workspace</p>
                                <p class="text-xs text-slate-400">Document overview</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Ready</span>
                    </div>

                    <div class="bg-slate-50 p-5 sm:p-7">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                            <div class="flex items-start justify-between gap-5 border-b border-slate-200 pb-5">
                                <div class="space-y-2">
                                    <p class="text-[0.65rem] font-bold uppercase tracking-[0.18em] text-blue-600">Technical datasheet</p>
                                    <h2 class="text-xl font-semibold tracking-tight text-slate-950">Control Valve</h2>
                                    <p class="text-xs text-slate-400">VD-CS-001 · Revision 02</p>
                                </div>
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-slate-950 text-white">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <path d="M3 8h5l3-3h2l3 3h5v8h-5l-3 3h-2l-3-3H3z"/>
                                        <path d="M8 8v8m8-8v8"/>
                                    </svg>
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-x-4 gap-y-5 py-6 text-sm">
                                <div>
                                    <p class="text-xs text-slate-400">Valve type</p>
                                    <p class="mt-1 font-semibold text-slate-800">Globe control</p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-400">Line size</p>
                                    <p class="mt-1 font-semibold text-slate-800">2 inch</p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-400">Pressure class</p>
                                    <p class="mt-1 font-semibold text-slate-800">ASME 300</p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-400">Document status</p>
                                    <p class="mt-1 font-semibold text-slate-800">For approval</p>
                                </div>
                            </div>

                            <div class="space-y-3">
                                <div class="h-2.5 w-full rounded-full bg-slate-100">
                                    <div class="h-full w-full rounded-full bg-linear-to-r from-blue-600 to-cyan-400"></div>
                                </div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-medium text-slate-500">Datasheet complete</span>
                                    <span class="font-bold text-blue-600">100%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            </div>

            <section id="features" class="scroll-mt-8 border-t border-slate-200 py-20 sm:py-24" aria-labelledby="features-heading">
                <div class="grid gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
                    <div class="max-w-xl">
                        <p class="text-sm font-bold uppercase tracking-[0.16em] text-blue-600">One connected workspace</p>
                        <h2 id="features-heading" class="mt-4 text-balance text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">
                            Everything needed to prepare reliable valve documentation
                        </h2>
                        <p class="mt-5 text-lg leading-8 text-slate-600">
                            Keep engineering data organized, reuse approved details, and move from model selection to a finished datasheet without rebuilding the document each time.
                        </p>
                    </div>

                    <div class="divide-y divide-slate-200 border-y border-slate-200">
                        <article class="grid gap-4 py-7 sm:grid-cols-[3rem_1fr]">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M4 5.5h16v13H4zM4 10h16M9 10v8.5"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-slate-950">Reusable valve catalog</h3>
                                <p class="mt-2 leading-7 text-slate-600">Maintain valve models, categories, design standards, pressure ratings, dimensions, materials, and component BOM templates in one searchable catalog.</p>
                            </div>
                        </article>

                        <article class="grid gap-4 py-7 sm:grid-cols-[3rem_1fr]">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M5 4h14v16H5zM8 8h8M8 12h5M8 16h7"/>
                                    <path d="m14.5 10 4-4 2 2-4 4"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-slate-950">Guided datasheet editor</h3>
                                <p class="mt-2 leading-7 text-slate-600">Start from an existing valve model, then complete process conditions, mechanical details, performance data, actuation, testing, compliance, and revision information.</p>
                            </div>
                        </article>

                        <article class="grid gap-4 py-7 sm:grid-cols-[3rem_1fr]">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M4 7h11M4 12h16M4 17h11"/>
                                    <path d="m17 5 3 2-3 2"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-slate-950">Controlled revisions</h3>
                                <p class="mt-2 leading-7 text-slate-600">Create a revision from an existing datasheet, update the required details, and keep the latest document alongside its revision history and status.</p>
                            </div>
                        </article>

                        <article class="grid gap-4 py-7 sm:grid-cols-[3rem_1fr]">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M7 3h7l4 4v14H7z"/>
                                    <path d="M14 3v5h5M10 13h5M10 17h5"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-slate-950">Shareable PDF output</h3>
                                <p class="mt-2 leading-7 text-slate-600">Preview the completed technical sheet, generate a consistent PDF, and download or regenerate it from a centralized document list.</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="how-it-works" class="scroll-mt-8 py-20 sm:py-24" aria-labelledby="how-it-works-heading">
                <div class="grid gap-12 rounded-3xl bg-slate-950 px-6 py-10 text-white sm:px-10 sm:py-14 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20 lg:px-14">
                    <div class="max-w-xl">
                        <p class="text-sm font-bold uppercase tracking-[0.16em] text-blue-400">How ValveDesk works</p>
                        <h2 id="how-it-works-heading" class="mt-4 text-balance text-3xl font-semibold tracking-tight sm:text-4xl">From approved data to a customer-ready datasheet</h2>
                        <p class="mt-5 text-lg leading-8 text-slate-300">A structured workflow turns your reusable engineering catalog into project-specific documentation.</p>
                    </div>

                    <ol class="divide-y divide-white/15 border-y border-white/15">
                        <li class="grid gap-4 py-7 sm:grid-cols-[2.5rem_1fr]">
                            <span class="text-sm font-bold text-blue-400">01</span>
                            <div>
                                <h3 class="text-lg font-semibold">Set up your technical catalog</h3>
                                <p class="mt-2 leading-7 text-slate-300">Add your valve models, dimensional data, materials, and BOM defaults once so engineering information stays consistent.</p>
                            </div>
                        </li>
                        <li class="grid gap-4 py-7 sm:grid-cols-[2.5rem_1fr]">
                            <span class="text-sm font-bold text-blue-400">02</span>
                            <div>
                                <h3 class="text-lg font-semibold">Configure the datasheet</h3>
                                <p class="mt-2 leading-7 text-slate-300">Choose a model, enter project-specific operating details, and complete the structured technical sections.</p>
                            </div>
                        </li>
                        <li class="grid gap-4 py-7 sm:grid-cols-[2.5rem_1fr]">
                            <span class="text-sm font-bold text-blue-400">03</span>
                            <div>
                                <h3 class="text-lg font-semibold">Review, generate, and revise</h3>
                                <p class="mt-2 leading-7 text-slate-300">Generate the PDF, track each document, and create a new revision whenever the engineering requirements change.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </section>

            <section class="pb-20 sm:pb-24" aria-labelledby="workspace-heading">
                <div class="grid items-center gap-8 rounded-3xl border border-blue-100 bg-blue-50 px-6 py-10 sm:px-10 lg:grid-cols-[1fr_auto] lg:px-14">
                    <div class="max-w-2xl">
                        <p class="text-sm font-bold uppercase tracking-[0.16em] text-blue-600">Your company workspace</p>
                        <h2 id="workspace-heading" class="mt-3 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">A focused place for your technical documentation</h2>
                        <p class="mt-3 leading-7 text-slate-600">Sign in to manage your isolated catalog, generate datasheets, and access the documents available to your team.</p>
                    </div>
                    <a href="{{ route('login') }}" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 text-sm font-semibold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700 focus:outline-none focus:ring-3 focus:ring-blue-200">
                        Sign in to ValveDesk
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                </div>
            </section>
        </main>

        <footer class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 border-t border-slate-200 px-5 py-6 text-xs text-slate-400 sm:px-8 lg:px-10">
            <p>&copy; {{ date('Y') }} ValveDesk</p>
            <a href="https://valvedesk.in" class="transition hover:text-slate-600">valvedesk.in</a>
        </footer>
    </div>
</body>
</html>
