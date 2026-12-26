<x-layouts.dashboard :page-title="'Tax configuration'" :admin-mode="false" :tenant="$tenant" :user="$user">
    @if (session('status'))
        <div role="status" class="alert alert-success mb-4">
            {{ session('status') }}
        </div>
    @endif

    <section class="app-datatable panel">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Tax configuration</h2>
                <p class="panel-subtitle">Configure dynamic GST and custom tax slabs with intra-state and inter-state components.</p>
            </div>
            <div class="panel-toolbar">
                @if (! $hasTaxGroups)
                    <form method="POST" action="{{ route('tenant.tax-groups.seed-defaults') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-neutral btn-pill">
                            Seed Indian GST defaults
                        </button>
                    </form>
                @endif
                <label for="taxGroupsSearch" class="sr-only">Search tax groups</label>
                <input id="taxGroupsSearch" type="search" placeholder="Search tax groups" class="form-control form-control--search">
                <a href="{{ route('tenant.tax-groups.create') }}" class="btn btn-primary btn-pill">
                    <i data-lucide="plus" aria-hidden="true"></i>
                    Add tax group
                </a>
            </div>
        </div>
        <div class="table-scroll">
            <table id="taxGroupsTable" class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Rate</th>
                        <th>Components</th>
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
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const table = $('#taxGroupsTable').DataTable({
                    serverSide: true,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    order: [[2, 'asc']],
                    dom: 't<"dt-footer"ip>',
                    ajax: @json(route('tenant.tax-groups.data')),
                    columns: [
                        { data: 'name' },
                        { data: 'code', render: data => data || '—' },
                        { data: 'total_rate' },
                        { data: 'intra_summary', orderable: false },
                        { data: 'is_active' },
                        { data: 'edit_url', orderable: false }
                    ],
                    createdRow: function(row, data) {
                        const cells = row.querySelectorAll('td');

                        const nameCell = cells[0];
                        nameCell.innerHTML = '';
                        const nameWrap = document.createElement('div');
                        nameWrap.className = 'inline-row';
                        const nameSpan = document.createElement('span');
                        nameSpan.className = 'table-name-link';
                        nameSpan.textContent = data.name;
                        nameWrap.appendChild(nameSpan);
                        if (data.is_default) {
                            const defaultBadge = document.createElement('span');
                            defaultBadge.className = 'badge badge-blue';
                            defaultBadge.textContent = 'Default';
                            nameWrap.appendChild(defaultBadge);
                        }
                        nameCell.appendChild(nameWrap);

                        const compCell = cells[3];
                        compCell.innerHTML = '';
                        const compList = document.createElement('div');
                        compList.className = 'text-xs text-muted';
                        const intraLine = document.createElement('div');
                        intraLine.textContent = `Intra: ${data.intra_summary}`;
                        const interLine = document.createElement('div');
                        interLine.textContent = `Inter: ${data.inter_summary}`;
                        compList.appendChild(intraLine);
                        compList.appendChild(interLine);
                        compCell.appendChild(compList);

                        const statusCell = cells[4];
                        statusCell.innerHTML = '';
                        const badge = document.createElement('span');
                        badge.className = data.is_active ? 'badge badge-emerald' : 'badge badge-slate';
                        badge.textContent = data.is_active ? 'Active' : 'Inactive';
                        statusCell.appendChild(badge);

                        const actionCell = cells[5];
                        actionCell.innerHTML = '';
                        const actionWrap = document.createElement('div');
                        actionWrap.className = 'inline-row';

                        const editLink = document.createElement('a');
                        editLink.className = 'table-action-link';
                        editLink.href = data.edit_url;
                        editLink.textContent = 'Edit';
                        actionWrap.appendChild(editLink);

                        const deleteForm = document.createElement('form');
                        deleteForm.method = 'POST';
                        deleteForm.action = data.delete_url;
                        deleteForm.onsubmit = () => confirm(`Delete tax group "${data.name}"?`);

                        const tokenInput = document.createElement('input');
                        tokenInput.type = 'hidden';
                        tokenInput.name = '_token';
                        tokenInput.value = csrfToken;

                        const methodInput = document.createElement('input');
                        methodInput.type = 'hidden';
                        methodInput.name = '_method';
                        methodInput.value = 'DELETE';

                        const deleteBtn = document.createElement('button');
                        deleteBtn.type = 'submit';
                        deleteBtn.className = 'table-action-link table-action-link--danger';
                        deleteBtn.textContent = 'Delete';

                        deleteForm.appendChild(tokenInput);
                        deleteForm.appendChild(methodInput);
                        deleteForm.appendChild(deleteBtn);
                        actionWrap.appendChild(deleteForm);
                        actionCell.appendChild(actionWrap);
                    }
                });

                let searchTimeout;
                $('#taxGroupsSearch').on('input', function() {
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
