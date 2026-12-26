<x-layouts.dashboard :page-title="'Contacts'" :admin-mode="false" :tenant="$tenant" :user="$user">
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    <section class="app-datatable panel">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Contacts</h2>
                <p class="panel-subtitle">Customers, suppliers, and outsourcing partners.</p>
            </div>
            <div class="panel-toolbar">
                <label for="contactsSearch" class="sr-only">Search contacts</label>
                <input id="contactsSearch" type="search" placeholder="Search contacts" class="form-control form-control--search">
                <a href="{{ route('tenant.contacts.create') }}" class="btn btn-primary btn-pill">
                    <i data-lucide="plus" aria-hidden="true"></i>
                    Add contact
                </a>
            </div>
        </div>
        <div class="table-scroll">
            <table id="contactsTable" class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Primary person</th>
                        <th>Phone</th>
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
                const display = (value) => value || '—';
                const table = $('#contactsTable').DataTable({
                    serverSide: true,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    dom: 't<"dt-footer"ip>',
                    ajax: @json(route('tenant.contacts.data')),
                    columns: [
                        {
                            data: 'name',
                            render: function (value, type, row) {
                                if (type !== 'display') return value;
                                const link = document.createElement('a');
                                link.href = row.view_url;
                                link.className = 'table-name-link';
                                link.textContent = value;
                                return link.outerHTML;
                            }
                        },
                        { data: 'code', render: display },
                        { data: 'contact_name', render: display },
                        { data: 'phone', render: display },
                        { data: 'is_active', orderable: false },
                        { data: 'edit_url', orderable: false }
                    ],
                    createdRow: function (row, data) {
                        const status = row.querySelectorAll('td')[4];
                        status.innerHTML = '';
                        const badge = document.createElement('span');
                        badge.className = data.is_active ? 'badge badge-emerald' : 'badge badge-slate';
                        badge.textContent = data.is_active ? 'Active' : 'Inactive';
                        status.appendChild(badge);

                        const actions = row.querySelectorAll('td')[5];
                        actions.innerHTML = '';
                        for (const [label, href] of [['View', data.view_url], ['Edit', data.edit_url]]) {
                            const link = document.createElement('a');
                            link.className = 'table-action-link';
                            link.href = href;
                            link.textContent = label;
                            actions.appendChild(link);
                        }
                    }
                });

                let searchTimeout;
                $('#contactsSearch').on('input', function () {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => table.search(this.value).draw(), 300);
                });
            });
        </script>
    @endpush
</x-layouts.dashboard>
