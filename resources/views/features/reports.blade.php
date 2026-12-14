<x-layouts.marketing
    page-title="Reports & Metrics · ValveDesk"
    description="See sales, purchasing, due orders, deliveries and receiving clearly with simple reports."
>
    <div class="py-8 sm:py-12 lg:py-16">
        <nav class="mb-8 text-sm font-semibold text-slate-600" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="transition hover:text-blue-700">Home</a>
            <span class="mx-2 text-slate-300">/</span>
            <a href="{{ route('home') }}#features" class="transition hover:text-blue-700">Features</a>
            <span class="mx-2 text-slate-300">/</span>
            <span class="text-slate-950">Reports</span>
        </nav>

        <section class="grid items-center gap-12 pb-16 lg:grid-cols-[1fr_0.9fr] lg:gap-16 lg:pb-24" aria-labelledby="feature-title">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-800">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    Simple answers for daily decisions
                </div>
                <h1 id="feature-title" class="mt-6 max-w-3xl text-balance text-5xl font-extrabold tracking-[-0.045em] text-slate-800 sm:text-6xl lg:text-7xl">
                    See the whole business, <span class="text-emerald-700">without confusing charts.</span>
                </h1>
                <p class="mt-6 max-w-2xl text-xl font-medium leading-9 text-slate-700">
                    Check due sales, supplier purchases, customer activity, pending delivery and receiving work in easy-to-read reports.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('login') }}" class="inline-flex h-14 items-center justify-center gap-3 rounded-2xl bg-emerald-700 px-7 text-base font-bold text-white shadow-xl shadow-emerald-700/20 transition hover:-translate-y-0.5 hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-200">
                        Open your workspace
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                    <span class="px-1 text-sm font-semibold text-slate-600">Clear reports for owners and teams</span>
                </div>

                <div class="mt-9 flex flex-wrap gap-3">
                    @foreach ([
                        ['label' => 'Simple totals', 'dot' => 'bg-emerald-500'],
                        ['label' => 'Excel CSV', 'dot' => 'bg-blue-500'],
                        ['label' => 'PDF download', 'dot' => 'bg-orange-500'],
                    ] as $benefit)
                        <span class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm ring-1 ring-slate-200">
                            <span @class(['h-2.5 w-2.5 rounded-full', $benefit['dot']])></span>
                            {{ $benefit['label'] }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="relative">
                <div class="absolute -inset-5 -z-10 rounded-[2.5rem] bg-linear-to-br from-emerald-200 via-cyan-100 to-blue-100 blur-2xl"></div>
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/15">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Business view</p>
                            <p class="mt-1 font-black text-slate-950">December 2026</p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-bold text-emerald-800">Up to date</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 bg-slate-50 p-5 sm:p-7">
                        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Sales approved</p>
                            <p class="mt-2 text-2xl font-black text-slate-950">₹24.6 lakh</p>
                            <p class="mt-1 text-sm font-bold text-emerald-700">18 orders</p>
                        </div>
                        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Purchase approved</p>
                            <p class="mt-2 text-2xl font-black text-slate-950">₹13.2 lakh</p>
                            <p class="mt-1 text-sm font-bold text-cyan-700">11 orders</p>
                        </div>
                        <div class="rounded-2xl bg-orange-50 p-5 ring-1 ring-orange-100">
                            <p class="text-xs font-bold uppercase tracking-wider text-orange-700">Due for delivery</p>
                            <p class="mt-2 text-2xl font-black text-slate-950">₹6.8 lakh</p>
                            <p class="mt-1 text-sm font-bold text-orange-700">5 items</p>
                        </div>
                        <div class="rounded-2xl bg-blue-50 p-5 ring-1 ring-blue-100">
                            <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Still to receive</p>
                            <p class="mt-2 text-2xl font-black text-slate-950">₹3.4 lakh</p>
                            <p class="mt-1 text-sm font-bold text-blue-700">7 items</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-16 sm:py-20" aria-labelledby="report-areas-title">
            <div class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-black uppercase tracking-[0.16em] text-emerald-700">Choose what you want to see</p>
                <h2 id="report-areas-title" class="mt-4 text-balance text-3xl font-extrabold tracking-tight text-slate-800 sm:text-5xl">
                    Five reports for the questions you ask every day
                </h2>
            </div>

            <div class="mt-12 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ([
                    ['slug' => 'overview-schedule', 'number' => '01', 'title' => 'Overview & Schedule', 'description' => 'See work in production, due orders and drafts waiting for approval.', 'colour' => 'bg-blue-50 border-blue-100 text-blue-700'],
                    ['slug' => 'sales-analytics', 'number' => '02', 'title' => 'Sales Analytics', 'description' => 'Review customers, projects, valves, sales value and team activity.', 'colour' => 'bg-emerald-50 border-emerald-100 text-emerald-700'],
                    ['slug' => 'procurement-analytics', 'number' => '03', 'title' => 'Purchase Analytics', 'description' => 'Compare suppliers, spend, materials, GST and purchase activity.', 'colour' => 'bg-cyan-50 border-cyan-100 text-cyan-700'],
                    ['slug' => 'cross-order-links', 'number' => '04', 'title' => 'Linked Orders', 'description' => 'Match Sales Orders with Purchase Orders and spot missing buying work.', 'colour' => 'bg-violet-50 border-violet-100 text-violet-700'],
                    ['slug' => 'delivery-receiving', 'number' => '05', 'title' => 'Delivery & Receiving', 'description' => 'Follow what is still to send, receive or record in the register.', 'colour' => 'bg-orange-50 border-orange-100 text-orange-700'],
                ] as $report)
                    <a href="{{ route('features.reports.show', ['report' => $report['slug']]) }}" @class(['group rounded-3xl border p-7 transition hover:-translate-y-1 hover:shadow-xl', $report['colour']])>
                        <span class="text-sm font-black">{{ $report['number'] }}</span>
                        <h3 class="mt-5 text-xl font-bold text-slate-900">{{ $report['title'] }}</h3>
                        <p class="mt-3 text-sm font-medium leading-7 text-slate-700">{{ $report['description'] }}</p>
                        <span class="mt-5 inline-flex items-center gap-2 text-sm font-black text-slate-950">
                            View report
                            <span aria-hidden="true">→</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="border-y border-slate-200 py-16 sm:py-20" aria-labelledby="reports-simple-title">
            <div class="grid gap-12 lg:grid-cols-[0.7fr_1.3fr] lg:gap-20">
                <div>
                    <p class="text-sm font-black uppercase tracking-[0.16em] text-blue-700">Made for action</p>
                    <h2 id="reports-simple-title" class="mt-4 text-3xl font-extrabold tracking-tight text-slate-800 sm:text-4xl">From a question to a clear answer</h2>
                </div>
                <ol class="grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['01', 'Choose a report', 'Select overview, sales, purchase, linked order or delivery and receiving.'],
                        ['02', 'Apply filters', 'Narrow the view by date, customer, supplier, product, project or team member.'],
                        ['03', 'Read the result', 'See totals and rows together so the next follow-up is clear.'],
                        ['04', 'Save or share', 'Export one section to Excel CSV or download the report as PDF.'],
                    ] as [$number, $title, $description])
                        <li class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                            <span class="text-sm font-black text-emerald-700">{{ $number }}</span>
                            <h3 class="mt-3 text-lg font-bold text-slate-900">{{ $title }}</h3>
                            <p class="mt-2 text-sm font-medium leading-6 text-slate-700">{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['title' => 'No extra spreadsheets', 'description' => 'Reports use the order and delivery data already entered.'],
                    ['title' => 'Filters on demand', 'description' => 'View only the date, customer or item range you need.'],
                    ['title' => 'Excel friendly', 'description' => 'Download sections into CSV and continue working in Excel.'],
                    ['title' => 'PDF ready', 'description' => 'Download the current report for a meeting or record.'],
                ] as $point)
                    <article class="rounded-3xl border border-slate-200 bg-white p-6">
                        <h3 class="font-bold text-slate-900">{{ $point['title'] }}</h3>
                        <p class="mt-2 text-sm font-medium leading-6 text-slate-700">{{ $point['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="mb-8 relative overflow-hidden rounded-[2rem] bg-emerald-700 px-6 py-10 text-white sm:px-10 sm:py-12">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-cyan-300/20 blur-2xl"></div>
            <div class="relative flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-3xl">
                    <h2 class="text-balance text-3xl font-black tracking-tight sm:text-4xl">Know what needs attention today</h2>
                    <p class="mt-4 text-lg font-medium leading-8 text-emerald-100">Sign in to open the reports and follow your next sales, purchase or delivery action.</p>
                </div>
                <a href="{{ route('login') }}" class="inline-flex h-14 w-fit shrink-0 items-center justify-center gap-3 rounded-2xl bg-white px-7 text-base font-black text-emerald-800 shadow-xl transition hover:-translate-y-0.5 hover:bg-emerald-50 focus:outline-none focus:ring-4 focus:ring-white/30">
                    Sign in to ValveDesk
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="M5 12h14m-5-5 5 5-5 5"/>
                    </svg>
                </a>
            </div>
        </section>
    </div>
</x-layouts.marketing>
