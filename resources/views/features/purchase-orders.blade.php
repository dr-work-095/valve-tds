<x-layouts.marketing
    page-title="Purchase Orders · ValveDesk"
    description="Create clear supplier orders, follow expected delivery dates and record goods received in one simple workspace."
>
    <div class="py-8 sm:py-12 lg:py-16">
        <nav class="mb-8 text-sm font-semibold text-slate-600" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="transition hover:text-blue-700">Home</a>
            <span class="mx-2 text-slate-300">/</span>
            <a href="{{ route('home') }}#features" class="transition hover:text-blue-700">Features</a>
            <span class="mx-2 text-slate-300">/</span>
            <span class="text-slate-950">Purchase Orders</span>
        </nav>

        <section class="grid items-center gap-12 pb-16 lg:grid-cols-[1fr_0.9fr] lg:gap-16 lg:pb-24" aria-labelledby="feature-title">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full border border-cyan-200 bg-cyan-50 px-4 py-2 text-sm font-bold text-cyan-800">
                    <span class="h-2 w-2 rounded-full bg-cyan-500"></span>
                    From supplier selection to goods received
                </div>
                <h1 id="feature-title" class="mt-6 max-w-3xl text-balance text-5xl font-extrabold tracking-[-0.045em] text-slate-800 sm:text-6xl lg:text-7xl">
                    Every purchase, <span class="text-cyan-700">planned and traceable.</span>
                </h1>
                <p class="mt-6 max-w-2xl text-xl font-medium leading-9 text-slate-700">
                    Create supplier orders, check prices and GST, record expected delivery dates and follow every item until goods arrive.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('login') }}" class="inline-flex h-14 items-center justify-center gap-3 rounded-2xl bg-cyan-700 px-7 text-base font-bold text-white shadow-xl shadow-cyan-700/20 transition hover:-translate-y-0.5 hover:bg-cyan-800 focus:outline-none focus:ring-4 focus:ring-cyan-200">
                        Open your workspace
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                    <span class="px-1 text-sm font-semibold text-slate-600">For Indian purchase teams</span>
                </div>

                <div class="mt-9 flex flex-wrap gap-3">
                    @foreach ([
                        ['label' => 'Supplier PO', 'dot' => 'bg-cyan-500'],
                        ['label' => 'GST ready', 'dot' => 'bg-emerald-500'],
                        ['label' => 'Goods receipt', 'dot' => 'bg-orange-500'],
                    ] as $benefit)
                        <span class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm ring-1 ring-slate-200">
                            <span @class(['h-2.5 w-2.5 rounded-full', $benefit['dot']])></span>
                            {{ $benefit['label'] }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="relative">
                <div class="absolute -inset-5 -z-10 rounded-[2.5rem] bg-linear-to-br from-cyan-200 via-blue-100 to-emerald-100 blur-2xl"></div>
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/15">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Purchase order</p>
                            <p class="mt-1 font-black text-slate-950">PO-2026-0031</p>
                        </div>
                        <span class="rounded-full bg-cyan-100 px-3 py-1.5 text-xs font-bold text-cyan-800">Approved</span>
                    </div>
                    <div class="space-y-5 bg-slate-50 p-5 sm:p-7">
                        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Supplier</p>
                                    <p class="mt-1.5 text-lg font-black text-slate-950">Precision Castings Ltd.</p>
                                    <p class="mt-1 text-sm font-medium text-slate-600">Expected: 18 Dec 2026</p>
                                </div>
                                <span class="rounded-xl bg-cyan-50 p-2.5 text-cyan-700">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="M3 21V8l9-5 9 5v13M7 21v-8h10v8M7 17h10"/>
                                    </svg>
                                </span>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <p class="font-black text-slate-950">Globe valve body castings</p>
                                    <p class="mt-1 text-sm font-medium text-slate-600">12 nos · 18% GST · 8 received</p>
                                </div>
                                <p class="text-lg font-black text-slate-950">₹5,42,800</p>
                            </div>
                            <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full w-2/3 rounded-full bg-linear-to-r from-cyan-600 to-emerald-400"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div class="rounded-2xl bg-slate-950 p-4 text-center text-white">
                                <p class="text-xl font-black">12</p>
                                <p class="mt-1 text-xs font-bold text-slate-300">Ordered</p>
                            </div>
                            <div class="rounded-2xl bg-emerald-600 p-4 text-center text-white">
                                <p class="text-xl font-black">8</p>
                                <p class="mt-1 text-xs font-bold text-emerald-100">Received</p>
                            </div>
                            <div class="rounded-2xl bg-orange-500 p-4 text-center text-white">
                                <p class="text-xl font-black">4</p>
                                <p class="mt-1 text-xs font-bold text-orange-100">Pending</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="border-y border-slate-200 py-16 sm:py-20" aria-labelledby="purchase-benefits-title">
            <div class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-black uppercase tracking-[0.16em] text-cyan-700">One clear buying process</p>
                <h2 id="purchase-benefits-title" class="mt-4 text-balance text-3xl font-extrabold tracking-tight text-slate-800 sm:text-5xl">
                    Know what to buy, what arrived and what is pending
                </h2>
                <p class="mt-5 text-lg font-medium leading-8 text-slate-700">
                    Keep suppliers, products, prices, due dates and goods receipt records together.
                </p>
            </div>

            <div class="mt-12 grid gap-4 md:grid-cols-3">
                <article class="rounded-3xl border border-cyan-100 bg-cyan-50 p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-cyan-700 text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 5h16v14H4zM8 9h8M8 13h5"/>
                        </svg>
                    </span>
                    <h3 class="mt-6 text-xl font-bold text-slate-900">Easy supplier entry</h3>
                    <p class="mt-3 text-base font-medium leading-7 text-slate-700">Choose a saved supplier, add products or work, and enter quantity, rate, discount, GST and expected date.</p>
                </article>

                <article class="rounded-3xl border border-emerald-100 bg-emerald-50 p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-600 text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="m5 12 4 4L19 6"/>
                        </svg>
                    </span>
                    <h3 class="mt-6 text-xl font-bold text-slate-900">Correct totals</h3>
                    <p class="mt-3 text-base font-medium leading-7 text-slate-700">ValveDesk calculates the total, discount and GST clearly so purchase decisions stay consistent.</p>
                </article>

                <article class="rounded-3xl border border-orange-100 bg-orange-50 p-7">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-orange-500 text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>
                        </svg>
                    </span>
                    <h3 class="mt-6 text-xl font-bold text-slate-900">Goods follow-up</h3>
                    <p class="mt-3 text-base font-medium leading-7 text-slate-700">Record received quantity, rejected quantity and supplier challan details for every part delivery.</p>
                </article>
            </div>
        </section>

        <section class="py-16 sm:py-20" aria-labelledby="purchase-journey-title">
            <div class="grid gap-12 lg:grid-cols-[0.7fr_1.3fr] lg:gap-20">
                <div>
                    <p class="text-sm font-black uppercase tracking-[0.16em] text-orange-600">How it works</p>
                    <h2 id="purchase-journey-title" class="mt-4 text-3xl font-extrabold tracking-tight text-slate-800 sm:text-4xl">Create and receive a Purchase Order</h2>
                    <p class="mt-5 text-lg font-medium leading-8 text-slate-700">Review commercial details before approval. Approved details stay locked while goods continue to arrive.</p>
                </div>

                <ol class="grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['01', 'Choose supplier', 'Select a saved supplier and enter the order and expected delivery dates.'],
                        ['02', 'Add items', 'Choose valves or materials, or enter a custom purchase, job work or service item.'],
                        ['03', 'Review and approve', 'Check quantity, rate, discount, GST and delivery date before locking the order.'],
                        ['04', 'Record goods arrival', 'Create a goods receipt, enter accepted and rejected quantity and close the line when complete.'],
                    ] as [$number, $title, $description])
                        <li class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-950/5">
                            <span class="text-sm font-black text-cyan-700">{{ $number }}</span>
                            <h3 class="mt-3 text-lg font-bold text-slate-900">{{ $title }}</h3>
                            <p class="mt-2 text-sm font-medium leading-6 text-slate-700">{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="rounded-[2rem] bg-slate-950 px-6 py-9 text-white sm:px-10 sm:py-12" aria-labelledby="purchase-daily-title">
            <div class="grid gap-9 lg:grid-cols-[0.75fr_1.25fr] lg:items-center">
                <div>
                    <p class="text-sm font-black uppercase tracking-[0.16em] text-cyan-300">Stay prepared</p>
                    <h2 id="purchase-daily-title" class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">Useful for daily purchase work</h2>
                </div>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        'Professional purchase PDF',
                        'Supplier and item history',
                        'Accepted and rejected quantity',
                        'Late delivery follow-up',
                        'Linked Sales Order work',
                        'Reports for supplier spend',
                    ] as $benefit)
                        <li class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-4 text-sm font-bold text-slate-200">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-cyan-400 text-slate-950">✓</span>
                            {{ $benefit }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div class="relative overflow-hidden rounded-[2rem] bg-cyan-700 px-6 py-10 text-white sm:px-10 sm:py-12">
                <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-emerald-300/20 blur-2xl"></div>
                <div class="relative flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
                    <div class="max-w-3xl">
                        <h2 class="text-balance text-3xl font-extrabold tracking-tight sm:text-4xl">Keep every supplier commitment under control</h2>
                        <p class="mt-4 text-lg font-medium leading-8 text-cyan-100">Sign in to create Purchase Orders and track goods until they arrive.</p>
                    </div>
                    <a href="{{ route('login') }}" class="inline-flex h-14 w-fit shrink-0 items-center justify-center gap-3 rounded-2xl bg-white px-7 text-base font-black text-cyan-800 shadow-xl transition hover:-translate-y-0.5 hover:bg-cyan-50 focus:outline-none focus:ring-4 focus:ring-white/30">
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
