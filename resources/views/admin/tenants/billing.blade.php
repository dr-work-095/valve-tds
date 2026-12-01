<x-layouts.dashboard :page-title="'Tenant billing'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="p-4 sm:p-6 lg:p-8">
        @include('admin.tenants.partials.navigation', ['activeSection' => 'billing'])

        @if (session('status'))
            <div role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Billing and plan configuration</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $tenant->company_name }} · <span class="font-mono">{{ $tenant->tenant_uid }}</span></p>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Current subscription</h2>
                @if ($subscription)
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Plan</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">{{ $subscription->plan_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Status</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">{{ $subscription->status->label() }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Saved price</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">{{ $subscription->price === null ? 'Not recorded' : $subscription->currency.' '.number_format((float) $subscription->price, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Billing interval</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">{{ $subscription->intervalLabel() ?? 'Not recorded' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-slate-500 dark:text-slate-400">Current period</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">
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
                    <p class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">No subscription record exists. Assign an active catalog plan to activate tenant access.</p>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Assign or change plan</h2>
                <form method="POST" action="{{ route('admin.tenants.billing.plan', $tenant) }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="plan_id" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Plan</label>
                        <select id="plan_id" name="plan_id" required @disabled($plans->isEmpty())
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                            <option value="">Select a plan</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>
                                    {{ $plan->name }} · {{ $plan->currency }} {{ number_format((float) $plan->amount, 2) }} · {{ $plan->intervalLabel() }}{{ $plan->is_trial ? ' · Trial' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('plan_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        @if ($plans->isEmpty())
                            <p class="mt-1 text-sm text-amber-800 dark:text-amber-200">No active catalog plans are available.</p>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">A plan change starts immediately and does not prorate the previous period. Saved price and limits are snapshots; catalog edits do not change this subscription.</p>
                    <button type="submit" @disabled($plans->isEmpty())
                        class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                        {{ $subscription ? 'Change plan' : 'Assign plan' }}
                    </button>
                </form>

                @if ($subscription)
                    <form method="POST" action="{{ route('admin.tenants.billing.renew', $tenant) }}" class="mt-5 border-t border-slate-100 pt-4 dark:border-slate-700">
                        @csrf
                        @if ($subscription->interval_unit && $subscription->interval_count)
                            <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">Early renewal preserves unused time. Renewal after expiry starts a new period today.</p>
                            <button type="submit" class="rounded-lg border border-blue-200 px-4 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-blue-950">Renew subscription</button>
                        @else
                            <p class="text-xs text-slate-500 dark:text-slate-400">This legacy subscription has no recorded interval. Assign a catalog plan before renewing it.</p>
                        @endif
                    </form>
                @endif
            </section>
        </div>

        @if ($isAdmin)
            <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Admin billing controls</h2>
                <form method="POST" action="{{ route('admin.tenants.billing.update', $tenant) }}" class="mt-4">
                    @csrf
                    @method('PUT')
                    <div class="grid gap-4 sm:grid-cols-2">
                        @if ($subscription)
                            <div>
                                <label for="status" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Access status</label>
                                <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                                    <option value="">Keep current ({{ $subscription->status->label() }})</option>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">An expired subscription must be renewed before access can be restored.</p>
                                @error('status') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                        @endif
                        <div class="sm:col-span-2">
                            <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Tenant-specific limit overrides</h3>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Blank values inherit the saved plan limits. Enter a value to override a limit for this tenant.</p>
                        </div>
                        @foreach ([
                            'active_users_limit' => ['Active user limit', 'active_users'],
                            'active_valve_models_limit' => ['Active valve model limit', 'active_valve_models'],
                            'monthly_pdfs_limit' => ['Monthly datasheet limit', 'monthly_pdfs'],
                        ] as $field => [$label, $resource])
                            <div>
                                <label for="{{ $field }}" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ $label }}</label>
                                <input id="{{ $field }}" name="{{ $field }}" type="number" min="0"
                                    value="{{ old($field, app(\App\Support\TenantPlanLimits::class)->override($tenant, $resource)) }}"
                                    placeholder="Use plan limit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                                @error($field) <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                        <div class="sm:col-span-2">
                            <label for="payment_note" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Append payment or account note</label>
                            <textarea id="payment_note" name="payment_note" rows="3" maxlength="2000"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">{{ old('payment_note') }}</textarea>
                            @error('payment_note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <button type="submit" class="mt-5 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save billing settings</button>
                </form>

                <div class="mt-6 border-t border-slate-100 pt-5 dark:border-slate-700">
                    <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Payment and account notes</h3>
                    <pre class="mt-3 whitespace-pre-wrap break-words font-sans text-sm text-slate-600 dark:text-slate-300">{{ $tenant->admin_notes ?: 'No notes recorded.' }}</pre>
                </div>
            </section>
        @endif

        <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Plan and renewal history</h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Legacy entries retain only data available at migration time; missing prices, intervals, and actors are not inferred.</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        <tr>
                            <th scope="col" class="px-3 py-2">Plan</th>
                            <th scope="col" class="px-3 py-2">Price</th>
                            <th scope="col" class="px-3 py-2">Interval</th>
                            <th scope="col" class="px-3 py-2">Service period</th>
                            <th scope="col" class="px-3 py-2">Effective from</th>
                            <th scope="col" class="px-3 py-2">Effective to</th>
                            <th scope="col" class="px-3 py-2">Action</th>
                            <th scope="col" class="px-3 py-2">Action by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse ($planHistories as $history)
                            <tr>
                                <td class="px-3 py-3">{{ $history->plan_name ?? $history->plan }}</td>
                                <td class="px-3 py-3">{{ $history->price === null ? 'Not recorded' : $history->currency.' '.number_format((float) $history->price, 2) }}</td>
                                <td class="px-3 py-3">{{ $history->interval_count && $history->interval_unit ? $history->interval_count.' '.$history->interval_unit.($history->interval_count === 1 ? '' : 's') : 'Not recorded' }}</td>
                                <td class="px-3 py-3">
                                    {{ $history->period_starts_at?->format('M j, Y') ?? 'Not recorded' }}
                                    @if ($history->period_ends_at)
                                        - {{ $history->period_ends_at->format('M j, Y') }}
                                    @else
                                        - No end date recorded
                                    @endif
                                </td>
                                <td class="px-3 py-3">{{ $history->effective_from->format('M j, Y H:i') }}</td>
                                <td class="px-3 py-3">{{ $history->effective_to?->format('M j, Y H:i') ?? 'Open' }}</td>
                                <td class="px-3 py-3 capitalize">{{ str_replace('_', ' ', $history->action->value) }}</td>
                                <td class="px-3 py-3">{{ $history->action_by_name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-8 text-center text-slate-500 dark:text-slate-400">No plan history is available yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.dashboard>
