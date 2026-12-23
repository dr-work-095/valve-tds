<x-layouts.dashboard :page-title="'Sales orders'" :admin-mode="false" :tenant="$tenant" :user="$user">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <section class="app-datatable overflow-hidden dark:bg-slate-800">
        <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 dark:border-slate-700/60">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Sales orders</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Track customer orders and line items.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <label for="salesOrdersStatusFilter" class="sr-only">Filter by status</label>
                <select id="salesOrdersStatusFilter" class="tom-select rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 outline-none focus:border-blue-500 focus:bg-white dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                    <option value="">All statuses</option>
                    <option value="open_confirmed">Open confirmed</option>
                    <option value="fulfilled">Fulfilled</option>
                    @foreach (\App\Enums\SalesOrderStatus::cases() as $statusOption)
                        <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
                <input id="salesOrdersSearch" type="search" placeholder="Search sales orders" aria-label="Search sales orders" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:bg-white sm:w-64 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100">
                <a href="{{ route('tenant.sales-orders.create') }}" class="inline-flex shrink-0 items-center rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-md shadow-blue-500/20 hover:bg-blue-700">
                    <i data-lucide="plus" class="mr-2 h-4 w-4" aria-hidden="true"></i>
                    New sales order
                </a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table id="salesOrdersTable" class="w-full text-left text-sm">
                <thead>
                    <tr>
                        <th class="px-6">SO number</th>
                        <th class="px-6">Customer</th>
                        <th class="px-6">PO / reference</th>
                        <th class="px-6">Order date</th>
                        <th class="px-6">Total</th>
                        <th class="px-6">Status</th>
                        <th class="px-6">Actions</th>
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
                    return `<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths[name]}</svg>`;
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
                        { data: 'grand_total', render: value => money.format(value || 0) },
                        { data: 'status' },
                        { data: 'view_url', orderable: false }
                    ],
                    createdRow: function (row, data) {
                        const status = row.querySelectorAll('td')[5];
                        status.innerHTML = '';
                        const badge = document.createElement('span');
                        badge.className = 'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ' + (data.status_badge_classes || 'bg-slate-100 text-slate-600');
                        badge.textContent = data.status;
                        status.appendChild(badge);

                        const actions = row.querySelectorAll('td')[6];
                        actions.innerHTML = '';
                        const links = [
                            ['View sales order', data.view_url, 'eye', 'text-blue-600 hover:bg-blue-50'],
                            ['View PDF', data.pdf_url, 'file-text', 'text-red-600 hover:bg-red-50'],
                        ];
                        if (data.is_editable) links.push(['Edit sales order', data.edit_url, 'pencil', 'text-amber-600 hover:bg-amber-50']);
                        links.forEach(([label, href, iconName, color]) => {
                            const link = document.createElement('a');
                            link.className = `inline-flex h-8 w-8 items-center justify-center rounded-lg ${color}`;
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
                                <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-50" title="Create purchase order" aria-label="Create purchase order">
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
