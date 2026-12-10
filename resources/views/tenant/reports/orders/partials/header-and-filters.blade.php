@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
    $tabs = [
        ['key' => 'overview', 'label' => 'Overview & Schedule', 'route' => 'tenant.reports.orders.index'],
        ['key' => 'sales', 'label' => 'Sales Analytics', 'route' => 'tenant.reports.orders.sales'],
        ['key' => 'procurement', 'label' => 'Procurement Analytics', 'route' => 'tenant.reports.orders.procurement'],
        ['key' => 'cross-order', 'label' => 'Cross-Order & Links', 'route' => 'tenant.reports.orders.cross-order'],
    ];
    $tabAction = match ($activeTab) {
        'sales' => route('tenant.reports.orders.sales'),
        'procurement' => route('tenant.reports.orders.procurement'),
        'cross-order' => route('tenant.reports.orders.cross-order'),
        default => route('tenant.reports.orders.index'),
    };
@endphp

<header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Order reports &amp; metrics</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Sales order execution pipeline, due schedules, procurement spend, and cross-order analytics.</p>
    </div>
    <div class="flex shrink-0 items-center gap-3">
        <a href="{{ route('tenant.reports.orders.export.pdf', array_merge($activeQuery, ['tab' => $activeTab])) }}" target="_blank" rel="noopener"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
            <span>Download PDF</span>
        </a>
    </div>
</header>

<nav class="mt-6 border-b border-slate-200 dark:border-slate-700" aria-label="Order report sections">
    <div class="-mb-px flex gap-6 overflow-x-auto">
        @foreach ($tabs as $tab)
            <a href="{{ route($tab['route'], $activeQuery) }}"
                @class([
                    'shrink-0 border-b-2 px-1 py-3 text-sm font-semibold transition-colors',
                    'border-blue-600 text-blue-700 dark:border-blue-400 dark:text-blue-300' => $activeTab === $tab['key'],
                    'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200' => $activeTab !== $tab['key'],
                ])
                @if ($activeTab === $tab['key']) aria-current="page" @endif>
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
</nav>

@if ($errors->any())
    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="GET" action="{{ $tabAction }}" class="mt-6 border-b border-slate-200 pb-6 dark:border-slate-700">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
        <div>
            <label for="filterDateFrom" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Date from</label>
            <input id="filterDateFrom" name="date_from" type="date" value="{{ $filters['date_from'] }}"
                class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
        </div>
        <div>
            <label for="filterDateTo" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Date to</label>
            <input id="filterDateTo" name="date_to" type="date" value="{{ $filters['date_to'] }}"
                class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
        </div>
        <div>
            <label for="filterDateBasis" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Date basis</label>
            <select id="filterDateBasis" name="date_basis" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="order_date" @selected($filters['date_basis'] === 'order_date')>Order date</option>
                <option value="delivery_date" @selected($filters['date_basis'] === 'delivery_date')>Promised / expected delivery</option>
            </select>
        </div>
        <div>
            <label for="filterSoStatus" class="block text-xs font-medium text-slate-600 dark:text-slate-300">SO status</label>
            <select id="filterSoStatus" name="so_status" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="confirmed" @selected($filters['so_status'] === 'confirmed')>Confirmed (All active + fulfilled)</option>
                <option value="open_confirmed" @selected($filters['so_status'] === 'open_confirmed')>Open confirmed</option>
                <option value="fulfilled" @selected($filters['so_status'] === 'fulfilled')>Fulfilled (Dispatched / Delivered)</option>
                <option value="all" @selected($filters['so_status'] === 'all')>All SO statuses</option>
                @foreach (\App\Enums\SalesOrderStatus::cases() as $statusOption)
                    <option value="{{ $statusOption->value }}" @selected($filters['so_status'] === $statusOption->value)>{{ $statusOption->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterPoStatus" class="block text-xs font-medium text-slate-600 dark:text-slate-300">PO status</label>
            <select id="filterPoStatus" name="po_status" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="approved" @selected($filters['po_status'] === 'approved')>Approved</option>
                <option value="draft" @selected($filters['po_status'] === 'draft')>Draft</option>
                <option value="all" @selected($filters['po_status'] === 'all')>All PO statuses</option>
            </select>
        </div>
        <div>
            <label for="filterCustomer" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Contact</label>
            <select id="filterCustomer" name="customer_id" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="">All contacts</option>
                @foreach ($filterOptions['customers'] as $contact)
                    <option value="{{ $contact->id }}" @selected($filters['customer_id'] === $contact->id)>{{ $contact->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterFulfilment" class="block text-xs font-medium text-slate-600 dark:text-slate-300">SO fulfilment type</label>
            <select id="filterFulfilment" name="fulfilment_type" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="">All types</option>
                @foreach (['manufacturing', 'trading', 'outsourcing', 'service'] as $type)
                    <option value="{{ $type }}" @selected($filters['fulfilment_type'] === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterSupply" class="block text-xs font-medium text-slate-600 dark:text-slate-300">PO supply type</label>
            <select id="filterSupply" name="supply_type" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="">All types</option>
                @foreach (['purchase', 'outsourcing', 'job_work', 'service'] as $type)
                    <option value="{{ $type }}" @selected($filters['supply_type'] === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterValveModel" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Valve model</label>
            <select id="filterValveModel" name="valve_model_id" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="">All models</option>
                @foreach ($filterOptions['valveModels'] as $model)
                    <option value="{{ $model->id }}" @selected($filters['valve_model_id'] === $model->id)>{{ $model->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterMaterial" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Material</label>
            <select id="filterMaterial" name="material_id" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="">All materials</option>
                @foreach ($filterOptions['materials'] as $material)
                    <option value="{{ $material->id }}" @selected($filters['material_id'] === $material->id)>{{ $material->code }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterProject" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Project reference</label>
            <input id="filterProject" name="project_reference" type="text" list="reportProjectRefs" value="{{ $filters['project_reference'] }}" placeholder="Filter project ref"
                class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
            <datalist id="reportProjectRefs">
                @foreach ($filterOptions['projectReferences'] as $ref)
                    <option value="{{ $ref }}"></option>
                @endforeach
            </datalist>
        </div>
        <div>
            <label for="filterUser" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Created by</label>
            <select id="filterUser" name="created_by_user_id" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="">All users</option>
                @foreach ($filterOptions['users'] as $member)
                    <option value="{{ $member->id }}" @selected($filters['created_by_user_id'] === $member->id)>{{ $member->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">Apply filters</button>
        <a href="{{ $tabAction }}" class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Reset</a>
    </div>
</form>

<section class="mt-6 grid grid-cols-2 gap-x-8 gap-y-6 border-b border-slate-200 pb-6 lg:grid-cols-6 dark:border-slate-700" aria-label="Order KPI summary">
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Confirmed sales</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($kpis['confirmed_sales_value']) }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $kpis['confirmed_sales_count'] }} SOs ({{ $kpis['open_confirmed_count'] }} open / {{ $kpis['fulfilled_sales_count'] }} fulfilled)</p>
    </div>
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Approved purchases</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($kpis['approved_purchase_value']) }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $kpis['approved_purchase_count'] }} POs</p>
    </div>
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Overdue SO lines</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['overdue_sales_count'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['overdue_sales_count']) }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['overdue_sales_value']) }}</p>
    </div>
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Overdue PO lines</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['overdue_purchase_count'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['overdue_purchase_count']) }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['overdue_purchase_value']) }}</p>
    </div>
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Draft pipeline</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $kpis['draft_sales_count'] + $kpis['draft_purchase_count'] }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">SO {{ $kpis['draft_sales_count'] }} · PO {{ $kpis['draft_purchase_count'] }}</p>
    </div>
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Uncovered external SOs</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['uncovered_so_count'] > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['uncovered_so_count']) }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['uncovered_so_value']) }}</p>
    </div>
</section>
