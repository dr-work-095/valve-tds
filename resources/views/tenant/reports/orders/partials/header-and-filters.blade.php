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
    $headerMeta = match ($activeTab) {
        'sales' => ['title' => 'Sales analytics', 'subtitle' => 'Monthly sales, customers, projects, valves, GST, and team work.'],
        'procurement' => ['title' => 'Purchase analytics', 'subtitle' => 'Monthly purchases, suppliers, materials, GST, and team work.'],
        'cross-order' => ['title' => 'Linked orders', 'subtitle' => 'Profit on linked SO/POs, orders waiting for PO, and dual parties.'],
        'delivery-receiving' => ['title' => 'Delivery & receiving', 'subtitle' => 'Pending items to send or receive, on-time %, and DC / GRN register.'],
        default => ['title' => 'Order reports', 'subtitle' => 'Work progress, delivery dates, expected purchases, and pending drafts.'],
    };
@endphp

<header class="page-header">
    <div>
        <h1 class="page-title">{{ $headerMeta['title'] }}</h1>
        <p class="page-subtitle">{{ $headerMeta['subtitle'] }}</p>
    </div>
    <div class="page-header-actions">
        @php $advancedFilterCount = count(array_intersect_key($activeQuery, array_flip(['date_from', 'date_to', 'date_basis', 'so_status', 'po_status', 'customer_id', 'fulfilment_type', 'supply_type', 'valve_model_id', 'material_id', 'project_reference', 'created_by_user_id']))); @endphp
        <button type="button" data-open-modal="report-help-modal" title="How reports work" aria-label="How reports work" class="btn-round-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
        </button>
        <button type="button" data-open-modal="advanced-filters-modal" class="btn btn-soft-blue btn-sm">
            <span>Filters</span>
            @if ($advancedFilterCount > 0)
                <span class="badge-count">{{ $advancedFilterCount }} active</span>
            @endif
        </button>
    </div>
</header>

@if ($errors->any())
    <div class="alert alert-error mt-4" role="alert">
        <ul class="report-error-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $filterLabels = [
        'date_from' => 'From',
        'date_to' => 'To',
        'date_basis' => 'Date basis',
        'so_status' => 'SO status',
        'po_status' => 'PO status',
        'customer_id' => 'Contact',
        'fulfilment_type' => 'Fulfilment',
        'supply_type' => 'Purchase type',
        'valve_model_id' => 'Valve model',
        'material_id' => 'Material',
        'project_reference' => 'Project',
        'created_by_user_id' => 'Created by',
    ];
    $chipFilters = array_intersect_key($activeQuery, $filterLabels);
    $resolveChipValue = function (string $key, mixed $value) use ($filterOptions): string {
        return match ($key) {
            'customer_id' => (string) ($filterOptions['customers']->firstWhere('id', $value)?->name ?? $value),
            'valve_model_id' => (string) ($filterOptions['valveModels']->firstWhere('id', $value)?->name ?? $value),
            'material_id' => (string) ($filterOptions['materials']->firstWhere('id', $value)?->code ?? $value),
            'created_by_user_id' => (string) ($filterOptions['users']->firstWhere('id', $value)?->name ?? $value),
            default => \Illuminate\Support\Str::headline((string) $value),
        };
    };
@endphp
@if ($chipFilters !== [])
    <div class="filter-chips" aria-label="Active filters">
        @foreach ($chipFilters as $chipKey => $chipValue)
            @php
                $withoutChip = $activeQuery;
                unset($withoutChip[$chipKey]);
            @endphp
            <a href="{{ $tabAction.(count($withoutChip) > 0 ? '?'.http_build_query($withoutChip) : '') }}" class="filter-chip" title="Remove {{ $filterLabels[$chipKey] }} filter">
                <span>{{ $filterLabels[$chipKey] }}: <strong>{{ $resolveChipValue($chipKey, $chipValue) }}</strong></span>
                <span class="filter-chip-remove" aria-hidden="true">&times;</span>
            </a>
        @endforeach
        <a href="{{ $tabAction }}" class="filter-chip filter-chip--clear">Clear all</a>
    </div>
@endif

<form method="GET" action="{{ $tabAction }}" class="mt-3">
    {{-- Advanced filters modal --}}{{-- Dialog is inside the parent form, so its inputs are submitted with the main Apply button --}}
    <dialog id="advanced-filters-modal" class="app-dialog app-dialog--xl">
        <div class="app-dialog-header app-dialog-header--bar">
            <h2 class="app-dialog-title">Advanced filters</h2>
            <button type="button" data-close-modal="advanced-filters-modal" class="app-dialog-close" aria-label="Close">&times;</button>
        </div>
        <div class="app-dialog-content report-filter-grid">
            <div>
                <label for="filterDateFrom" class="form-label form-label--sm">Date from</label>
                <input id="filterDateFrom" name="date_from" type="date" value="{{ $filters['date_from'] }}" class="form-control mt-1">
            </div>
            <div>
                <label for="filterDateTo" class="form-label form-label--sm">Date to</label>
                <input id="filterDateTo" name="date_to" type="date" value="{{ $filters['date_to'] }}" class="form-control mt-1">
            </div>
            <div>
                <label for="filterDateBasis" class="form-label form-label--sm">Filter dates by</label>
                <select id="filterDateBasis" name="date_basis" class="tom-select form-control mt-1">
                    <option value="order_date" @selected($filters['date_basis'] === 'order_date')>Order date</option>
                    <option value="delivery_date" @selected($filters['date_basis'] === 'delivery_date')>Delivery date</option>
                </select>
            </div>
            <div>
                <label for="filterSoStatus" class="form-label form-label--sm">Sales order status</label>
                <select id="filterSoStatus" name="so_status" class="tom-select form-control mt-1">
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
                <label for="filterPoStatus" class="form-label form-label--sm">Purchase order status</label>
                <select id="filterPoStatus" name="po_status" class="tom-select form-control mt-1">
                    <option value="approved" @selected($filters['po_status'] === 'approved')>Approved</option>
                    <option value="draft" @selected($filters['po_status'] === 'draft')>Draft</option>
                    <option value="all" @selected($filters['po_status'] === 'all')>All purchase order stages</option>
                </select>
            </div>
            <div>
                <label for="filterCustomer" class="form-label form-label--sm">Contact</label>
                <select id="filterCustomer" name="customer_id" class="tom-select form-control mt-1" data-searchable="true">
                    <option value="">All contacts</option>
                    @foreach ($filterOptions['customers'] as $contact)
                        <option value="{{ $contact->id }}" @selected($filters['customer_id'] === $contact->id)>{{ $contact->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filterFulfilment" class="form-label form-label--sm">How sales item is made</label>
                <select id="filterFulfilment" name="fulfilment_type" class="tom-select form-control mt-1">
                    <option value="">All types</option>
                    @foreach (['manufacturing', 'trading', 'outsourcing', 'service'] as $type)
                        <option value="{{ $type }}" @selected($filters['fulfilment_type'] === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filterSupply" class="form-label form-label--sm">Purchase type</label>
                <select id="filterSupply" name="supply_type" class="tom-select form-control mt-1">
                    <option value="">All types</option>
                    @foreach (['purchase', 'outsourcing', 'job_work', 'service'] as $type)
                        <option value="{{ $type }}" @selected($filters['supply_type'] === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filterValveModel" class="form-label form-label--sm">Valve model</label>
                <select id="filterValveModel" name="valve_model_id" class="tom-select form-control mt-1" data-searchable="true">
                    <option value="">All models</option>
                    @foreach ($filterOptions['valveModels'] as $model)
                        <option value="{{ $model->id }}" @selected($filters['valve_model_id'] === $model->id)>{{ $model->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filterMaterial" class="form-label form-label--sm">Material</label>
                <select id="filterMaterial" name="material_id" class="tom-select form-control mt-1" data-searchable="true">
                    <option value="">All materials</option>
                    @foreach ($filterOptions['materials'] as $material)
                        <option value="{{ $material->id }}" @selected($filters['material_id'] === $material->id)>{{ $material->code }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filterProject" class="form-label form-label--sm">Project</label>
                <input id="filterProject" name="project_reference" type="text" list="reportProjectRefs" value="{{ $filters['project_reference'] }}" placeholder="Type project name or number" class="form-control mt-1">
                <datalist id="reportProjectRefs">
                    @foreach ($filterOptions['projectReferences'] as $ref)
                        <option value="{{ $ref }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div>
                <label for="filterUser" class="form-label form-label--sm">Created by</label>
                <select id="filterUser" name="created_by_user_id" class="tom-select form-control mt-1" data-searchable="true">
                    <option value="">All users</option>
                    @foreach ($filterOptions['users'] as $member)
                        <option value="{{ $member->id }}" @selected($filters['created_by_user_id'] === $member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="app-dialog-footer">
            <button type="button" data-close-modal="advanced-filters-modal" class="btn btn-outline-neutral">Close</button>
            <button type="submit" formmethod="get" class="btn btn-primary btn-primary--solid">Apply filters</button>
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
<section class="kpi-strip kpi-strip--6 mt-6" aria-label="Order summary">
    <div>
        <p class="kpi-label">Approved sales</p>
        <p class="kpi-value">{{ $money($kpis['confirmed_sales_value']) }}</p>
        <p class="kpi-sub">{{ $kpis['confirmed_sales_count'] }} sales orders ({{ $kpis['open_confirmed_count'] }} open / {{ $kpis['fulfilled_sales_count'] }} sent)</p>
    </div>
    <div>
        <p class="kpi-label">Approved purchases</p>
        <p class="kpi-value">{{ $money($kpis['approved_purchase_value']) }}</p>
        <p class="kpi-sub">{{ $kpis['approved_purchase_count'] }} purchase orders</p>
    </div>
    <div>
        <p class="kpi-label">Late sales items</p>
        <p class="kpi-value {{ $kpis['overdue_sales_count'] > 0 ? 'kpi-value--danger' : '' }}">{{ number_format($kpis['overdue_sales_count']) }}</p>
        <p class="kpi-sub">Value {{ $money($kpis['overdue_sales_value']) }}</p>
    </div>
    <div>
        <p class="kpi-label">Late purchase items</p>
        <p class="kpi-value {{ $kpis['overdue_purchase_count'] > 0 ? 'kpi-value--warning' : '' }}">{{ number_format($kpis['overdue_purchase_count']) }}</p>
        <p class="kpi-sub">Value {{ $money($kpis['overdue_purchase_value']) }}</p>
    </div>
    <div>
        <p class="kpi-label">Draft orders waiting</p>
        <p class="kpi-value">{{ $kpis['draft_sales_count'] + $kpis['draft_purchase_count'] }}</p>
        <p class="kpi-sub">Sales {{ $kpis['draft_sales_count'] }} · Purchase {{ $kpis['draft_purchase_count'] }}</p>
    </div>
    <div>
        <p class="kpi-label">Orders waiting for purchase</p>
        <p class="kpi-value {{ $kpis['uncovered_so_count'] > 0 ? 'kpi-value--warning' : '' }}">{{ number_format($kpis['uncovered_so_count']) }}</p>
        <p class="kpi-sub">Value {{ $money($kpis['uncovered_so_value']) }}</p>
    </div>
</section>
@endif
