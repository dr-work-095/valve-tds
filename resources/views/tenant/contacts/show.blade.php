@php
    $display = fn (mixed $value) => filled($value) ? $value : '—';
@endphp

<x-layouts.dashboard :page-title="$customer->name" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="p-4 sm:p-6 lg:p-8">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="mt-3 text-2xl font-semibold text-slate-900">{{ $customer->name }}</h1>
                <div class="mt-2 flex items-center gap-3">
                    <p class="text-sm text-slate-500">{{ $display($customer->code) }}</p>
                    <span @class([
                        'inline-flex rounded-full px-2.5 py-1 text-sm font-semibold',
                        'bg-emerald-50 text-emerald-700' => $customer->is_active,
                        'bg-slate-100 text-slate-600' => ! $customer->is_active,
                    ])>{{ $customer->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('tenant.contacts.edit', $customer) }}" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white">
                    Edit contact
                </a>
            </div>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Sales orders</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 dark:text-white">{{ number_format((int) $salesOrderMetrics->order_count) }}</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Sales order value</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 dark:text-white">{{ number_format((float) $salesOrderMetrics->order_total, 2) }}</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Purchase orders</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 dark:text-white">{{ number_format((int) $purchaseOrderMetrics->order_count) }}</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Purchase order value</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 dark:text-white">{{ number_format((float) $purchaseOrderMetrics->order_total, 2) }}</p>
            </article>
        </div>

        <section class="mt-8 overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
            <div class="border-b border-slate-100 px-5 pt-4 dark:border-slate-700">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Order history</h2>
                <div class="mt-3 flex gap-6" role="tablist" aria-label="Customer order type">
                    <button id="customer-sales-orders-tab" type="button" role="tab" aria-selected="true" aria-controls="customer-sales-orders-panel" data-customer-orders-tab="sales" class="border-b-2 border-blue-600 px-1 pb-3 text-sm font-semibold text-blue-700 dark:border-blue-400 dark:text-blue-300">
                        Sales orders <span class="ml-1 rounded-full bg-blue-50 px-2 py-0.5 text-xs dark:bg-blue-900/40">{{ number_format((int) $salesOrderMetrics->order_count) }}</span>
                    </button>
                    <button id="customer-purchase-orders-tab" type="button" role="tab" aria-selected="false" aria-controls="customer-purchase-orders-panel" data-customer-orders-tab="purchase" tabindex="-1" class="border-b-2 border-transparent px-1 pb-3 text-sm font-semibold text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                        Purchase orders <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs dark:bg-slate-700">{{ number_format((int) $purchaseOrderMetrics->order_count) }}</span>
                    </button>
                </div>
            </div>

            <div id="customer-sales-orders-panel" role="tabpanel" aria-labelledby="customer-sales-orders-tab" data-customer-orders-panel="sales" tabindex="0">
                <div class="overflow-x-auto">
                    <table id="customerSalesOrdersTable" class="w-full text-left text-sm">
                        <thead>
                            <tr>
                                <th class="px-6">SO number</th>
                                <th class="px-6">Customer</th>
                                <th class="px-6">PO / reference</th>
                                <th class="px-6">Order date</th>
                                <th class="px-6">Total</th>
                                <th class="px-6">Status</th>
                                <th class="px-6">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div id="customer-purchase-orders-panel" role="tabpanel" aria-labelledby="customer-purchase-orders-tab" data-customer-orders-panel="purchase" tabindex="0" hidden>
                <div class="overflow-x-auto">
                    <table id="customerPurchaseOrdersTable" class="w-full text-left text-sm">
                        <thead>
                            <tr>
                                <th class="px-6">PO number</th>
                                <th class="px-6">Supplier</th>
                                <th class="px-6">Order date</th>
                                <th class="px-6">Total</th>
                                <th class="px-6">Status</th>
                                <th class="px-6">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </section>

        <div class="mt-8 max-w-5xl">
            <section class="border-b border-slate-100 py-5 dark:border-slate-700">
                <h2 class="text-base font-semibold text-slate-900">Business details</h2>
                <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div class="border-b border-slate-100 py-2">
                        <dt class="text-slate-500">Contact code</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $display($customer->code) }}</dd>
                    </div>
                    <div class="border-b border-slate-100 py-2">
                        <dt class="text-slate-500">GSTIN</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $display($customer->gstin) }}</dd>
                    </div>
                    <div class="border-b border-slate-100 py-2">
                        <dt class="text-slate-500">Status</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $customer->is_active ? 'Active' : 'Inactive' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="border-b border-slate-100 py-5 dark:border-slate-700">
                <h2 class="text-base font-semibold text-slate-900">Contact information</h2>
                <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        'Primary person' => $customer->contact_name,
                        'Email' => $customer->email,
                        'Phone' => $customer->phone,
                        'Alternate phone' => $customer->alternate_phone,
                        'Website' => $customer->website,
                    ] as $label => $value)
                        <div class="border-b border-slate-100 py-2">
                            <dt class="text-slate-500">{{ $label }}</dt>
                            <dd class="mt-1 break-words font-medium text-slate-900">{{ $display($value) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="border-b border-slate-100 py-5 dark:border-slate-700">
                <h2 class="text-base font-semibold text-slate-900">Addresses</h2>
                <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                    <div class="border-b border-slate-100 py-2">
                        <dt class="text-slate-500">Billing address</dt>
                        <dd class="mt-1 whitespace-pre-line font-medium text-slate-900">{{ $display($customer->billing_address) }}</dd>
                    </div>
                    <div class="border-b border-slate-100 py-2">
                        <dt class="text-slate-500">Shipping / delivery address</dt>
                        <dd class="mt-1 whitespace-pre-line font-medium text-slate-900">{{ $display($customer->shipping_address) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="py-5">
                <h2 class="text-base font-semibold text-slate-900">Notes</h2>
                <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $display($customer->notes) }}</p>
            </section>
        </div>
    </div>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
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

                const setStatusBadge = (row, index, status) => {
                    const cell = row.cells[index];
                    const badge = document.createElement('span');
                    badge.className = 'inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-200';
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
                            { data: 'order_number', render: renderText },
                            { data: 'customer_name', render: renderText },
                            { data: 'customer_po_number', render: renderText },
                            { data: 'order_date', render: renderText },
                            { data: 'grand_total', render: (value) => money.format(value || 0) },
                            { data: 'status', render: renderText },
                            { data: 'view_url', orderable: false, searchable: false },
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
                            { data: 'order_number', render: renderText },
                            { data: 'supplier_name', render: renderText },
                            { data: 'order_date', render: renderText },
                            { data: 'grand_total', render: (value) => money.format(value || 0) },
                            { data: 'status', render: renderText },
                            { data: 'view_url', orderable: false, searchable: false },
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
                    });
                    panels.forEach((panel) => {
                        panel.hidden = panel.dataset.customerOrdersPanel !== name;
                    });

                    if (name === 'sales') {
                        initializeSalesOrdersTable();
                    } else {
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

                initializeSalesOrdersTable();
            });
        </script>
    @endpush
</x-layouts.dashboard>
