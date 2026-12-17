<x-layouts.dashboard :page-title="'Tax configuration'" :admin-mode="false" :tenant="$tenant" :user="$user">
    @if (session('status'))
        <div role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <section class="app-datatable overflow-hidden dark:bg-slate-800">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 dark:border-slate-700/60">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Tax configuration</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Configure dynamic GST and custom tax slabs with intra-state and inter-state components.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if (! $hasTaxGroups)
                    <form method="POST" action="{{ route('tenant.tax-groups.seed-defaults') }}">
                        @csrf
                        <button type="submit" class="inline-flex shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                            Seed Indian GST defaults
                        </button>
                    </form>
                @endif
                <label for="taxGroupsSearch" class="sr-only">Search tax groups</label>
                <input id="taxGroupsSearch" type="search" placeholder="Search tax groups"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none transition-colors placeholder:text-slate-400 focus:border-blue-500 focus:bg-white sm:w-64 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                <a href="{{ route('tenant.tax-groups.create') }}"
                    class="inline-flex shrink-0 items-center justify-center rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-md shadow-blue-500/20 transition-all hover:bg-blue-700">
                    <i data-lucide="plus" class="mr-2 h-4 w-4" aria-hidden="true"></i>
                    Add tax group
                </a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table id="taxGroupsTable" class="w-full text-left text-sm">
                <thead>
                    <tr>
                        <th class="px-6">Name</th>
                        <th class="px-6">Code</th>
                        <th class="px-6">Rate</th>
                        <th class="px-6">Components</th>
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
                        nameWrap.className = 'flex items-center gap-2';
                        const nameSpan = document.createElement('span');
                        nameSpan.className = 'font-medium text-slate-900 dark:text-white';
                        nameSpan.textContent = data.name;
                        nameWrap.appendChild(nameSpan);
                        if (data.is_default) {
                            const defaultBadge = document.createElement('span');
                            defaultBadge.className = 'inline-flex rounded-full bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700';
                            defaultBadge.textContent = 'Default';
                            nameWrap.appendChild(defaultBadge);
                        }
                        nameCell.appendChild(nameWrap);

                        const compCell = cells[3];
                        compCell.innerHTML = '';
                        const compList = document.createElement('div');
                        compList.className = 'space-y-0.5 text-xs text-slate-600 dark:text-slate-300';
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
                        badge.className = data.is_active
                            ? 'inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700'
                            : 'inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600';
                        badge.textContent = data.is_active ? 'Active' : 'Inactive';
                        statusCell.appendChild(badge);

                        const actionCell = cells[5];
                        actionCell.innerHTML = '';
                        const actionWrap = document.createElement('div');
                        actionWrap.className = 'flex items-center gap-2';

                        const editLink = document.createElement('a');
                        editLink.className = 'inline-flex items-center rounded-lg px-2.5 py-1.5 text-xs font-semibold text-blue-700 transition-colors hover:bg-blue-50 hover:text-blue-800';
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
                        deleteBtn.className = 'inline-flex items-center rounded-lg px-2.5 py-1.5 text-xs font-semibold text-red-700 transition-colors hover:bg-red-50';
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
