@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
@endpush

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script>
        $(function () {
            const table = $('#tenantsTable').DataTable({
                serverSide: true,
                searching: true,
                dom: 't<"dt-footer"ip>',
                pagingType: 'simple_numbers',
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                autoWidth: false,
                order: [[0, 'asc']],
                ajax: {
                    url: @json(route('admin.tenants.data')),
                    data: function (request) {
                        request.plan_id = $('#tenantPlan').val();
                        request.status = $('#tenantStatus').val();
                    }
                },
                columns: [
                    { data: 'company_name', render: DataTable.render.text() },
                    { data: 'plan', render: DataTable.render.text() },
                    { data: 'status', render: DataTable.render.text() },
                    { data: 'period_ends_at', render: DataTable.render.text() },
                    { data: 'provisioning_status', render: DataTable.render.text(), orderable: false },
                    {
                        data: 'edit_url',
                        orderable: false,
                        searchable: false,
                        render: function (url) {
                            return $('<a>', {
                                class: 'table-action-link',
                                href: url,
                                text: 'Manage'
                            }).prop('outerHTML');
                        }
                    }
                ],
                language: { emptyTable: 'No tenants have been created yet.' }
            });

            let searchTimeout;
            $('#tenantSearch').on('input', function () {
                const searchValue = this.value;
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function () {
                    table.search(searchValue).draw();
                }, 300);
            });
            $('#tenantPlan, #tenantStatus').on('change', function () {
                table.draw();
            });
        });
    </script>
@endpush

<x-layouts.dashboard :page-title="'Tenants'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    @if (session('status'))
        <div role="status" class="alert alert-success mb-4">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="alert alert-error mb-4">
            <ul class="report-error-list">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="app-datatable panel">
        <h1 class="sr-only">Tenant management</h1>
        <div class="panel-header" style="flex-direction: column; align-items: stretch; gap: 0.75rem;">
            <div class="report-head-row" style="margin-bottom: 0;">
                <div>
                    <h2 class="panel-title">{{ $isAdmin ? 'All tenants' : 'My tenants' }}</h2>
                    <p class="panel-subtitle">{{ $isAdmin ? 'Search and filter tenant records from the central database.' : 'Search and filter tenants you created.' }}</p>
                </div>
                <div class="panel-toolbar">
                    <label class="sr-only" for="tenantSearch">Search tenants</label>
                    <input id="tenantSearch" type="search" placeholder="Search tenants" class="form-control form-control--search">
                    <a href="{{ route('admin.tenants.create') }}" class="btn btn-primary btn-pill">
                        <i data-lucide="plus" aria-hidden="true"></i>
                        Add tenant
                    </a>
                </div>
            </div>
            <div class="inline-row">
                <label class="sr-only" for="tenantPlan">Filter by plan</label>
                <select id="tenantPlan" class="tom-select form-control form-control--search" data-searchable="true">
                    <option value="">All plans</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }}{{ $plan->is_active ? '' : ' (inactive)' }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="tenantStatus">Filter by status</label>
                <select id="tenantStatus" class="tom-select form-control form-control--search">
                    <option value="">All statuses</option>
                    @foreach (\App\Enums\TenantSubscriptionStatus::cases() as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="table-scroll">
            <table id="tenantsTable" class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Company</th>
                        <th scope="col">Plan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Period ends</th>
                        <th scope="col">Provisioning</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </section>
</x-layouts.dashboard>
