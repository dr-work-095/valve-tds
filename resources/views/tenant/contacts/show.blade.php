@php
    $display = fn (mixed $value) => filled($value) ? $value : '—';
@endphp

<x-layouts.dashboard :page-title="$customer->name" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-6 flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/50 dark:text-emerald-300">
                <svg class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{-- Page Header --}}
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ $customer->name }}
                    </h1>
                    <span @class([
                        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold',
                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' => $customer->is_active,
                        'bg-slate-100 text-slate-600 dark:bg-slate-700/70 dark:text-slate-300' => ! $customer->is_active,
                    ])>
                        <span @class([
                            'h-1.5 w-1.5 rounded-full',
                            'bg-emerald-500' => $customer->is_active,
                            'bg-slate-400' => ! $customer->is_active,
                        ])></span>
                        {{ $customer->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <p class="mt-1 font-mono text-sm text-slate-500 dark:text-slate-400">
                    {{ $display($customer->code) }}
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-3">
                <a href="{{ route('tenant.contacts.edit', $customer) }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z" />
                        <path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z" />
                    </svg>
                    <span>Edit contact</span>
                </a>
            </div>
        </header>

        {{-- Primary Navigation Tabs --}}
        <div class="mt-6 border-b border-slate-200 dark:border-slate-700">
            <nav class="-mb-px flex gap-6 overflow-x-auto" role="tablist" aria-label="Customer sections">
                <button id="customer-details-tab" type="button" role="tab" aria-selected="true" aria-controls="customer-details-panel" data-customer-orders-tab="details" class="inline-flex shrink-0 items-center gap-2 border-b-2 border-blue-600 px-1 py-3 text-sm font-semibold text-blue-700 transition-colors dark:border-blue-400 dark:text-blue-300">
                    <span>Customer details</span>
                </button>
                <button id="customer-sales-orders-tab" type="button" role="tab" aria-selected="false" aria-controls="customer-sales-orders-panel" data-customer-orders-tab="sales" tabindex="-1" class="inline-flex shrink-0 items-center gap-2 border-b-2 border-transparent px-1 py-3 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Sales orders</span>
                    <span data-customer-orders-badge class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ number_format((int) $salesOrderMetrics->order_count) }}</span>
                </button>
                <button id="customer-purchase-orders-tab" type="button" role="tab" aria-selected="false" aria-controls="customer-purchase-orders-panel" data-customer-orders-tab="purchase" tabindex="-1" class="inline-flex shrink-0 items-center gap-2 border-b-2 border-transparent px-1 py-3 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Purchase orders</span>
                    <span data-customer-orders-badge class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ number_format((int) $purchaseOrderMetrics->order_count) }}</span>
                </button>
            </nav>
        </div>

        {{-- Tab 1: Customer Details & Metrics --}}
        <div id="customer-details-panel" role="tabpanel" aria-labelledby="customer-details-tab" data-customer-orders-panel="details" tabindex="0" class="py-6">
            {{-- Metrics Strip --}}
            <section class="grid grid-cols-2 gap-x-8 gap-y-6 border-b border-slate-200 pb-6 lg:grid-cols-4 dark:border-slate-700" aria-label="Order metrics">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Sales orders</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">
                        {{ number_format((int) $salesOrderMetrics->order_count) }}
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Sales order value</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">
                        {{ number_format((float) $salesOrderMetrics->order_total, 2) }}
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Purchase orders</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">
                        {{ number_format((int) $purchaseOrderMetrics->order_count) }}
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Purchase order value</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">
                        {{ number_format((float) $purchaseOrderMetrics->order_total, 2) }}
                    </p>
                </div>
            </section>

            {{-- Customer Information Sections --}}
            <div class="divide-y divide-slate-200 dark:divide-slate-700">
                <section class="py-6">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Business details</h2>
                    <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-5 text-sm sm:grid-cols-3">
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Contact code</dt>
                            <dd class="mt-1 font-mono font-medium text-slate-900 dark:text-white">{{ $display($customer->code) }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">GSTIN</dt>
                            <dd class="mt-1 font-mono font-medium text-slate-900 dark:text-white">{{ $display($customer->gstin) }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Status</dt>
                            <dd class="mt-1 font-medium text-slate-900 dark:text-white">{{ $customer->is_active ? 'Active' : 'Inactive' }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="py-6">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Contact information</h2>
                    <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-5 text-sm sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ([
                            'Primary person' => $customer->contact_name,
                            'Email' => $customer->email,
                            'Phone' => $customer->phone,
                            'Alternate phone' => $customer->alternate_phone,
                            'Website' => $customer->website,
                        ] as $label => $value)
                            <div>
                                <dt class="text-slate-500 dark:text-slate-400">{{ $label }}</dt>
                                <dd class="mt-1 break-words font-medium text-slate-900 dark:text-white">{{ $display($value) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                <section class="py-6">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Addresses</h2>
                    <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Billing address</dt>
                            <dd class="mt-1 whitespace-pre-line font-medium leading-relaxed text-slate-900 dark:text-white">{{ $display($customer->billing_address) }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Shipping / delivery address</dt>
                            <dd class="mt-1 whitespace-pre-line font-medium leading-relaxed text-slate-900 dark:text-white">{{ $display($customer->shipping_address) }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="pt-6">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Notes</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700 dark:text-slate-300">{{ $display($customer->notes) }}</p>
                </section>
            </div>
        </div>

        {{-- Tab 2: Sales Orders --}}
        <div id="customer-sales-orders-panel" role="tabpanel" aria-labelledby="customer-sales-orders-tab" data-customer-orders-panel="sales" tabindex="0" class="py-6" hidden>
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                <div class="overflow-x-auto">
                    <table id="customerSalesOrdersTable" class="w-full text-left text-sm">
                        <thead>
                            <tr>
                                <th>SO number</th>
                                <th>Customer</th>
                                <th>PO / reference</th>
                                <th>Order date</th>
                                <th class="text-right">Total</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Tab 3: Purchase Orders --}}
        <div id="customer-purchase-orders-panel" role="tabpanel" aria-labelledby="customer-purchase-orders-tab" data-customer-orders-panel="purchase" tabindex="0" class="py-6" hidden>
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                <div class="overflow-x-auto">
                    <table id="customerPurchaseOrdersTable" class="w-full text-left text-sm">
                        <thead>
                            <tr>
                                <th>PO number</th>
                                <th>Supplier</th>
                                <th>Order date</th>
                                <th class="text-right">Total</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
        <style>
            #customerSalesOrdersTable_wrapper table.dataTable,
            #customerPurchaseOrdersTable_wrapper table.dataTable {
                border-collapse: collapse;
                width: 100% !important;
                margin: 0 !important;
            }

            #customerSalesOrdersTable_wrapper table.dataTable thead th,
            #customerPurchaseOrdersTable_wrapper table.dataTable thead th {
                background-color: #f8fafc;
                border-bottom: 1px solid #e2e8f0;
                color: #64748b;
                font-size: 0.75rem;
                font-weight: 600;
                letter-spacing: 0.04em;
                padding: 0.75rem 1.25rem;
                text-transform: uppercase;
                white-space: nowrap;
            }

            #customerSalesOrdersTable_wrapper table.dataTable tbody td,
            #customerPurchaseOrdersTable_wrapper table.dataTable tbody td {
                border-bottom: 1px solid #f1f5f9;
                color: #334155;
                padding: 0.875rem 1.25rem;
                vertical-align: middle;
            }

            #customerSalesOrdersTable_wrapper table.dataTable tbody tr:last-child td,
            #customerPurchaseOrdersTable_wrapper table.dataTable tbody tr:last-child td {
                border-bottom: none;
            }

            #customerSalesOrdersTable_wrapper table.dataTable tbody tr:hover td,
            #customerPurchaseOrdersTable_wrapper table.dataTable tbody tr:hover td {
                background-color: #f8fafc;
            }

            #customerSalesOrdersTable_wrapper .dt-footer,
            #customerPurchaseOrdersTable_wrapper .dt-footer {
                align-items: center;
                background-color: #fcfcfd;
                border-top: 1px solid #f1f5f9;
                display: flex;
                flex-wrap: wrap;
                gap: 0.75rem;
                justify-content: space-between;
                padding: 0.875rem 1.25rem;
            }

            #customerSalesOrdersTable_wrapper .dt-info,
            #customerPurchaseOrdersTable_wrapper .dt-info {
                color: #64748b;
                font-size: 0.8125rem;
                padding: 0;
            }

            #customerSalesOrdersTable_wrapper .dt-paging .dt-paging-button,
            #customerPurchaseOrdersTable_wrapper .dt-paging .dt-paging-button {
                border: 1px solid transparent !important;
                border-radius: 0.5rem !important;
                color: #475569 !important;
                font-size: 0.8125rem;
                font-weight: 500;
                margin-left: 0.125rem;
                padding: 0.3rem 0.65rem !important;
            }

            #customerSalesOrdersTable_wrapper .dt-paging .dt-paging-button:hover:not(.disabled):not(.current),
            #customerPurchaseOrdersTable_wrapper .dt-paging .dt-paging-button:hover:not(.disabled):not(.current) {
                background: #f1f5f9 !important;
                color: #0f172a !important;
            }

            #customerSalesOrdersTable_wrapper .dt-paging .dt-paging-button.current,
            #customerPurchaseOrdersTable_wrapper .dt-paging .dt-paging-button.current {
                background: #eff6ff !important;
                border-color: #bfdbfe !important;
                color: #1d4ed8 !important;
                font-weight: 600;
            }

            .dark #customerSalesOrdersTable_wrapper table.dataTable thead th,
            .dark #customerPurchaseOrdersTable_wrapper table.dataTable thead th {
                background-color: rgba(15, 23, 42, 0.45);
                border-bottom-color: #334155;
                color: #94a3b8;
            }

            .dark #customerSalesOrdersTable_wrapper table.dataTable tbody td,
            .dark #customerPurchaseOrdersTable_wrapper table.dataTable tbody td {
                border-bottom-color: rgba(51, 65, 85, 0.6);
                color: #e2e8f0;
            }

            .dark #customerSalesOrdersTable_wrapper table.dataTable tbody tr:hover td,
            .dark #customerPurchaseOrdersTable_wrapper table.dataTable tbody tr:hover td {
                background-color: rgba(51, 65, 85, 0.35);
            }

            .dark #customerSalesOrdersTable_wrapper .dt-footer,
            .dark #customerPurchaseOrdersTable_wrapper .dt-footer {
                background-color: rgba(15, 23, 42, 0.25);
                border-top-color: #334155;
            }

            .dark #customerSalesOrdersTable_wrapper .dt-info,
            .dark #customerPurchaseOrdersTable_wrapper .dt-info {
                color: #94a3b8;
            }

            .dark #customerSalesOrdersTable_wrapper .dt-paging .dt-paging-button,
            .dark #customerPurchaseOrdersTable_wrapper .dt-paging .dt-paging-button {
                color: #cbd5e1 !important;
            }

            .dark #customerSalesOrdersTable_wrapper .dt-paging .dt-paging-button.current,
            .dark #customerPurchaseOrdersTable_wrapper .dt-paging .dt-paging-button.current {
                background: rgba(30, 58, 138, 0.45) !important;
                border-color: rgba(59, 130, 246, 0.4) !important;
                color: #93c5fd !important;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
        <script>
            $(function () {
                const money = new Intl.NumberFormat('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                });
                const escapeHtml = (value) => String(value ?? '—').replace(/[&<>"']/g, (character) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;',
                })[character]);
                const renderText = (value, type) => type === 'display'
                    ? escapeHtml(value || '—')
                    : value;
                let salesOrdersTable;
                let purchaseOrdersTable;

                const statusStyles = {
                    approved: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-500/30',
                    completed: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-500/30',
                    confirmed: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-500/30',
                    draft: 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-700 dark:text-slate-200 dark:ring-slate-500/30',
                    pending: 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-500/30',
                    cancelled: 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-500/30',
                    rejected: 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-500/30',
                };

                const setStatusBadge = (row, index, status) => {
                    const cell = row.cells[index];
                    const badge = document.createElement('span');
                    const normalized = String(status ?? '').trim().toLowerCase();
                    const tone = statusStyles[normalized] || statusStyles.draft;
                    badge.className = `inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${tone}`;
                    badge.textContent = status;
                    cell.replaceChildren(badge);
                };
                const setViewAction = (row, index, url) => {
                    const link = document.createElement('a');
                    link.className = 'inline-flex items-center rounded-lg px-2.5 py-1.5 text-xs font-semibold text-blue-700 transition-colors hover:bg-blue-50 hover:text-blue-800 dark:text-blue-300 dark:hover:bg-slate-700';
                    link.href = url;
                    link.textContent = 'View';
                    row.cells[index].replaceChildren(link);
                };

                const initializeSalesOrdersTable = () => {
                    if (salesOrdersTable) {
                        return;
                    }

                    salesOrdersTable = $('#customerSalesOrdersTable').DataTable({
                        serverSide: true,
                        processing: true,
                        pageLength: 10,
                        lengthMenu: [10, 25, 50, 100],
                        dom: 't<"dt-footer"ip>',
                        ajax: @json(route('tenant.contacts.sales-orders.data', $customer)),
                        order: [[3, 'desc']],
                        columns: [
                            { data: 'order_number', render: renderText, className: 'font-medium text-slate-900 dark:text-white whitespace-nowrap' },
                            { data: 'customer_name', render: renderText },
                            { data: 'customer_po_number', render: renderText },
                            { data: 'order_date', render: renderText, className: 'whitespace-nowrap text-slate-500 dark:text-slate-400' },
                            { data: 'grand_total', render: (value) => money.format(value || 0), className: 'text-right font-medium tabular-nums whitespace-nowrap' },
                            { data: 'status', render: renderText },
                            { data: 'view_url', orderable: false, searchable: false, className: 'text-right whitespace-nowrap' },
                        ],
                        createdRow: function (row, data) {
                            setStatusBadge(row, 5, data.status);
                            setViewAction(row, 6, data.view_url);
                        },
                        language: {
                            emptyTable: 'No sales orders found for this contact.',
                        },
                    });
                };

                const initializePurchaseOrdersTable = () => {
                    if (purchaseOrdersTable) {
                        return;
                    }

                    purchaseOrdersTable = $('#customerPurchaseOrdersTable').DataTable({
                        serverSide: true,
                        processing: true,
                        pageLength: 10,
                        lengthMenu: [10, 25, 50, 100],
                        dom: 't<"dt-footer"ip>',
                        ajax: @json(route('tenant.contacts.purchase-orders.data', $customer)),
                        order: [[2, 'desc']],
                        columns: [
                            { data: 'order_number', render: renderText, className: 'font-medium text-slate-900 dark:text-white whitespace-nowrap' },
                            { data: 'supplier_name', render: renderText },
                            { data: 'order_date', render: renderText, className: 'whitespace-nowrap text-slate-500 dark:text-slate-400' },
                            { data: 'grand_total', render: (value) => money.format(value || 0), className: 'text-right font-medium tabular-nums whitespace-nowrap' },
                            { data: 'status', render: renderText },
                            { data: 'view_url', orderable: false, searchable: false, className: 'text-right whitespace-nowrap' },
                        ],
                        createdRow: function (row, data) {
                            setStatusBadge(row, 4, data.status);
                            setViewAction(row, 5, data.view_url);
                        },
                        language: {
                            emptyTable: 'No purchase orders found for this contact.',
                        },
                    });
                };

                const tabs = [...document.querySelectorAll('[data-customer-orders-tab]')];
                const panels = [...document.querySelectorAll('[data-customer-orders-panel]')];
                const activateTab = (name) => {
                    tabs.forEach((tab) => {
                        const selected = tab.dataset.customerOrdersTab === name;
                        tab.setAttribute('aria-selected', String(selected));
                        tab.tabIndex = selected ? 0 : -1;
                        tab.classList.toggle('border-blue-600', selected);
                        tab.classList.toggle('text-blue-700', selected);
                        tab.classList.toggle('dark:border-blue-400', selected);
                        tab.classList.toggle('dark:text-blue-300', selected);
                        tab.classList.toggle('border-transparent', !selected);
                        tab.classList.toggle('text-slate-500', !selected);
                        tab.classList.toggle('dark:text-slate-400', !selected);

                        const badge = tab.querySelector('[data-customer-orders-badge]');
                        if (badge) {
                            badge.classList.toggle('bg-blue-50', selected);
                            badge.classList.toggle('text-blue-700', selected);
                            badge.classList.toggle('dark:bg-blue-900/40', selected);
                            badge.classList.toggle('dark:text-blue-300', selected);
                            badge.classList.toggle('bg-slate-100', !selected);
                            badge.classList.toggle('text-slate-600', !selected);
                            badge.classList.toggle('dark:bg-slate-700', !selected);
                            badge.classList.toggle('dark:text-slate-300', !selected);
                        }
                    });
                    panels.forEach((panel) => {
                        panel.hidden = panel.dataset.customerOrdersPanel !== name;
                    });

                    if (name === 'sales') {
                        initializeSalesOrdersTable();
                    } else if (name === 'purchase') {
                        initializePurchaseOrdersTable();
                    }
                };

                tabs.forEach((tab, index) => {
                    tab.addEventListener('click', () => activateTab(tab.dataset.customerOrdersTab));
                    tab.addEventListener('keydown', (event) => {
                        if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) {
                            return;
                        }

                        event.preventDefault();
                        const direction = event.key === 'ArrowRight' ? 1 : -1;
                        const nextIndex = (index + direction + tabs.length) % tabs.length;
                        tabs[nextIndex].focus();
                        tabs[nextIndex].click();
                    });
                });
            });
        </script>
    @endpush
</x-layouts.dashboard>
