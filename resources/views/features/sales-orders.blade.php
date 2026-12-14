<x-layouts.marketing
    page-title="Sales Orders · ValveDesk"
    description="Create sales orders, calculate GST and totals, follow production, and record deliveries in one simple workspace."
>
    <div class="py-8 sm:py-12 lg:py-16">
        <nav class="mb-8 text-sm font-semibold text-slate-600" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="transition hover:text-blue-700">Home</a>
            <span class="mx-2 text-slate-300">/</span>
            <a href="{{ route('home') }}#features" class="transition hover:text-blue-700">Features</a>
            <span class="mx-2 text-slate-300">/</span>
            <span class="text-slate-950">Sales Orders</span>
        </nav>

        <section class="grid items-center gap-12 pb-16 lg:grid-cols-[1fr_0.9fr] lg:gap-16 lg:pb-24" aria-labelledby="feature-title">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-orange-50 px-4 py-2 text-sm font-bold text-orange-800">
                    <span class="h-2 w-2 rounded-full bg-orange-500"></span>
                    From customer enquiry to delivery
                </div>
                <h1 id="feature-title" class="mt-6 max-w-3xl text-balance text-5xl font-extrabold tracking-[-0.045em] text-slate-800 sm:text-6xl lg:text-7xl">
                    Every sales order, <span class="text-blue-600">clear and under control.</span>
                </h1>
                <p class="mt-6 max-w-2xl text-xl font-medium leading-9 text-slate-700">
                    Add customer details, products, prices, GST and delivery dates. Then follow the order from approval to final delivery — all in one place.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('login') }}" class="inline-flex h-14 items-center justify-center gap-3 rounded-2xl bg-blue-600 px-7 text-base font-bold text-white shadow-xl shadow-blue-600/20 transition hover:-translate-y-0.5 hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                        Open your workspace
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                    <span class="px-1 text-sm font-semibold text-slate-600">For Indian valve businesses</span>
                </div>

                <div class="mt-9 flex flex-wrap gap-3">
                    @foreach ([
                        ['label' => 'Customer PO', 'dot' => 'bg-blue-500'],
                        ['label' => 'GST ready', 'dot' => 'bg-emerald-500'],
                        ['label' => 'Delivery tracking', 'dot' => 'bg-orange-500'],
                    ] as $benefit)
                        <span class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm ring-1 ring-slate-200">
                            <span @class(['h-2.5 w-2.5 rounded-full', $benefit['dot']])></span>
                            {{ $benefit['label'] }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="relative">
                <div class="absolute -inset-5 -z-10 rounded-[2.5rem] bg-linear-to-br from-blue-200 via-cyan-100 to-orange-100 blur-2xl"></div>
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/15">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Sales order</p>
                            <p class="mt-1 font-black text-slate-950">SO-2026-0048</p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-bold text-emerald-800">Approved</span>
                    </div>
                    <div class="space-y-5 bg-slate-50 p-5 sm:p-7">
                        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Customer</p>
                                    <p class="mt-1.5 text-lg font-black text-slate-950">Apex Process Systems</p>
                                    <p class="mt-1 text-sm font-medium text-slate-600">Customer PO: APS-PO-1182</p>
                                </div>
                                <span class="rounded-xl bg-blue-50 p-2.5 text-blue-700">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M9 18h6"/>
                                    </svg>
                                </span>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <p class="font-black text-slate-950">Globe control valve</p>
                                    <p class="mt-1 text-sm font-medium text-slate-600">2 inch · 300 class · 12 nos</p>
                                </div>
                                <p class="text-lg font-black text-slate-950">₹8,85,000</p>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-slate-950 p-5 text-white">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold text-slate-300">Order total with GST</span>
                                <span class="text-2xl font-black">₹10,44,300</span>
                            </div>
                            <div class="mt-5 h-2 overflow-hidden rounded-full bg-white/15">
                                <div class="h-full w-3/4 rounded-full bg-linear-to-r from-blue-400 to-cyan-300"></div>
                            </div>
                            <div class="mt-3 flex items-center justify-between text-xs font-bold text-slate-300">
                                <span>Production</span>
                                <span>Expected: 24 Dec</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="border-y border-slate-200 py-16 sm:py-20" aria-labelledby="sales-problems-title">
            <div class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-black uppercase tracking-[0.16em] text-blue-700">One simple workflow</p>
                <h2 id="sales-problems-title" class="mt-4 text-balance text-3xl font-extrabold tracking-tight text-slate-800 sm:text-5xl">
                    No more chasing files, sheets and follow-ups
                </h2>
                <p class="mt-5 text-lg font-medium leading-8 text-slate-700">
                    Your team sees the same customer order, price, delivery date and latest progress.
                </p>
            </div>

            <div class="mt-12 grid gap-4 md:grid-cols-3">
                <article class="rounded-3xl border border-blue-100 bg-blue-50 p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-600 text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 4h16v16H4zM8 9h8M8 13h5"/>
                        </svg>
                    </span>
                    <h3 class="mt-6 text-xl font-bold text-slate-900">Easy order entry</h3>
                    <p class="mt-3 text-base font-medium leading-7 text-slate-700">Choose a saved customer and product, or add a custom item. Enter quantity, rate, discount, GST and delivery date.</p>
                </article>

                <article class="rounded-3xl border border-emerald-100 bg-emerald-50 p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-600 text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="m5 12 4 4L19 6"/>
                        </svg>
                    </span>
                    <h3 class="mt-6 text-xl font-bold text-slate-900">Correct totals</h3>
                    <p class="mt-3 text-base font-medium leading-7 text-slate-700">ValveDesk calculates the subtotal, discount, GST and final amount. No manual Excel formula work.</p>
                </article>

                <article class="rounded-3xl border border-orange-100 bg-orange-50 p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-orange-500 text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2"/>
                        </svg>
                    </span>
                    <h3 class="mt-6 text-xl font-bold text-slate-900">Clear follow-up</h3>
                    <p class="mt-3 text-base font-medium leading-7 text-slate-700">See what is approved, in production, on hold, ready to dispatch, partly delivered or completed.</p>
                </article>
            </div>
        </section>

        <section class="py-16 sm:py-20" aria-labelledby="sales-journey-title">
            <div class="grid gap-12 lg:grid-cols-[0.7fr_1.3fr] lg:gap-20">
                <div>
                    <p class="text-sm font-black uppercase tracking-[0.16em] text-orange-600">How it works</p>
                    <h2 id="sales-journey-title" class="mt-4 text-3xl font-extrabold tracking-tight text-slate-800 sm:text-4xl">A sales order is ready in a few simple steps</h2>
                    <p class="mt-5 text-lg font-medium leading-8 text-slate-700">Review everything before approval. Once approved, price and quantity details stay safely locked.</p>
                </div>

                <ol class="grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['01', 'Choose customer', 'Select an existing customer or use a saved business contact. Add the customer PO and project name.'],
                        ['02', 'Add items', 'Choose valves from your product list or add manufacturing, trading, outsourcing and service work.'],
                        ['03', 'Check price and GST', 'Review quantity, rate, discount, GST, amount and delivery date for every item.'],
                        ['04', 'Approve and follow', 'Approve the order, update progress, create a Purchase Order when needed, and record deliveries.'],
                    ] as [$number, $title, $description])
                        <li class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-950/5">
                            <span class="text-sm font-black text-blue-700">{{ $number }}</span>
                            <h3 class="mt-3 text-lg font-bold text-slate-900">{{ $title }}</h3>
                            <p class="mt-2 text-sm font-medium leading-6 text-slate-700">{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="rounded-[2rem] bg-slate-950 px-6 py-9 text-white sm:px-10 sm:py-12" aria-labelledby="delivery-status-title">
            <div class="grid gap-9 lg:grid-cols-[0.75fr_1.25fr] lg:items-center">
                <div>
                    <p class="text-sm font-black uppercase tracking-[0.16em] text-cyan-300">Stay on time</p>
                    <h2 id="delivery-status-title" class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">Everyone knows the next step</h2>
                    <p class="mt-4 max-w-xl text-base font-medium leading-7 text-slate-300">Sales, production and dispatch teams can quickly see where each order stands.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    @foreach ([
                        ['label' => 'Draft', 'classes' => 'bg-slate-500/15 text-slate-200'],
                        ['label' => 'Approved', 'classes' => 'bg-blue-500/15 text-blue-200'],
                        ['label' => 'In Production', 'classes' => 'bg-indigo-500/15 text-indigo-200'],
                        ['label' => 'On Hold', 'classes' => 'bg-amber-500/15 text-amber-200'],
                        ['label' => 'Ready to Dispatch', 'classes' => 'bg-cyan-500/15 text-cyan-200'],
                        ['label' => 'Partly Delivered', 'classes' => 'bg-sky-500/15 text-sky-200'],
                        ['label' => 'Completed', 'classes' => 'bg-emerald-500/15 text-emerald-200'],
                    ] as $status)
                        <span @class(['rounded-full border border-white/15 px-4 py-2.5 text-sm font-bold', $status['classes']])>
                            {{ $status['label'] }}
                        </span>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="py-16 sm:py-20" aria-labelledby="sales-benefits-title">
            <div class="grid gap-10 lg:grid-cols-2 lg:gap-20">
                <div>
                    <p class="text-sm font-black uppercase tracking-[0.16em] text-blue-700">Built for daily work</p>
                    <h2 id="sales-benefits-title" class="mt-3 text-3xl font-extrabold tracking-tight text-slate-800">Everything your team needs after an order is booked</h2>
                </div>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        'Professional PDF for customers',
                        'Delivery challan entry',
                        'Pending quantity tracking',
                        'Linked Purchase Orders',
                        'Customer and product history saved',
                        'Reports for late and due orders',
                    ] as $benefit)
                        <li class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm font-bold text-slate-800 shadow-sm">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path d="m5 12 4 4L19 6"/>
                                </svg>
                            </span>
                            {{ $benefit }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="relative overflow-hidden rounded-[2rem] bg-blue-600 px-6 py-10 text-white sm:px-10 sm:py-12" aria-labelledby="sales-cta-title">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-cyan-300/25 blur-2xl"></div>
            <div class="relative flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-3xl">
                    <h2 id="sales-cta-title" class="text-balance text-3xl font-extrabold tracking-tight sm:text-4xl">Make every customer commitment easy to follow</h2>
                    <p class="mt-4 text-lg font-medium leading-8 text-blue-100">Sign in to create Sales Orders, manage deliveries and keep your team updated.</p>
                </div>
                <a href="{{ route('login') }}" class="inline-flex h-14 w-fit shrink-0 items-center justify-center gap-3 rounded-2xl bg-white px-7 text-base font-black text-blue-700 shadow-xl transition hover:-translate-y-0.5 hover:bg-blue-50 focus:outline-none focus:ring-4 focus:ring-white/30">
                    Sign in to ValveDesk
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="M5 12h14m-5-5 5 5-5 5"/>
                    </svg>
                </a>
            </div>
        </section>
    </div>
</x-layouts.marketing>
