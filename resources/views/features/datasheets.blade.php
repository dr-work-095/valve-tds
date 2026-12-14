<x-layouts.marketing
    page-title="Datasheets & Revisions · ValveDesk"
    description="Create clear valve datasheets, keep company and engineering details together and manage revisions in one simple workspace."
>
    <div class="py-8 sm:py-12 lg:py-16">
        <nav class="mb-8 text-sm font-semibold text-slate-600" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="transition hover:text-blue-700">Home</a>
            <span class="mx-2 text-slate-300">/</span>
            <a href="{{ route('home') }}#features" class="transition hover:text-blue-700">Features</a>
            <span class="mx-2 text-slate-300">/</span>
            <span class="text-slate-950">Datasheets</span>
        </nav>

        <section class="grid items-center gap-12 pb-16 lg:grid-cols-[1fr_0.9fr] lg:gap-16 lg:pb-24" aria-labelledby="feature-title">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full border border-violet-200 bg-violet-50 px-4 py-2 text-sm font-bold text-violet-800">
                    <span class="h-2 w-2 rounded-full bg-violet-500"></span>
                    Ready for customer approval
                </div>
                <h1 id="feature-title" class="mt-6 max-w-3xl text-balance text-5xl font-extrabold tracking-[-0.045em] text-slate-800 sm:text-6xl lg:text-7xl">
                    Valve datasheets, <span class="text-violet-700">made clear and consistent.</span>
                </h1>
                <p class="mt-6 max-w-2xl text-xl font-medium leading-9 text-slate-700">
                    Choose a valve, complete its project details and generate a professional datasheet PDF without rebuilding the document every time.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('login') }}" class="inline-flex h-14 items-center justify-center gap-3 rounded-2xl bg-violet-700 px-7 text-base font-bold text-white shadow-xl shadow-violet-700/20 transition hover:-translate-y-0.5 hover:bg-violet-800 focus:outline-none focus:ring-4 focus:ring-violet-200">
                        Open your workspace
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                    <span class="px-1 text-sm font-semibold text-slate-600">For Indian engineering and sales teams</span>
                </div>

                <div class="mt-9 flex flex-wrap gap-3">
                    @foreach ([
                        ['label' => 'Saved valve details', 'dot' => 'bg-violet-500'],
                        ['label' => 'A4 PDF', 'dot' => 'bg-blue-500'],
                        ['label' => 'Revision history', 'dot' => 'bg-emerald-500'],
                    ] as $benefit)
                        <span class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm ring-1 ring-slate-200">
                            <span @class(['h-2.5 w-2.5 rounded-full', $benefit['dot']])></span>
                            {{ $benefit['label'] }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="relative">
                <div class="absolute -inset-5 -z-10 rounded-[2.5rem] bg-linear-to-br from-violet-200 via-blue-100 to-cyan-100 blur-2xl"></div>
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/15">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Datasheet</p>
                            <p class="mt-1 font-black text-slate-950">VD-CV-2026-018</p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-bold text-emerald-800">Revision 02</span>
                    </div>
                    <div class="bg-slate-50 p-5 sm:p-7">
                        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200 sm:p-6">
                            <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-5">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-violet-700">Control valve datasheet</p>
                                    <p class="mt-2 text-xl font-black text-slate-950">Globe Control Valve</p>
                                    <p class="mt-1 text-sm font-medium text-slate-600">Apex Process Systems · Project APS-42</p>
                                </div>
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-950 text-white">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M4 7h16M4 12h16M4 17h16"/><circle cx="8" cy="7" r="2" fill="currentColor" stroke="none"/><circle cx="16" cy="12" r="2" fill="currentColor" stroke="none"/>
                                    </svg>
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-4 py-5 text-sm">
                                <div>
                                    <p class="text-xs font-bold text-slate-400">Line size</p>
                                    <p class="mt-1 font-black text-slate-800">2 inch</p>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-400">Pressure class</p>
                                    <p class="mt-1 font-black text-slate-800">ASME 300</p>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-400">End connection</p>
                                    <p class="mt-1 font-black text-slate-800">RF Flanged</p>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-400">Document status</p>
                                    <p class="mt-1 font-black text-emerald-700">Ready to share</p>
                                </div>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full w-full rounded-full bg-linear-to-r from-violet-600 to-cyan-400"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="border-y border-slate-200 py-16 sm:py-20" aria-labelledby="datasheet-benefits-title">
            <div class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-black uppercase tracking-[0.16em] text-violet-700">One dependable format</p>
                <h2 id="datasheet-benefits-title" class="mt-4 text-balance text-3xl font-extrabold tracking-tight text-slate-800 sm:text-5xl">
                    Prepare customer-ready valve documents faster
                </h2>
                <p class="mt-5 text-lg font-medium leading-8 text-slate-700">
                    Repeat approved valve data while keeping project, client and revision information clear.
                </p>
            </div>

            <div class="mt-12 grid gap-4 md:grid-cols-3">
                <article class="rounded-3xl border border-violet-100 bg-violet-50 p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-700 text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 5h16v14H4zM8 9h8M8 13h5"/>
                        </svg>
                    </span>
                    <h3 class="mt-6 text-xl font-bold text-slate-900">Reuse known details</h3>
                    <p class="mt-3 text-base font-medium leading-7 text-slate-700">Start with your valve model, size, construction and parts list instead of typing everything again.</p>
                </article>

                <article class="rounded-3xl border border-blue-100 bg-blue-50 p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-600 text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 4h14v16H5zM8 8h8M8 12h5M8 16h7"/>
                        </svg>
                    </span>
                    <h3 class="mt-6 text-xl font-bold text-slate-900">Complete the project</h3>
                    <p class="mt-3 text-base font-medium leading-7 text-slate-700">Add client, project, operating conditions, actuation, testing, quality and sign-off information.</p>
                </article>

                <article class="rounded-3xl border border-emerald-100 bg-emerald-50 p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-600 text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M7 3h7l4 4v14H7z"/><path d="M14 3v5h5M10 13h5M10 17h5"/>
                        </svg>
                    </span>
                    <h3 class="mt-6 text-xl font-bold text-slate-900">Share a PDF</h3>
                    <p class="mt-3 text-base font-medium leading-7 text-slate-700">Preview and download a polished A4 PDF that keeps the same layout and saved details.</p>
                </article>
            </div>
        </section>

        <section class="py-16 sm:py-20" aria-labelledby="datasheet-sections-title">
            <div class="grid gap-12 lg:grid-cols-[0.7fr_1.3fr] lg:gap-20">
                <div>
                    <p class="text-sm font-black uppercase tracking-[0.16em] text-violet-700">Complete document</p>
                    <h2 id="datasheet-sections-title" class="mt-4 text-3xl font-extrabold tracking-tight text-slate-800 sm:text-4xl">All important details in one datasheet</h2>
                    <p class="mt-5 text-lg font-medium leading-8 text-slate-700">Use the same sections for every project so the engineering and sales team see the same information.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        ['A', 'Valve and document details'],
                        ['B', 'Operating conditions'],
                        ['C', 'Construction and connections'],
                        ['D', 'Parts and materials'],
                        ['E', 'Control performance'],
                        ['F', 'Actuator and accessories'],
                        ['G', 'Testing and certificates'],
                        ['H', 'Quality plan and sign-off'],
                    ] as [$letter, $title])
                        <article class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-sm font-black text-violet-800">{{ $letter }}</span>
                            <h3 class="font-bold text-slate-900">{{ $title }}</h3>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rounded-[2rem] bg-slate-950 px-6 py-9 text-white sm:px-10 sm:py-12" aria-labelledby="datasheet-revision-title">
            <div class="grid gap-9 lg:grid-cols-[0.75fr_1.25fr] lg:items-center">
                <div>
                    <p class="text-sm font-black uppercase tracking-[0.16em] text-cyan-300">Easy revisions</p>
                    <h2 id="datasheet-revision-title" class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">Keep previous versions safe</h2>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        'Create a new revision when requirements change',
                        'Keep client and project details for the new record',
                        'Download earlier approved PDF versions',
                        'Retry generation if a PDF needs to be recreated',
                    ] as $point)
                        <p class="flex items-start gap-3 rounded-2xl border border-white/10 bg-white/5 p-4 text-sm font-bold leading-6 text-slate-200">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-cyan-400 text-xs text-slate-950">✓</span>
                            {{ $point }}
                        </p>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div class="relative overflow-hidden rounded-[2rem] bg-violet-700 px-6 py-10 text-white sm:px-10 sm:py-12">
                <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-cyan-300/20 blur-2xl"></div>
                <div class="relative flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
                    <div class="max-w-3xl">
                        <h2 class="text-balance text-3xl font-extrabold tracking-tight sm:text-4xl">Create consistent datasheets for every valve project</h2>
                        <p class="mt-4 text-lg font-medium leading-8 text-violet-100">Sign in to prepare, preview and share a professional datasheet PDF.</p>
                    </div>
                    <a href="{{ route('login') }}" class="inline-flex h-14 w-fit shrink-0 items-center justify-center gap-3 rounded-2xl bg-white px-7 text-base font-black text-violet-800 shadow-xl transition hover:-translate-y-0.5 hover:bg-violet-50 focus:outline-none focus:ring-4 focus:ring-white/30">
                        Sign in to ValveDesk
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                </div>
            </div>
        </section>
    </div>
</x-layouts.marketing>
