<x-layouts.dashboard :page-title="'Sales orders'" :admin-mode="false" :tenant="$tenant" :user="$user">
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <ul class="alert-list">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <section class="app-datatable panel">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Sales orders</h2>
                <p class="panel-subtitle">Track customer orders and line items.</p>
            </div>
            <div class="panel-toolbar">
                <label for="salesOrdersStatusFilter" class="sr-only">Filter by status</label>
                <select id="salesOrdersStatusFilter" class="tom-select form-control form-control--search">
                    <option value="">All statuses</option>
                    <option value="open_confirmed">Open confirmed</option>
                    <option value="fulfilled">Fulfilled</option>
                    @foreach (\App\Enums\SalesOrderStatus::cases() as $statusOption)
                        <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
                <input id="salesOrdersSearch" type="search" placeholder="Search sales orders" aria-label="Search sales orders" class="form-control form-control--search">
                <a href="{{ route('tenant.sales-orders.create') }}" class="btn btn-primary btn-pill">
                    <i data-lucide="plus" aria-hidden="true"></i>
                    New sales order
                </a>
            </div>
        </div>
        <div class="table-scroll">
            <table id="salesOrdersTable" class="data-table">
                <thead>
                    <tr>
                        <th>SO number</th>
                        <th>Customer</th>
                        <th>PO / reference</th>
                        <th>Order date</th>
                        <th class="text-right">Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </section>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
    @endpush
    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
        <script>
            $(function () {
                const money = new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const iconMarkup = (name) => {
                    const paths = {
                        eye: '<path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/>',
                        'file-text': '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
                        pencil: '<path d="m18.5 3.5 2 2L8 18l-4 1 1-4Z"/><path d="m13.5 6.5 4 4"/>',
                        'shopping-cart': '<circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M3 4h2l2.4 10.5a2 2 0 0 0 2 1.5h7.8a2 2 0 0 0 2-1.6L21 7H6"/>',
                    };
                    return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths[name]}</svg>`;
                };
                const table = $('#salesOrdersTable').DataTable({
                    serverSide: true,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    dom: 't<"dt-footer"ip>',
                    ajax: {
                        url: @json(route('tenant.sales-orders.data')),
                        data: function (d) {
                            d.status = $('#salesOrdersStatusFilter').val();
                        }
                    },
                    order: [[3, 'desc']],
                    columns: [
                        { data: 'order_number' },
                        { data: 'customer_name' },
                        { data: 'customer_po_number', render: value => value || '—' },
                        { data: 'order_date' },
                        { data: 'grand_total', className: 'text-right tabular-nums', render: value => money.format(value || 0) },
                        { data: 'status' },
                        { data: 'view_url', orderable: false }
                    ],
                    createdRow: function (row, data) {
                        const status = row.querySelectorAll('td')[5];
                        status.innerHTML = '';
                        const badge = document.createElement('span');
                        badge.className = data.status_badge_classes || 'badge badge-slate';
                        badge.textContent = data.status;
                        status.appendChild(badge);

                        const actions = row.querySelectorAll('td')[6];
                        actions.innerHTML = '';
                        const links = [
                            ['View sales order', data.view_url, 'eye', 'btn-icon--blue'],
                            ['View PDF', data.pdf_url, 'file-text', 'btn-icon--red'],
                        ];
                        if (data.is_editable) links.push(['Edit sales order', data.edit_url, 'pencil', 'btn-icon--amber']);
                        links.forEach(([label, href, iconName, color]) => {
                            const link = document.createElement('a');
                            link.className = `btn-icon ${color}`;
                            link.href = href;
                            link.title = label;
                            link.setAttribute('aria-label', label);
                            link.innerHTML = iconMarkup(iconName);
                            if (label === 'View PDF') {
                                link.target = '_blank';
                                link.rel = 'noopener';
                            }
                            actions.appendChild(link);
                        });
                        if (data.can_create_purchase_order) {
                            const conversion = document.createElement('form');
                            conversion.method = 'POST';
                            conversion.action = data.convert_to_purchase_order_url;
                            conversion.className = 'inline-flex';
                            conversion.innerHTML = `
                                <input type="hidden" name="_token" value="${@json(csrf_token())}">
                                <button type="submit" class="btn-icon btn-icon--green" title="Create purchase order" aria-label="Create purchase order">
                                    ${iconMarkup('shopping-cart')}
                                </button>`;
                            actions.appendChild(conversion);
                        }
                    }
                });
                let timeout;
                $('#salesOrdersSearch').on('input', function () {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => table.search(this.value).draw(), 300);
                });
                $('#salesOrdersStatusFilter').on('change', function () {
                    table.draw();
                });
            });
        </script>
    @endpush
</x-layouts.dashboard>
