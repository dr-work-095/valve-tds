<x-layouts.dashboard :page-title="'Valve models'" :admin-mode="false" :tenant="$tenant" :user="$user">
    @if (session('status')) <div class="alert alert-success mb-4">{{ session('status') }}</div> @endif
    <section class="app-datatable panel">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Valve models</h2>
                <p class="panel-subtitle">Manage valve designs, standards, and configurations.</p>
            </div>
            <div class="panel-toolbar">
                <label for="valveModelsSearch" class="sr-only">Search valve models</label>
                <input id="valveModelsSearch" type="search" placeholder="Search valve models" class="form-control form-control--search">
                <a href="{{ route('tenant.valve-models.create') }}" class="btn btn-primary btn-pill">
                    <i data-lucide="plus" aria-hidden="true"></i>
                    Add model
                </a>
            </div>
        </div>
        <div class="table-scroll">
            <table id="valveModelsTable" class="data-table">
                <thead><tr><th>Name</th><th>Valve Category</th><th>Valve Type</th><th>Design standard</th><th>Testing standard</th><th>Status</th><th>Actions</th></tr></thead>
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
                const table = $('#valveModelsTable').DataTable({
                    serverSide: true, pageLength: 10, lengthMenu: [10,25,50,100], autoWidth: false,
                    dom: 't<"dt-footer"ip>',
                    pagingType: 'simple_numbers',
                    ajax: @json(route('tenant.valve-models.data')),
                    columns: [
                        {data: 'name'}, {data: 'valve_category'}, {data: 'valve_type'}, {data: 'design_standard'}, {data: 'testing_standard'},
                        {data: 'is_active', orderable: false},
                        {data: 'edit_url', orderable: false}
                    ],
                    createdRow: function (row, data) {
                        const status = row.querySelectorAll('td')[5];
                        status.innerHTML = '';
                        const badge = document.createElement('span');
                        badge.className = data.is_active ? 'badge badge-emerald' : 'badge badge-slate';
                        badge.textContent = data.is_active ? 'Active' : 'Inactive';
                        status.appendChild(badge);

                        const action = row.querySelectorAll('td')[6];
                        action.innerHTML = '';
                        const viewLink = document.createElement('a');
                        viewLink.className = 'table-action-link table-name-link';
                        viewLink.href = data.show_url;
                        viewLink.textContent = 'View';
                        action.appendChild(viewLink);

                        const link = document.createElement('a');
                        link.className = 'table-action-link';
                        link.href = data.edit_url;
                        link.textContent = 'Edit';
                        action.appendChild(link);
                    }
                });

                let searchTimeout;
                $('#valveModelsSearch').on('input', function () {
                    const searchValue = this.value;
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(function () {
                        table.search(searchValue).draw();
                    }, 300);
                });
            });
        </script>
    @endpush
</x-layouts.dashboard>
