<x-layouts.dashboard :page-title="'Tenant Information / '.$tenant->tenant_uid" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="page-container--compact">
        @include('admin.tenants.partials.navigation', ['activeSection' => 'info'])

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

        <div class="mb-4">
            <h1 class="page-title mt-3">{{ $tenant->company_name }}</h1>
        </div>

        <div class="panel panel-body section-stack" style="max-width: 56rem;">
            <section>
                <h2 class="section-heading">Company details</h2>
                @if ($isAdmin)
                    <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}" class="mt-4" style="max-width: 36rem;">
                        @csrf
                        @method('PUT')
                        <label for="company_name" class="form-label">Company name</label>
                        <input id="company_name" name="company_name" value="{{ old('company_name', $tenant->company_name) }}" required maxlength="255" class="form-control">
                        @error('company_name') <p class="form-error mt-1">{{ $message }}</p> @enderror
                        <button type="submit" class="btn btn-primary btn-primary--solid mt-4">Save company details</button>
                    </form>
                @else
                    <dl class="meta-grid meta-grid--2 mt-4 text-sm">
                        <div>
                            <dt class="text-muted">Company name</dt>
                            <dd class="font-medium text-primary-strong">{{ $tenant->company_name }}</dd>
                        </div>
                    </dl>
                @endif
            </section>

            <section>
                <h2 class="section-heading">Ownership</h2>
                <dl class="meta-grid meta-grid--2 mt-3 text-sm">
                    <div class="divider-row" style="padding: 0.5rem 0; display: block;">
                        <dt class="text-muted">Sales person</dt>
                        <dd class="font-medium text-primary-strong">
                            @if ($tenant->creator?->role === \App\Enums\AdminRole::Sales)
                                {{ $tenant->creator->name }} <span class="text-muted">({{ $tenant->creator->email }})</span>
                            @else
                                Not assigned
                            @endif
                        </dd>
                    </div>
                    <div class="divider-row" style="padding: 0.5rem 0; display: block;">
                        <dt class="text-muted">Created by</dt>
                        <dd class="font-medium text-primary-strong">
                            @if ($tenant->creator)
                                {{ $tenant->creator->name }} - {{ ucfirst($tenant->creator->role->value) }}{{ $tenant->creator->trashed() ? ' (deleted account)' : '' }}
                            @else
                                Not recorded
                            @endif
                        </dd>
                    </div>
                    <div class="divider-row" style="padding: 0.5rem 0; display: block;">
                        <dt class="text-muted">Created</dt>
                        <dd class="font-medium text-primary-strong">{{ $tenant->created_at?->format('M j, Y H:i') ?? 'Not recorded' }}</dd>
                    </div>
                </dl>
            </section>

            <section>
                <h2 class="section-heading">Database provisioning</h2>
                <div class="report-head-row mt-3" style="margin-bottom: 0;">
                    <div>
                        <p class="text-sm text-muted">
                            Status: <span class="font-semibold text-primary-strong" style="text-transform: capitalize;">{{ $tenant->provisioningStatus() }}</span>
                        </p>
                        @if ($tenant->provisioningError())
                            <p class="text-sm text-danger mt-2">{{ $tenant->provisioningError() }}</p>
                        @endif
                    </div>
                    @if ($isAdmin && $tenant->provisioningStatus() === 'failed')
                        <form method="POST" action="{{ route('admin.tenants.provisioning.retry', $tenant) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-neutral btn-sm text-warning">Retry provisioning</button>
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-layouts.dashboard>
