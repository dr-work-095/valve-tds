<x-layouts.dashboard :page-title="'Admin users'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="page-container--compact">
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

        <div class="page-header mb-4" style="padding: 0;">
            <div>
                <h1 class="page-title">Admin users</h1>
                <p class="page-subtitle">Manage Super Admin and Sales portal accounts.</p>
            </div>
            <a href="{{ route('admin.admin-users.create') }}" class="btn btn-primary btn-primary--solid">Add admin user</a>
        </div>

        <div class="panel table-scroll">
            <table class="data-table data-table--report">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($admins as $admin)
                        <tr>
                            <td class="font-medium text-primary-strong">{{ $admin->name }}</td>
                            <td class="text-muted">{{ $admin->email }}</td>
                            <td class="text-muted" style="text-transform: capitalize;">{{ $admin->role->value }}</td>
                            <td class="text-muted">{{ $admin->is_active ? 'Active' : 'Inactive' }}</td>
                            <td>
                                <div class="inline-row">
                                    <a href="{{ route('admin.admin-users.edit', $admin) }}" class="table-action-link">Edit</a>
                                    <form method="POST" action="{{ route('admin.admin-users.destroy', $admin) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="table-action-link table-action-link--danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="report-cell-empty">No admin users have been created.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $admins->links() }}</div>
    </div>
</x-layouts.dashboard>
