<x-layouts.marketing
    :page-title="$feature['title'].' · ValveDesk'"
    :description="$feature['description']"
>
    @php
        $stories = [
            'overview-schedule' => [
                'eyebrow' => 'Work order and delivery schedule',
                'heading' => 'Know what is due and what needs approval.',
                'intro' => 'See orders in production, items due for delivery or receipt, drafts waiting and work that may become late.',
                'accent' => 'blue',
                'preview' => ['title' => 'Today’s work', 'items' => [['label' => 'Due for delivery', 'value' => '₹6.8 lakh'], ['label' => 'Purchase receiving', 'value' => '₹3.4 lakh'], ['label' => 'Draft orders', 'value' => '4 orders']]],
                'benefits' => [
                    ['title' => 'Follow production', 'description' => 'Check every Sales Order stage, from approval to dispatch and completion.'],
                    ['title' => 'Find due items', 'description' => 'See which customer delivery or supplier receiving date is close or late.'],
                    ['title' => 'Clear old drafts', 'description' => 'Find orders that have not been approved and may be holding up work.'],
                ],
            ],
            'sales-analytics' => [
                'eyebrow' => 'Sales and customer review',
                'heading' => 'Understand where sales are coming from.',
                'intro' => 'Review customer, project, valve, GST and team sales information in simple sections.',
                'accent' => 'emerald',
                'preview' => ['title' => 'December sales', 'items' => [['label' => 'Approved sales', 'value' => '₹24.6 lakh'], ['label' => 'Top customer', 'value' => '₹8.2 lakh'], ['label' => 'Open orders', 'value' => '18 orders']]],
                'benefits' => [
                    ['title' => 'Customer performance', 'description' => 'See repeat customers, sales value and recent order activity.'],
                    ['title' => 'Project review', 'description' => 'Check the value and status of work for each customer project.'],
                    ['title' => 'Valve demand', 'description' => 'Identify popular valve types, sizes, pressure classes and quantities.'],
                ],
            ],
            'procurement-analytics' => [
                'eyebrow' => 'Supplier and purchase review',
                'heading' => 'Know where purchase money is going.',
                'intro' => 'Compare suppliers, monthly spending, materials, GST and purchase team activity in clear views.',
                'accent' => 'cyan',
                'preview' => ['title' => 'December purchasing', 'items' => [['label' => 'Approved purchase', 'value' => '₹13.2 lakh'], ['label' => 'Top supplier', 'value' => '₹4.8 lakh'], ['label' => 'Open POs', 'value' => '11 orders']]],
                'benefits' => [
                    ['title' => 'Supplier comparison', 'description' => 'See supplier spend and average delivery time before placing the next order.'],
                    ['title' => 'Item demand', 'description' => 'Review valves, castings, materials and custom items purchased most often.'],
                    ['title' => 'Purchase control', 'description' => 'Check discounts, GST, due receiving and team purchase activity.'],
                ],
            ],
            'cross-order-links' => [
                'eyebrow' => 'Sales and purchase connection',
                'heading' => 'Connect customer work with supplier buying.',
                'intro' => 'Match Sales Orders and Purchase Orders so no external or trading work is missed.',
                'accent' => 'violet',
                'preview' => ['title' => 'Linked work', 'items' => [['label' => 'Linked orders', 'value' => '8 pairs'], ['label' => 'Buying still needed', 'value' => '3 orders'], ['label' => 'Schedule risk', 'value' => '2 items']]],
                'benefits' => [
                    ['title' => 'Check linked orders', 'description' => 'Compare customer dates and supplier expected dates side by side.'],
                    ['title' => 'Find missing buying', 'description' => 'Spot trading or outsourcing sales work that does not yet have a Purchase Order.'],
                    ['title' => 'Review partners', 'description' => 'See contacts who buy from you and also supply goods or job work to you.'],
                ],
            ],
            'delivery-receiving' => [
                'eyebrow' => 'Dispatch and goods receiving',
                'heading' => 'Track what is still to send or receive.',
                'intro' => 'Follow delivered quantity, goods received, rejected quantity, pending quantity and dispatch records.',
                'accent' => 'orange',
                'preview' => ['title' => 'Movement today', 'items' => [['label' => 'Still to send', 'value' => '₹6.8 lakh'], ['label' => 'Still to receive', 'value' => '₹3.4 lakh'], ['label' => 'Overdue', 'value' => '5 items']]],
                'benefits' => [
                    ['title' => 'Dispatch follow-up', 'description' => 'See remaining Sales Order quantity, date and partial delivery status.'],
                    ['title' => 'Goods receiving', 'description' => 'Check accepted, rejected and pending purchase quantities for every supplier.'],
                    ['title' => 'Movement register', 'description' => 'Review challans and goods receipts with date, number and note details.'],
                ],
            ],
        ];
        $story = $stories[$feature['slug']];
    @endphp

    @php
        $accent = match ($story['accent']) {
            'emerald' => [
                'badge' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                'dot' => 'bg-emerald-500',
                'heading' => 'text-emerald-700',
                'button' => 'bg-emerald-700 shadow-emerald-700/20 hover:bg-emerald-800 focus:ring-emerald-200',
                'card' => 'border-emerald-100 bg-emerald-50',
                'icon' => 'bg-emerald-600',
                'cta' => 'bg-emerald-700',
            ],
            'cyan' => [
                'badge' => 'border-cyan-200 bg-cyan-50 text-cyan-800',
                'dot' => 'bg-cyan-500',
                'heading' => 'text-cyan-700',
                'button' => 'bg-cyan-700 shadow-cyan-700/20 hover:bg-cyan-800 focus:ring-cyan-200',
                'card' => 'border-cyan-100 bg-cyan-50',
                'icon' => 'bg-cyan-700',
                'cta' => 'bg-cyan-700',
            ],
            'violet' => [
                'badge' => 'border-violet-200 bg-violet-50 text-violet-800',
                'dot' => 'bg-violet-500',
                'heading' => 'text-violet-700',
                'button' => 'bg-violet-700 shadow-violet-700/20 hover:bg-violet-800 focus:ring-violet-200',
                'card' => 'border-violet-100 bg-violet-50',
                'icon' => 'bg-violet-700',
                'cta' => 'bg-violet-700',
            ],
            'orange' => [
                'badge' => 'border-orange-200 bg-orange-50 text-orange-800',
                'dot' => 'bg-orange-500',
                'heading' => 'text-orange-700',
                'button' => 'bg-orange-600 shadow-orange-600/20 hover:bg-orange-700 focus:ring-orange-200',
                'card' => 'border-orange-100 bg-orange-50',
                'icon' => 'bg-orange-500',
                'cta' => 'bg-orange-600',
            ],
            default => [
                'badge' => 'border-blue-200 bg-blue-50 text-blue-800',
                'dot' => 'bg-blue-500',
                'heading' => 'text-blue-700',
                'button' => 'bg-blue-600 shadow-blue-600/20 hover:bg-blue-700 focus:ring-blue-200',
                'card' => 'border-blue-100 bg-blue-50',
                'icon' => 'bg-blue-600',
                'cta' => 'bg-blue-700',
            ],
        };
    @endphp

    <div class="py-8 sm:py-12 lg:py-16">
        <nav class="mb-8 text-sm font-semibold text-slate-600" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="transition hover:text-blue-700">Home</a>
            <span class="mx-2 text-slate-300">/</span>
            <a href="{{ route('features.show', ['feature' => 'reports']) }}" class="transition hover:text-blue-700">Reports</a>
            <span class="mx-2 text-slate-300">/</span>
            <span class="text-slate-950">{{ $feature['title'] }}</span>
        </nav>

        <section class="grid items-center gap-12 pb-16 lg:grid-cols-[1fr_0.9fr] lg:gap-16 lg:pb-24" aria-labelledby="feature-title">
            <div>
                <div @class(['inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-bold', $accent['badge']])>
                    <span @class(['h-2 w-2 rounded-full', $accent['dot']])></span>
                    {{ $story['eyebrow'] }}
                </div>
                <h1 id="feature-title" class="mt-6 max-w-3xl text-balance text-5xl font-extrabold tracking-[-0.045em] text-slate-800 sm:text-6xl lg:text-7xl">
                    {{ $story['heading'] }}
                </h1>
                <p class="mt-6 max-w-2xl text-xl font-medium leading-9 text-slate-700">
                    {{ $story['intro'] }}
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('login') }}" @class(['inline-flex h-14 items-center justify-center gap-3 rounded-2xl px-7 text-base font-bold text-white shadow-xl transition hover:-translate-y-0.5 focus:outline-none focus:ring-4', $accent['button']])>
                        Open your workspace
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                    <span class="px-1 text-sm font-semibold text-slate-600">Clear, practical and easy to read</span>
                </div>
            </div>

            <div class="relative">
                <div class="absolute -inset-5 -z-10 rounded-[2.5rem] bg-linear-to-br from-slate-200 via-white to-slate-100 blur-2xl"></div>
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/15">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Report preview</p>
                            <p class="mt-1 font-black text-slate-950">{{ $story['preview']['title'] }}</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700">This month</span>
                    </div>
                    <div class="grid gap-3 bg-slate-50 p-5 sm:p-7">
                        @foreach ($story['preview']['items'] as $item)
                            <div class="flex items-center justify-between gap-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                                <p class="text-sm font-bold text-slate-600">{{ $item['label'] }}</p>
                                <p class="text-lg font-black text-slate-950">{{ $item['value'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section class="border-y border-slate-200 py-16 sm:py-20" aria-labelledby="report-benefits-title">
            <div class="mx-auto max-w-3xl text-center">
                <p @class(['text-sm font-black uppercase tracking-[0.16em]', $accent['heading']])>How this report helps</p>
                <h2 id="report-benefits-title" class="mt-4 text-balance text-3xl font-extrabold tracking-tight text-slate-800 sm:text-5xl">
                    Turn business numbers into the next action
                </h2>
            </div>
            <div class="mt-12 grid gap-4 md:grid-cols-3">
                @foreach ($story['benefits'] as $benefit)
                    <article @class(['rounded-3xl border p-7', $accent['card']])>
                        <span @class(['flex h-12 w-12 items-center justify-center rounded-2xl text-white', $accent['icon']])>
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M4 19V9m5 10V5m5 14v-7m5 7V3"/>
                            </svg>
                        </span>
                        <h3 class="mt-6 text-xl font-bold text-slate-900">{{ $benefit['title'] }}</h3>
                        <p class="mt-3 text-base font-medium leading-7 text-slate-700">{{ $benefit['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="py-16 sm:py-20" aria-labelledby="report-workflow-title">
            <div class="grid gap-12 lg:grid-cols-[0.7fr_1.3fr] lg:gap-20">
                <div>
                    <p @class(['text-sm font-black uppercase tracking-[0.16em]', $accent['heading']])>How to use it</p>
                    <h2 id="report-workflow-title" class="mt-4 text-3xl font-extrabold tracking-tight text-slate-800 sm:text-4xl">A clear answer in four steps</h2>
                </div>
                <ol class="grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['01', 'Choose the period', 'Select the date range and date basis that match your question.'],
                        ['02', 'Apply filters', 'Narrow the view by customer, supplier, project, product or team member.'],
                        ['03', 'Read totals and rows', 'Check the summary first, then open the detailed table or section.'],
                        ['04', 'Export or share', 'Download an Excel CSV section or save the report as PDF.'],
                    ] as [$number, $title, $description])
                        <li class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                            <span @class(['text-sm font-black', $accent['heading']])>{{ $number }}</span>
                            <h3 class="mt-3 text-lg font-bold text-slate-900">{{ $title }}</h3>
                            <p class="mt-2 text-sm font-medium leading-6 text-slate-700">{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="rounded-[2rem] bg-slate-950 px-6 py-9 text-white sm:px-10 sm:py-12" aria-labelledby="report-details-title">
            <div class="grid gap-9 lg:grid-cols-[0.75fr_1.25fr] lg:items-center">
                <div>
                    <p @class(['text-sm font-black uppercase tracking-[0.16em]', $accent['heading']])>Good to know</p>
                    <h2 id="report-details-title" class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">Private and practical</h2>
                </div>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        'Only your company data is shown',
                        'Date and status filters update the result',
                        'Excel CSV files are ready to open',
                        'PDF downloads use the same selected filters',
                    ] as $point)
                        <li class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-4 text-sm font-bold text-slate-200">
                            <span @class(['flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-white', $accent['icon']])>✓</span>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div @class(['relative overflow-hidden rounded-[2rem] px-6 py-10 text-white sm:px-10 sm:py-12', $accent['cta']])>
                <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
                <div class="relative flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
                    <div class="max-w-3xl">
                        <h2 class="text-balance text-3xl font-black tracking-tight sm:text-4xl">See the result and take action</h2>
                        <p class="mt-4 text-lg font-medium leading-8 text-white/80">Sign in to open {{ $feature['title'] }} and review your latest business data.</p>
                    </div>
                    <a href="{{ route('login') }}" class="inline-flex h-14 w-fit shrink-0 items-center justify-center gap-3 rounded-2xl bg-white px-7 text-base font-black text-slate-900 shadow-xl transition hover:-translate-y-0.5 hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-white/30">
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
