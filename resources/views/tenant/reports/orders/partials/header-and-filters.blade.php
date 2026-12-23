@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
    $tabs = [
        ['key' => 'overview', 'label' => 'Overview & Schedule', 'route' => 'tenant.reports.orders.index'],
        ['key' => 'sales', 'label' => 'Sales Analytics', 'route' => 'tenant.reports.orders.sales'],
        ['key' => 'procurement', 'label' => 'Procurement Analytics', 'route' => 'tenant.reports.orders.procurement'],
        ['key' => 'cross-order', 'label' => 'Cross-Order & Links', 'route' => 'tenant.reports.orders.cross-order'],
        ['key' => 'delivery-receiving', 'label' => 'Delivery & Receiving', 'route' => 'tenant.reports.orders.delivery-receiving'],
    ];
    $tabAction = match ($activeTab) {
        'sales' => route('tenant.reports.orders.sales'),
        'procurement' => route('tenant.reports.orders.procurement'),
        'cross-order' => route('tenant.reports.orders.cross-order'),
        'delivery-receiving' => route('tenant.reports.orders.delivery-receiving'),
        default => route('tenant.reports.orders.index'),
    };
@endphp

<header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Order reports &amp; metrics</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Sales work progress, delivery dates, purchase spending, and sales–purchase links.</p>
    </div>
    <div class="flex shrink-0 items-center gap-3">
        <a href="{{ route('tenant.reports.orders.export.pdf', array_merge($activeQuery, ['tab' => $activeTab])) }}" target="_blank" rel="noopener"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
            <span>Download PDF</span>
        </a>
        @php $advancedFilterCount = count(array_intersect_key($activeQuery, array_flip(['date_from', 'date_to', 'date_basis', 'so_status', 'po_status', 'customer_id', 'fulfilment_type', 'supply_type', 'valve_model_id', 'material_id', 'project_reference', 'created_by_user_id']))); @endphp
        <button type="button" data-open-modal="report-help-modal" title="How reports are calculated" aria-label="How reports are calculated" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-300 bg-white text-slate-600 transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
        </button>
        <button type="button" data-open-modal="advanced-filters-modal" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
            <span>Advanced filters</span>
            @if ($advancedFilterCount > 0)
                <span class="inline-flex items-center rounded-full bg-blue-600 px-2 py-0.5 text-xs font-semibold text-white">{{ $advancedFilterCount }} active</span>
            @endif
        </button>
    </div>
</header>

@if ($errors->any())
    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="GET" action="{{ $tabAction }}" class="mt-3">
    {{-- Advanced filters modal --}}{{-- Dialog is inside the parent form, so its inputs are submitted with the main Apply button --}}
    <dialog id="advanced-filters-modal"
        style="position: fixed !important; left: 50% !important; top: 50% !important; transform: translate(-50%, -50%) !important; margin: 0 !important;"
        class="max-h-[calc(100vh-2rem)] w-[calc(100%-2rem)] max-w-6xl overflow-y-auto rounded-xl border border-slate-200 p-0 shadow-xl backdrop:bg-slate-900/40">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-900">Advanced filters</h2>
            <button type="button" data-close-modal="advanced-filters-modal" class="text-slate-500 hover:text-slate-800" aria-label="Close">&times;</button>
        </div>
        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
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
                <label for="filterDateBasis" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Filter dates by</label>
            <select id="filterDateBasis" name="date_basis" class="tom-select mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="order_date" @selected($filters['date_basis'] === 'order_date')>Order date</option>
                <option value="delivery_date" @selected($filters['date_basis'] === 'delivery_date')>Delivery date</option>
            </select>
        </div>
        <div>
            <label for="filterSoStatus" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Sales order status</label>
            <select id="filterSoStatus" name="so_status" class="tom-select mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="confirmed" @selected($filters['so_status'] === 'confirmed')>Approved (all open + sent)</option>
                <option value="open_confirmed" @selected($filters['so_status'] === 'open_confirmed')>Open (approved, work going on)</option>
                <option value="fulfilled" @selected($filters['so_status'] === 'fulfilled')>Sent / delivered</option>
                <option value="all" @selected($filters['so_status'] === 'all')>All sales order stages</option>
                @foreach (\App\Enums\SalesOrderStatus::cases() as $statusOption)
                    <option value="{{ $statusOption->value }}" @selected($filters['so_status'] === $statusOption->value)>{{ $statusOption->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterPoStatus" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Purchase order status</label>
            <select id="filterPoStatus" name="po_status" class="tom-select mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="approved" @selected($filters['po_status'] === 'approved')>Approved</option>
                <option value="draft" @selected($filters['po_status'] === 'draft')>Draft</option>
                <option value="all" @selected($filters['po_status'] === 'all')>All purchase order stages</option>
            </select>
        </div>
        <div>
            <label for="filterCustomer" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Contact</label>
            <select id="filterCustomer" name="customer_id" class="tom-select mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100" data-searchable="true">
                <option value="">All contacts</option>
                @foreach ($filterOptions['customers'] as $contact)
                    <option value="{{ $contact->id }}" @selected($filters['customer_id'] === $contact->id)>{{ $contact->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterFulfilment" class="block text-xs font-medium text-slate-600 dark:text-slate-300">How sales item is made</label>
            <select id="filterFulfilment" name="fulfilment_type" class="tom-select mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="">All types</option>
                @foreach (['manufacturing', 'trading', 'outsourcing', 'service'] as $type)
                    <option value="{{ $type }}" @selected($filters['fulfilment_type'] === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterSupply" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Purchase type</label>
            <select id="filterSupply" name="supply_type" class="tom-select mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <option value="">All types</option>
                @foreach (['purchase', 'outsourcing', 'job_work', 'service'] as $type)
                    <option value="{{ $type }}" @selected($filters['supply_type'] === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterValveModel" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Valve model</label>
            <select id="filterValveModel" name="valve_model_id" class="tom-select mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100" data-searchable="true">
                <option value="">All models</option>
                @foreach ($filterOptions['valveModels'] as $model)
                    <option value="{{ $model->id }}" @selected($filters['valve_model_id'] === $model->id)>{{ $model->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterMaterial" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Material</label>
            <select id="filterMaterial" name="material_id" class="tom-select mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100" data-searchable="true">
                <option value="">All materials</option>
                @foreach ($filterOptions['materials'] as $material)
                    <option value="{{ $material->id }}" @selected($filters['material_id'] === $material->id)>{{ $material->code }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterProject" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Project</label>
            <input id="filterProject" name="project_reference" type="text" list="reportProjectRefs" value="{{ $filters['project_reference'] }}" placeholder="Type project name or number"
                class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
            <datalist id="reportProjectRefs">
                @foreach ($filterOptions['projectReferences'] as $ref)
                    <option value="{{ $ref }}"></option>
                @endforeach
            </datalist>
        </div>
        <div>
            <label for="filterUser" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Created by</label>
            <select id="filterUser" name="created_by_user_id" class="tom-select mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100" data-searchable="true">
                <option value="">All users</option>
                @foreach ($filterOptions['users'] as $member)
                    <option value="{{ $member->id }}" @selected($filters['created_by_user_id'] === $member->id)>{{ $member->name }}</option>
                @endforeach
            </select>
        </div>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 px-5 py-4">
            <button type="button" data-close-modal="advanced-filters-modal" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Close</button>
            <button type="submit" formmethod="get" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Apply filters</button>
        </div>
    </dialog>
</form>

{{-- Script to initialize modals --}}
<script>
    document.querySelectorAll('[data-open-modal]').forEach((button) => {
        button.addEventListener('click', () => document.getElementById(button.dataset.openModal)?.showModal());
    });
    document.querySelectorAll('[data-close-modal]').forEach((button) => {
        button.addEventListener('click', () => document.getElementById(button.dataset.closeModal)?.close());
    });
</script>

@include('tenant.reports.orders.partials.report-help-modal')
@if (!in_array($activeTab ?? '', ['overview', 'sales', 'procurement', 'cross-order', 'delivery-receiving'], true))
<section class="mt-6 grid grid-cols-2 gap-x-8 gap-y-6 border-b border-slate-200 pb-6 lg:grid-cols-6 dark:border-slate-700" aria-label="Order summary">
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Approved sales</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($kpis['confirmed_sales_value']) }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $kpis['confirmed_sales_count'] }} sales orders ({{ $kpis['open_confirmed_count'] }} open / {{ $kpis['fulfilled_sales_count'] }} sent)</p>
    </div>
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Approved purchases</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($kpis['approved_purchase_value']) }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $kpis['approved_purchase_count'] }} purchase orders</p>
    </div>
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Late sales items</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['overdue_sales_count'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['overdue_sales_count']) }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['overdue_sales_value']) }}</p>
    </div>
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Late purchase items</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['overdue_purchase_count'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['overdue_purchase_count']) }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['overdue_purchase_value']) }}</p>
    </div>
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Draft orders waiting</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $kpis['draft_sales_count'] + $kpis['draft_purchase_count'] }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Sales {{ $kpis['draft_sales_count'] }} · Purchase {{ $kpis['draft_purchase_count'] }}</p>
    </div>
    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Orders waiting for purchase</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['uncovered_so_count'] > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['uncovered_so_count']) }}</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['uncovered_so_value']) }}</p>
    </div>
</section>
@endif
