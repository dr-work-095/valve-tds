<x-layouts.dashboard :page-title="'Purchase orders'" :admin-mode="false" :tenant="$tenant" :user="$user">
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    <section class="app-datatable panel">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Purchase orders</h2>
                <p class="panel-subtitle">Purchases and outsourcing orders.</p>
            </div>
            <div class="panel-toolbar">
                <label for="purchaseOrdersStatusFilter" class="sr-only">Filter by status</label>
                <select id="purchaseOrdersStatusFilter" class="tom-select form-control form-control--search">
                    <option value="">All statuses</option>
                    <option value="draft">Draft</option>
                    <option value="approved">Approved</option>
                </select>
                <input id="purchaseOrdersSearch" type="search" placeholder="Search purchase orders" aria-label="Search purchase orders" class="form-control form-control--search">
                <a href="{{ route('tenant.purchase-orders.create') }}" class="btn btn-primary btn-pill">
                    <i data-lucide="plus" aria-hidden="true"></i>
                    New purchase order
                </a>
            </div>
        </div>
        <div class="table-scroll">
            <table id="purchaseOrdersTable" class="data-table">
                <thead>
                    <tr>
                        <th>PO number</th>
                        <th>Supplier</th>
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
                const icon = name => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">${({eye:'<path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/>','file-text':'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',pencil:'<path d="m18.5 3.5 2 2L8 18l-4 1 1-4Z"/>','file-plus':'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M12 12v6M9 15h6"/>'})[name]}</svg>`;
                const money = new Intl.NumberFormat('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                const table = $('#purchaseOrdersTable').DataTable({
                    serverSide: true,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    dom: 't<"dt-footer"ip>',
                    ajax: {
                        url: @json(route('tenant.purchase-orders.data')),
                        data: function (d) {
                            d.status = $('#purchaseOrdersStatusFilter').val();
                        }
                    },
                    order: [[2, 'desc']],
                    columns: [
                        { data: 'order_number' },
                        { data: 'supplier_name' },
                        { data: 'order_date' },
                        { data: 'grand_total', className: 'text-right tabular-nums', render: v => money.format(v || 0) },
                        { data: 'status' },
                        { data: 'view_url', orderable: false }
                    ],
                    createdRow(row, data) {
                        const links = [
                            ['View purchase order', data.view_url, 'eye', 'btn-icon--blue'],
                            ['View PDF', data.pdf_url, 'file-text', 'btn-icon--red'],
                        ];
                        if (data.is_editable) links.push(['Edit purchase order', data.edit_url, 'pencil', 'btn-icon--amber']);
                        const actions = row.querySelectorAll('td')[5];
                        actions.innerHTML = '';
                        links.forEach(([label, href, name, color]) => {
                            const a = document.createElement('a');
                            a.className = `btn-icon ${color}`;
                            a.href = href;
                            a.title = label;
                            a.ariaLabel = label;
                            a.innerHTML = icon(name);
                            if (label === 'View PDF') {
                                a.target = '_blank';
                                a.rel = 'noopener';
                            }
                            actions.appendChild(a);
                        });
                        const conversion = document.createElement('form');
                        conversion.method = 'POST';
                        conversion.action = data.convert_to_sales_order_url;
                        conversion.className = 'inline-flex';
                        conversion.innerHTML = `<input type="hidden" name="_token" value="${@json(csrf_token())}"><button type="submit" class="btn-icon btn-icon--green" title="Create sales order" aria-label="Create sales order">${icon('file-plus')}</button>`;
                        actions.appendChild(conversion);
                    }
                });
                let timeout;
                $('#purchaseOrdersSearch').on('input', function () {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => table.search(this.value).draw(), 300);
                });
                $('#purchaseOrdersStatusFilter').on('change', function () {
                    table.draw();
                });
            });
        </script>
    @endpush
</x-layouts.dashboard>
