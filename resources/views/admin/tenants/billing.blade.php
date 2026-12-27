<x-layouts.dashboard :page-title="'Tenant billing'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="page-container--compact">
        @include('admin.tenants.partials.navigation', ['activeSection' => 'billing'])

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
            <h1 class="page-title">Billing and plan configuration</h1>
            <p class="page-subtitle">{{ $tenant->company_name }} · <span class="font-mono">{{ $tenant->tenant_uid }}</span></p>
        </div>

        <div class="section-stack" style="max-width: 64rem;">
            <section>
                <h2 class="section-heading">Current subscription</h2>
                @if ($subscription)
                    <dl class="meta-grid meta-grid--2 mt-4 text-sm">
                        <div>
                            <dt class="text-muted">Plan</dt>
                            <dd class="font-semibold text-primary-strong">{{ $subscription->plan_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Status</dt>
                            <dd class="font-semibold text-primary-strong">{{ $subscription->status->label() }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Saved price</dt>
                            <dd class="font-semibold text-primary-strong">{{ $subscription->price === null ? 'Not recorded' : $subscription->currency.' '.number_format((float) $subscription->price, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Billing interval</dt>
                            <dd class="font-semibold text-primary-strong">{{ $subscription->intervalLabel() ?? 'Not recorded' }}</dd>
                        </div>
                        <div class="sm-col-span-2">
                            <dt class="text-muted">Current period</dt>
                            <dd class="font-semibold text-primary-strong">
                                {{ $subscription->period_starts_at->format('M j, Y') }}
                                @if ($subscription->period_ends_at)
                                    - {{ $subscription->period_ends_at->format('M j, Y') }}
                                @else
                                    - No end date recorded
                                @endif
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="alert alert-warning mt-4">No subscription record exists. Assign an active catalog plan to activate tenant access.</p>
                @endif
            </section>

            <section>
                <h2 class="section-heading">Assign or change plan</h2>
                <form method="POST" action="{{ route('admin.tenants.billing.plan', $tenant) }}" class="mt-4" style="max-width: 42rem; display: flex; flex-direction: column; gap: 1rem;">
                    @csrf
                    <div>
                        <label for="plan_id" class="form-label">Plan</label>
                        <select id="plan_id" name="plan_id" required @disabled($plans->isEmpty()) class="tom-select form-control" data-searchable="true">
                            <option value="">Select a plan</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>
                                    {{ $plan->name }} · {{ $plan->currency }} {{ number_format((float) $plan->amount, 2) }} · {{ $plan->intervalLabel() }}{{ $plan->is_trial ? ' · Trial' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('plan_id') <p class="form-error mt-1">{{ $message }}</p> @enderror
                        @if ($plans->isEmpty())
                            <p class="text-sm text-warning mt-1">No active catalog plans are available.</p>
                        @endif
                    </div>
                    <p class="text-xs text-muted">A plan change starts immediately and does not prorate the previous period. Saved price and limits are snapshots; catalog edits do not change this subscription.</p>
                    <div>
                        <button type="submit" @disabled($plans->isEmpty()) class="btn btn-primary btn-primary--solid">
                            {{ $subscription ? 'Change plan' : 'Assign plan' }}
                        </button>
                    </div>
                </form>

                @if ($subscription)
                    <form method="POST" action="{{ route('admin.tenants.billing.renew', $tenant) }}" class="mt-5" style="border-top: 1px solid var(--border-subtle); padding-top: 1rem;">
                        @csrf
                        @if ($subscription->interval_unit && $subscription->interval_count)
                            <p class="text-xs text-muted mb-3">Early renewal preserves unused time. Renewal after expiry starts a new period today.</p>
                            <button type="submit" class="btn btn-outline-primary">Renew subscription</button>
                        @else
                            <p class="text-xs text-muted">This legacy subscription has no recorded interval. Assign a catalog plan before renewing it.</p>
                        @endif
                    </form>
                @endif
            </section>

            @if ($isAdmin)
                <section>
                    <h2 class="section-heading">Admin billing controls</h2>
                    <form method="POST" action="{{ route('admin.tenants.billing.update', $tenant) }}" class="mt-4">
                        @csrf
                        @method('PUT')
                        <div class="form-grid form-grid--2">
                            @if ($subscription)
                                <div>
                                    <label for="status" class="form-label">Access status</label>
                                    <select id="status" name="status" class="tom-select form-control">
                                        <option value="">Keep current ({{ $subscription->status->label() }})</option>
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                    <p class="form-hint">An expired subscription must be renewed before access can be restored.</p>
                                    @error('status') <p class="form-error mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endif
                            <div class="sm-col-span-2">
                                <h3 class="report-subheading" style="margin: 0;">Tenant-specific limit overrides</h3>
                                <p class="text-xs text-muted mt-1">Blank values inherit the saved plan limits. Enter a value to override a limit for this tenant.</p>
                            </div>
                            @foreach ([
                                'active_users_limit' => ['Active user limit', 'active_users'],
                                'active_valve_models_limit' => ['Active valve model limit', 'active_valve_models'],
                                'monthly_pdfs_limit' => ['Monthly datasheet limit', 'monthly_pdfs'],
                            ] as $field => [$label, $resource])
                                <div>
                                    <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                                    <input id="{{ $field }}" name="{{ $field }}" type="number" min="0"
                                        value="{{ old($field, app(\App\Support\TenantPlanLimits::class)->override($tenant, $resource)) }}"
                                        placeholder="Use plan limit" class="form-control">
                                    @error($field) <p class="form-error mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                            <div class="sm-col-span-2">
                                <label for="payment_note" class="form-label">Append payment or account note</label>
                                <textarea id="payment_note" name="payment_note" rows="3" maxlength="2000" class="form-control">{{ old('payment_note') }}</textarea>
                                @error('payment_note') <p class="form-error mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-primary--solid mt-5">Save billing settings</button>
                    </form>

                    <div class="mt-6" style="border-top: 1px solid var(--border-subtle); padding-top: 1.25rem;">
                        <h3 class="report-subheading">Payment and account notes</h3>
                        <pre class="whitespace-pre-line text-sm text-muted" style="font-family: inherit; margin: 0;">{{ $tenant->admin_notes ?: 'No notes recorded.' }}</pre>
                    </div>
                </section>
            @endif

            <section>
                <h2 class="section-heading">Plan and renewal history</h2>
                <p class="text-sm text-muted mt-1">Legacy entries retain only data available at migration time; missing prices, intervals, and actors are not inferred.</p>
                <div class="table-scroll mt-4">
                    <table class="data-table data-table--report">
                        <thead>
                            <tr>
                                <th scope="col">Plan</th>
                                <th scope="col">Price</th>
                                <th scope="col">Interval</th>
                                <th scope="col">Service period</th>
                                <th scope="col">Effective from</th>
                                <th scope="col">Effective to</th>
                                <th scope="col">Action</th>
                                <th scope="col">Action by</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($planHistories as $history)
                                <tr>
                                    <td>{{ $history->plan_name ?? $history->plan }}</td>
                                    <td>{{ $history->price === null ? 'Not recorded' : $history->currency.' '.number_format((float) $history->price, 2) }}</td>
                                    <td>{{ $history->interval_count && $history->interval_unit ? $history->interval_count.' '.$history->interval_unit.($history->interval_count === 1 ? '' : 's') : 'Not recorded' }}</td>
                                    <td>
                                        {{ $history->period_starts_at?->format('M j, Y') ?? 'Not recorded' }}
                                        @if ($history->period_ends_at)
                                            - {{ $history->period_ends_at->format('M j, Y') }}
                                        @else
                                            - No end date recorded
                                        @endif
                                    </td>
                                    <td>{{ $history->effective_from->format('M j, Y H:i') }}</td>
                                    <td>{{ $history->effective_to?->format('M j, Y H:i') ?? 'Open' }}</td>
                                    <td style="text-transform: capitalize;">{{ str_replace('_', ' ', $history->action->value) }}</td>
                                    <td>{{ $history->action_by_name }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="report-cell-empty">No plan history is available yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-layouts.dashboard>
