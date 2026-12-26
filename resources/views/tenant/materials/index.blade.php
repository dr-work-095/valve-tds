<x-layouts.dashboard :page-title="'Materials'" :admin-mode="false" :tenant="$tenant" :user="$user">
    @if (session('status'))
        <div class="alert alert-success mb-4">{{ session('status') }}</div>
    @endif
    <section class="app-datatable panel">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Materials</h2>
                <p class="panel-subtitle">Manage reusable valve material records.</p>
            </div>
            <div class="panel-toolbar">
                <label for="materialsSearch" class="sr-only">Search materials</label>
                <input id="materialsSearch" type="search" placeholder="Search materials" class="form-control form-control--search">
                <a href="{{ route('tenant.materials.create') }}" class="btn btn-primary btn-pill">
                    <i data-lucide="plus" aria-hidden="true"></i>
                    Add material
                </a>
            </div>
        </div>
        <div class="table-scroll">
            <table id="materialsTable" class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>HSN / SAC</th>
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
            $(function() {
                const table = $('#materialsTable').DataTable({
                    serverSide: true,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    dom: 't<"dt-footer"ip>',
                    ajax: @json(route('tenant.materials.data')),
                    columns: [{
                            data: 'code'
                        }, {
                            data: 'name'
                        }, {
                            data: 'category'
                        }, {
                            data: 'unit',
                            render: data => data ?? '-'
                        }, {
                            data: 'hsn_code',
                            render: data => data ?? '-'
                        },
                        {
                            data: 'is_active',
                            orderable: false
                        },
                        {
                            data: 'edit_url',
                            orderable: false
                        }
                    ],
                    createdRow: function(row, data) {
                        const status = row.querySelectorAll('td')[5];
                        status.innerHTML = '';
                        const badge = document.createElement('span');
                        badge.className = data.is_active ? 'badge badge-emerald' : 'badge badge-slate';
                        badge.textContent = data.is_active ? 'Active' : 'Inactive';
                        status.appendChild(badge);

                        const action = row.querySelectorAll('td')[6];
                        action.innerHTML = '';
                        const link = document.createElement('a');
                        link.className = 'table-action-link';
                        link.href = data.edit_url;
                        link.textContent = 'Edit';
                        action.appendChild(link);
                    }
                });

                let searchTimeout;

                $('#materialsSearch').on('input', function() {
                    const searchValue = this.value;
                    clearTimeout(searchTimeout);

                    searchTimeout = setTimeout(function() {
                        table.search(searchValue).draw();
                    }, 300);
                });
            });
        </script>
    @endpush
</x-layouts.dashboard>
