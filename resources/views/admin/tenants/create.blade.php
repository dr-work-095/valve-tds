<x-layouts.dashboard :page-title="'Add tenant'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="page-container--compact">
        <div class="mb-4">
            <a href="{{ route('admin.tenants.index') }}" class="text-link text-sm font-medium">← Tenants</a>
            <h1 class="page-title mt-3">Create tenant</h1>
            <p class="page-subtitle">Create the tenant record and its first Company Admin account.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="alert alert-error mb-4">
                <ul class="report-error-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.tenants.store') }}" class="panel panel-body section-stack">
            @csrf
            <section>
                <h2 class="section-heading">Company and plan</h2>
                <p class="text-sm text-muted mt-1">The catalog price and duration set the subscription period. Trial plans start in trial status; other plans start active.</p>
                <div class="form-grid form-grid--2 mt-4">
                    <div class="sm-col-span-2">
                        <label for="company_name" class="form-label">Company name</label>
                        <input id="company_name" name="company_name" value="{{ old('company_name') }}" required maxlength="255" class="form-control">
                        @error('company_name') <p class="form-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="plan_id" class="form-label">Plan</label>
                        <select id="plan_id" name="plan_id" required class="tom-select form-control" data-searchable="true">
                            <option value="">Select a plan</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>
                                    {{ $plan->name }} · {{ $plan->currency }} {{ number_format((float) $plan->amount, 2) }} · {{ $plan->intervalLabel() }}{{ $plan->is_trial ? ' · Trial' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('plan_id') <p class="form-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    @if ($plans->isEmpty())
                        <p class="text-sm text-warning sm-col-span-2">No active plans are configured. Ask an Admin to create or activate a plan before creating a tenant.</p>
                    @endif
                    @if ($isAdmin)
                        <div>
                            <label for="active_users_limit" class="form-label">Active user limit</label>
                            <input id="active_users_limit" name="active_users_limit" type="number" min="0" value="{{ old('active_users_limit') }}" placeholder="Unlimited" class="form-control">
                        </div>
                        <div>
                            <label for="active_valve_models_limit" class="form-label">Active model limit</label>
                            <input id="active_valve_models_limit" name="active_valve_models_limit" type="number" min="0" value="{{ old('active_valve_models_limit') }}" placeholder="Unlimited" class="form-control">
                        </div>
                        <div>
                            <label for="monthly_pdfs_limit" class="form-label">Monthly datasheet limit</label>
                            <input id="monthly_pdfs_limit" name="monthly_pdfs_limit" type="number" min="0" value="{{ old('monthly_pdfs_limit') }}" placeholder="Unlimited" class="form-control">
                        </div>
                        <div class="sm-col-span-2">
                            <label for="admin_notes" class="form-label">Admin notes</label>
                            <textarea id="admin_notes" name="admin_notes" rows="3" maxlength="5000" class="form-control">{{ old('admin_notes') }}</textarea>
                            @error('admin_notes') <p class="form-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>
            </section>

            <section>
                <h2 class="section-heading">Initial Company Admin</h2>
                <p class="text-sm text-muted mt-1">The temporary password must be at least 12 characters.</p>
                <div class="form-grid form-grid--2 mt-4">
                    <div>
                        <label for="admin_name" class="form-label">Name</label>
                        <input id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required maxlength="255" class="form-control">
                        @error('admin_name') <p class="form-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="admin_email" class="form-label">Email</label>
                        <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" required maxlength="255" class="form-control">
                        @error('admin_email') <p class="form-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="temporary_password" class="form-label">Temporary password</label>
                        <input id="temporary_password" name="temporary_password" type="password" required minlength="12" maxlength="255" autocomplete="new-password" class="form-control">
                        @error('temporary_password') <p class="form-error mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <div class="form-actions" style="border-top: 0; padding-top: 0;">
                <a href="{{ route('admin.tenants.index') }}" class="btn btn-outline-neutral">Cancel</a>
                <button type="submit" @disabled($plans->isEmpty()) class="btn btn-primary btn-primary--solid">Create tenant</button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
