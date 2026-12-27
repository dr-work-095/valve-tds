@php
    $display = fn (mixed $value) => filled($value) ? $value : '—';
@endphp

<x-layouts.dashboard :page-title="$customer->name" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        @if (session('status'))
            <div class="alert alert-success alert--flex">
                <svg class="alert-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <header class="page-header page-header--stack">
            <div>
                <div class="page-title-row">
                    <h1 class="page-title">{{ $customer->name }}</h1>
                    <span @class(['badge', 'badge-emerald' => $customer->is_active, 'badge-slate' => ! $customer->is_active])>
                        <span @class(['badge-dot', 'badge-dot--active' => $customer->is_active])></span>
                        {{ $customer->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <p class="page-subtitle font-mono">{{ $display($customer->code) }}</p>
            </div>

            <div>
                <a href="{{ route('tenant.contacts.edit', $customer) }}" class="btn btn-primary btn-primary--solid">
                    <svg style="width:1rem;height:1rem" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z" />
                        <path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z" />
                    </svg>
                    <span>Edit contact</span>
                </a>
            </div>
        </header>

        <div class="tabs-bar">
            <nav class="tabs-list" role="tablist" aria-label="Customer sections">
                <button id="customer-details-tab" type="button" role="tab" aria-selected="true" aria-controls="customer-details-panel" data-customer-orders-tab="details" class="tab-btn is-active">
                    <span>Customer details</span>
                </button>
                <button id="customer-sales-orders-tab" type="button" role="tab" aria-selected="false" aria-controls="customer-sales-orders-panel" data-customer-orders-tab="sales" tabindex="-1" class="tab-btn">
                    <span>Sales orders</span>
                    <span data-customer-orders-badge class="tab-count">{{ number_format((int) $salesOrderMetrics->order_count) }}</span>
                </button>
                <button id="customer-purchase-orders-tab" type="button" role="tab" aria-selected="false" aria-controls="customer-purchase-orders-panel" data-customer-orders-tab="purchase" tabindex="-1" class="tab-btn">
                    <span>Purchase orders</span>
                    <span data-customer-orders-badge class="tab-count">{{ number_format((int) $purchaseOrderMetrics->order_count) }}</span>
                </button>
            </nav>
        </div>

        <div id="customer-details-panel" role="tabpanel" aria-labelledby="customer-details-tab" data-customer-orders-panel="details" tabindex="0" class="tab-panel panel panel-body">
            <section class="kpi-strip kpi-strip--4" aria-label="Order metrics">
                <div>
                    <p class="kpi-label">Sales orders</p>
                    <p class="kpi-value">{{ number_format((int) $salesOrderMetrics->order_count) }}</p>
                </div>
                <div>
                    <p class="kpi-label">Sales order value</p>
                    <p class="kpi-value">{{ number_format((float) $salesOrderMetrics->order_total, 2) }}</p>
                </div>
                <div>
                    <p class="kpi-label">Purchase orders</p>
                    <p class="kpi-value">{{ number_format((int) $purchaseOrderMetrics->order_count) }}</p>
                </div>
                <div>
                    <p class="kpi-label">Purchase order value</p>
                    <p class="kpi-value">{{ number_format((float) $purchaseOrderMetrics->order_total, 2) }}</p>
                </div>
            </section>

            <div class="section-stack">
                <section>
                    <h2 class="section-heading--sm">Business details</h2>
                    <dl class="meta-grid meta-grid--4 mt-4">
                        <div>
                            <dt class="meta-label">Contact code</dt>
                            <dd class="meta-value font-mono">{{ $display($customer->code) }}</dd>
                        </div>
                        <div>
                            <dt class="meta-label">GSTIN</dt>
                            <dd class="meta-value font-mono">{{ $display($customer->gstin) }}</dd>
                        </div>
                        <div>
                            <dt class="meta-label">State</dt>
                            <dd class="meta-value">{{ $display(\App\Support\IndianGstHelper::formatStateLabel($customer->state_code, $customer->state_name)) }}</dd>
                        </div>
                        <div>
                            <dt class="meta-label">Status</dt>
                            <dd class="meta-value">{{ $customer->is_active ? 'Active' : 'Inactive' }}</dd>
                        </div>
                    </dl>
                </section>

                <section>
                    <h2 class="section-heading--sm">Contact information</h2>
                    <dl class="meta-grid meta-grid--3 mt-4">
                        @foreach ([
                            'Primary person' => $customer->contact_name,
                            'Email' => $customer->email,
                            'Phone' => $customer->phone,
                            'Alternate phone' => $customer->alternate_phone,
                            'Website' => $customer->website,
                        ] as $label => $value)
                            <div>
                                <dt class="meta-label">{{ $label }}</dt>
                                <dd class="meta-value wrap-anywhere">{{ $display($value) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                <section>
                    <h2 class="section-heading--sm">Addresses</h2>
                    <dl class="meta-grid mt-4">
                        <div>
                            <dt class="meta-label">Billing address</dt>
                            <dd class="meta-value whitespace-pre-line">{{ $display($customer->billing_address) }}</dd>
                        </div>
                        <div>
                            <dt class="meta-label">Shipping / delivery address</dt>
                            <dd class="meta-value whitespace-pre-line">{{ $display($customer->shipping_address) }}</dd>
                        </div>
                    </dl>
                </section>

                <section>
                    <h2 class="section-heading--sm">Notes</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-muted">{{ $display($customer->notes) }}</p>
                </section>
            </div>
        </div>

        <div id="customer-sales-orders-panel" role="tabpanel" aria-labelledby="customer-sales-orders-tab" data-customer-orders-panel="sales" tabindex="0" class="tab-panel" hidden>
            <section class="app-datatable panel">
                <div class="table-scroll">
                    <table id="customerSalesOrdersTable" class="data-table">
                        <thead>
                            <tr>
                                <th>SO number</th>
                                <th>Customer</th>
                                <th>PO / reference</th>
                                <th>Order date</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </section>
        </div>

        <div id="customer-purchase-orders-panel" role="tabpanel" aria-labelledby="customer-purchase-orders-tab" data-customer-orders-panel="purchase" tabindex="0" class="tab-panel" hidden>
            <section class="app-datatable panel">
                <div class="table-scroll">
                    <table id="customerPurchaseOrdersTable" class="data-table">
                        <thead>
                            <tr>
                                <th>PO number</th>
                                <th>Supplier</th>
                                <th>Order date</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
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

                const setStatusBadge = (row, index, status, classes) => {
                    const cell = row.cells[index];
                    const badge = document.createElement('span');
                    badge.className = classes || 'badge badge-slate';
                    badge.textContent = status;
                    cell.replaceChildren(badge);
                };
                const setViewAction = (row, index, url) => {
                    const link = document.createElement('a');
                    link.className = 'table-action-link';
                    link.href = url;
                    link.textContent = 'View';
                    row.cells[index].replaceChildren(link);
                };

                const initializeSalesOrdersTable = () => {
                    if (salesOrdersTable) return;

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
                            setStatusBadge(row, 5, data.status, data.status_badge_classes);
                            setViewAction(row, 6, data.view_url);
                        },
                        language: {
                            emptyTable: 'No sales orders found for this contact.',
                        },
                    });
                };

                const initializePurchaseOrdersTable = () => {
                    if (purchaseOrdersTable) return;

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
                        tab.classList.toggle('is-active', selected);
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
                        if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;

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
