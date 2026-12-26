<x-layouts.dashboard :page-title="'Datasheets'" :admin-mode="false" :tenant="$tenant" :user="$user">
    @if (session('status'))
        <div class="alert alert-success mb-4">{{ session('status') }}</div>
    @endif
    <section class="app-datatable panel">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Datasheets</h2>
                <p class="panel-subtitle">Generate and revise valve datasheets.</p>
            </div>
            <div class="panel-toolbar">
                <label for="datasheetsSearch" class="sr-only">Search datasheets</label>
                <input id="datasheetsSearch" type="search" placeholder="Search datasheets" class="form-control form-control--search">
                <a href="{{ route('tenant.datasheets.create') }}" class="btn btn-primary btn-pill">
                    <i data-lucide="plus" aria-hidden="true"></i>
                    Create datasheet
                </a>
            </div>
        </div>
        <div class="table-scroll">
            <table id="datasheetsTable" class="data-table">
                <thead><tr><th>Document</th><th>Revision</th><th>Client</th><th>Model</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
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
                const table = $('#datasheetsTable').DataTable({
                    serverSide: true,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    autoWidth: false,
                    dom: 't<"dt-footer"ip>',
                    pagingType: 'simple_numbers',
                    ajax: @json(route('tenant.datasheets.data')),
                    columns: [
                        {data: 'document_number'},
                        {data: 'revision'},
                        {data: 'client_name'},
                        {data: 'model_name'},
                        {data: 'status', orderable: false},
                        {data: 'created_at'},
                        {data: 'revision_url', orderable: false, render: function(url, type, row) {
                            if (row.status === 'generated') {
                                return '<div class="inline-row">' +
                                    '<a class="table-action-link" href="' + row.download_url + '">Download</a>' +
                                    '<form method="POST" action="' + url + '"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button class="table-action-link" type="submit">Create revision</button></form>' +
                                    '</div>';
                            }
                            if (row.status === 'queued') {
                                return '<span class="badge badge-amber"><span class="badge-dot"></span>Generating</span>';
                            }
                            return '<form method="POST" action="' + row.retry_url + '"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button class="table-action-link table-action-link--danger" type="submit">Retry PDF</button></form>';
                        }}
                    ],
                    createdRow: function (row, data) {
                        const status = row.querySelectorAll('td')[4];
                        status.innerHTML = '';
                        const badge = document.createElement('span');
                        const variant = data.status === 'generated'
                            ? 'badge-emerald'
                            : data.status === 'failed'
                                ? 'badge-red'
                                : 'badge-amber';
                        badge.className = 'badge ' + variant;
                        badge.textContent = data.status.charAt(0).toUpperCase() + data.status.slice(1);
                        status.appendChild(badge);
                    }
                });
                let searchTimeout;
                $('#datasheetsSearch').on('input', function () {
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
