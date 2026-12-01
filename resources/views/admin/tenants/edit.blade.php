<x-layouts.dashboard :page-title="'Manage tenant'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="mb-6">
            <a href="{{ route('admin.tenants.index') }}" class="text-sm font-medium text-blue-700 hover:text-blue-900">← {{ $isAdmin ? 'Tenants' : 'My tenants' }}</a>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">{{ $tenant->company_name }}</h1>
            <p class="mt-1 text-sm text-slate-500">Tenant UID: <span class="font-mono">{{ $tenant->tenant_uid }}</span></p>
        </div>

        @if (session('status'))
            <div role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(18rem,0.75fr)]">
            @if ($isAdmin)
                <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                    @csrf
                    @method('PUT')
                    <h2 class="text-base font-semibold text-slate-900">Tenant settings</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="company_name" class="mb-1 block text-sm font-medium text-slate-700">Company name</label>
                            <input id="company_name" name="company_name" value="{{ old('company_name', $tenant->company_name) }}" required maxlength="255"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('company_name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        @if ($subscription)
                            <div class="sm:col-span-2">
                                <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Access status</label>
                                <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Keep current ({{ $subscription->status->label() }})</option>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-slate-500">Expired subscriptions must be renewed before access can be restored.</p>
                                @error('status') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                        @endif
                        <div class="sm:col-span-2">
                            <label for="payment_note" class="mb-1 block text-sm font-medium text-slate-700">Append payment or account note</label>
                            <textarea id="payment_note" name="payment_note" rows="3" maxlength="2000"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('payment_note') }}</textarea>
                            @error('payment_note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <h3 class="text-sm font-semibold text-slate-800">Tenant-specific limit overrides</h3>
                            <p class="mt-1 text-xs text-slate-500">Blank values use the assigned plan's limits. Enter a value to override that limit for this tenant.</p>
                        </div>
                        @foreach ([
                            'active_users_limit' => ['Active user limit', 'active_users'],
                            'active_valve_models_limit' => ['Active valve model limit', 'active_valve_models'],
                            'monthly_pdfs_limit' => ['Monthly datasheet limit', 'monthly_pdfs'],
                        ] as $field => [$label, $resource])
                            <div>
                                <label for="{{ $field }}" class="mb-1 block text-sm font-medium text-slate-700">{{ $label }}</label>
                                <input id="{{ $field }}" name="{{ $field }}" type="number" min="0"
                                    value="{{ old($field, app(\App\Support\TenantPlanLimits::class)->override($tenant, $resource)) }}"
                                    placeholder="Use plan limit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @error($field) <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="mt-5 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save tenant settings</button>
                </form>
            @endif

            <div @class(['space-y-6', 'xl:col-span-2' => ! $isAdmin])>
                <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">Subscription</h2>
                    @if ($subscription)
                        <dl class="mt-3 grid gap-3 text-sm">
                            <div>
                                <dt class="text-slate-500">Current plan</dt>
                                <dd class="font-semibold text-slate-900">{{ $subscription->plan_name }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Status</dt>
                                <dd class="font-semibold text-slate-900">{{ $subscription->status->label() }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Price</dt>
                                <dd class="font-semibold text-slate-900">{{ $subscription->price === null ? 'Not recorded' : $subscription->currency.' '.number_format((float) $subscription->price, 2) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Current period</dt>
                                <dd class="font-semibold text-slate-900">
                                    {{ $subscription->period_starts_at->format('M j, Y') }}
                                    @if ($subscription->period_ends_at)
                                        – {{ $subscription->period_ends_at->format('M j, Y') }}
                                    @else
                                        – No end date recorded
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    @else
                        <p class="mt-3 text-sm text-amber-800">No subscription record exists for this tenant. Assign a catalog plan to activate it.</p>
                    @endif

                    <form method="POST" action="{{ route('admin.tenants.subscription.store', $tenant) }}" class="mt-5 space-y-4 border-t border-slate-100 pt-5">
                        @csrf
                        <div>
                            <label for="plan_id" class="mb-1 block text-sm font-medium text-slate-700">Assign or change plan</label>
                            <select id="plan_id" name="plan_id" required @disabled($plans->isEmpty())
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50">
                                <option value="">Select a plan</option>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>
                                        {{ $plan->name }} · {{ $plan->currency }} {{ number_format((float) $plan->amount, 2) }} · {{ $plan->intervalLabel() }}{{ $plan->is_trial ? ' · Trial' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('plan_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            @if ($plans->isEmpty())
                                <p class="mt-1 text-sm text-amber-800">No active catalog plans are available.</p>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500">The catalog price and duration are snapshotted. A plan change starts its period immediately; it does not prorate the previous period.</p>
                        <button type="submit" @disabled($plans->isEmpty()) class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">{{ $subscription ? 'Change plan' : 'Assign plan' }}</button>
                    </form>

                    @if ($subscription)
                        <form method="POST" action="{{ route('admin.tenants.subscription.renew', $tenant) }}" class="mt-4 border-t border-slate-100 pt-4">
                            @csrf
                            @if ($subscription->interval_unit && $subscription->interval_count)
                                <p class="mb-3 text-xs text-slate-500">Manual renewal uses the saved plan terms. Any unused period is preserved; expired subscriptions restart from today.</p>
                                <button type="submit" class="rounded-lg border border-blue-200 px-4 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">Renew subscription</button>
                            @else
                                <p class="text-xs text-slate-500">This legacy subscription has no recorded interval. Assign a catalog plan before renewing it.</p>
                            @endif
                        </form>
                    @endif
                </section>

                @if ($isAdmin)
                    <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                        <h2 class="text-base font-semibold text-slate-900">Database provisioning</h2>
                        <p class="mt-3 text-sm text-slate-600">Status: <span class="font-semibold capitalize">{{ $tenant->provisioningStatus() }}</span></p>
                        @if ($tenant->provisioningError())
                            <p class="mt-2 text-sm text-red-700">{{ $tenant->provisioningError() }}</p>
                        @endif
                        @if ($tenant->provisioningStatus() === 'failed')
                            <form method="POST" action="{{ route('admin.tenants.provisioning.retry', $tenant) }}" class="mt-4">
                                @csrf
                                <button type="submit" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-50">Retry provisioning</button>
                            </form>
                        @endif
                    </section>
                @endif
            </div>
        </div>

        <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900">Plan and renewal history</h2>
            <p class="mt-1 text-sm text-slate-500">Legacy entries retain the data available at migration time; missing prices, intervals, and actors are not inferred.</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-3 py-2">Plan</th>
                            <th scope="col" class="px-3 py-2">Price</th>
                            <th scope="col" class="px-3 py-2">Service period</th>
                            <th scope="col" class="px-3 py-2">Effective from</th>
                            <th scope="col" class="px-3 py-2">Effective to</th>
                            <th scope="col" class="px-3 py-2">Action</th>
                            <th scope="col" class="px-3 py-2">Action by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($planHistories as $history)
                            <tr>
                                <td class="px-3 py-3">{{ $history->plan_name ?? $history->plan }}</td>
                                <td class="px-3 py-3">{{ $history->price === null ? 'Not recorded' : $history->currency.' '.number_format((float) $history->price, 2) }}</td>
                                <td class="px-3 py-3">
                                    {{ $history->period_starts_at?->format('M j, Y') ?? 'Not recorded' }}
                                    @if ($history->period_ends_at)
                                        – {{ $history->period_ends_at->format('M j, Y') }}
                                    @else
                                        – No end date recorded
                                    @endif
                                </td>
                                <td class="px-3 py-3">{{ $history->effective_from->format('M j, Y H:i') }}</td>
                                <td class="px-3 py-3">{{ $history->effective_to?->format('M j, Y H:i') ?? 'Open' }}</td>
                                <td class="px-3 py-3 capitalize">{{ str_replace('_', ' ', $history->action->value) }}</td>
                                <td class="px-3 py-3">{{ $history->action_by_name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-8 text-center text-slate-500">No plan history is available yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($isAdmin)
            <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 class="text-base font-semibold text-slate-900">Admin notes</h2>
                <pre class="mt-3 whitespace-pre-wrap break-words font-sans text-sm text-slate-600">{{ $tenant->admin_notes ?: 'No notes recorded.' }}</pre>
            </section>
        @endif
    </div>
</x-layouts.dashboard>
