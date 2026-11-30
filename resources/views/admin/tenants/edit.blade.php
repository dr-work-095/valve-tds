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
                <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}">
                    @csrf
                    @method('PUT')
                    <h2 class="text-base font-semibold text-slate-900">Account and subscription</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="company_name" class="mb-1 block text-sm font-medium text-slate-700">Company name</label>
                            <input id="company_name" name="company_name" value="{{ old('company_name', $tenant->company_name) }}" required maxlength="255"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('company_name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                            <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected(old('status', $tenant->status) === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="subscription_ends_at" class="mb-1 block text-sm font-medium text-slate-700">Subscription ends</label>
                            <input id="subscription_ends_at" name="subscription_ends_at" type="datetime-local"
                                value="{{ old('subscription_ends_at', $tenant->subscription_ends_at?->format('Y-m-d\TH:i')) }}"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('subscription_ends_at') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="payment_note" class="mb-1 block text-sm font-medium text-slate-700">Append payment or renewal note</label>
                            <textarea id="payment_note" name="payment_note" rows="3" maxlength="2000"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('payment_note') }}</textarea>
                            @error('payment_note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="active_users_limit" class="mb-1 block text-sm font-medium text-slate-700">Active user limit</label>
                            <input id="active_users_limit" name="active_users_limit" type="number" min="0"
                                value="{{ old('active_users_limit', app(\App\Support\TenantPlanLimits::class)->limit($tenant, 'active_users')) }}"
                                placeholder="Unlimited" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="active_valve_models_limit" class="mb-1 block text-sm font-medium text-slate-700">Active model limit</label>
                            <input id="active_valve_models_limit" name="active_valve_models_limit" type="number" min="0"
                                value="{{ old('active_valve_models_limit', app(\App\Support\TenantPlanLimits::class)->limit($tenant, 'active_valve_models')) }}"
                                placeholder="Unlimited" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="monthly_pdfs_limit" class="mb-1 block text-sm font-medium text-slate-700">Monthly datasheet limit</label>
                            <input id="monthly_pdfs_limit" name="monthly_pdfs_limit" type="number" min="0"
                                value="{{ old('monthly_pdfs_limit', app(\App\Support\TenantPlanLimits::class)->limit($tenant, 'monthly_pdfs')) }}"
                                placeholder="Unlimited" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="mt-5 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save account settings</button>
                </form>
            @endif

            <div class="space-y-6">
                <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">Change plan</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Current plan:
                        <span class="font-semibold">{{ \App\Enums\TenantPlan::tryFrom($tenant->plan)?->label() ?? 'Legacy '.ucfirst($tenant->plan) }}</span>
                        @if ($currentPlanHistory?->price !== null)
                            · INR {{ number_format((float) $currentPlanHistory->price, 2) }}
                        @endif
                    </p>
                    <form method="POST" action="{{ route('admin.tenants.plan-history.store', $tenant) }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="plan" class="mb-1 block text-sm font-medium text-slate-700">New plan</label>
                            <select id="plan" name="plan" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Select a plan</option>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->value }}" @selected(old('plan', \App\Enums\TenantPlan::tryFrom($tenant->plan)?->value) === $plan->value)>{{ $plan->label() }}</option>
                                @endforeach
                            </select>
                            @error('plan') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="price" class="mb-1 block text-sm font-medium text-slate-700">Price (INR)</label>
                            <input id="price" name="price" type="number" step="0.01" min="0"
                                value="{{ old('price', $currentPlanHistory?->price) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('price') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save plan</button>
                    </form>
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
            <h2 class="text-base font-semibold text-slate-900">Plan history</h2>
            <p class="mt-1 text-sm text-slate-500">Legacy entries show the plan previously on record. Earlier plan changes, prices, and actors were not available to reconstruct.</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-3 py-2">Plan</th>
                            <th scope="col" class="px-3 py-2">Price</th>
                            <th scope="col" class="px-3 py-2">Effective from</th>
                            <th scope="col" class="px-3 py-2">Effective to</th>
                            <th scope="col" class="px-3 py-2">Action</th>
                            <th scope="col" class="px-3 py-2">Action by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($planHistories as $history)
                            <tr>
                                <td class="px-3 py-3">{{ \App\Enums\TenantPlan::tryFrom($history->plan)?->label() ?? 'Legacy '.ucfirst($history->plan) }}</td>
                                <td class="px-3 py-3">{{ $history->price === null ? 'Not recorded' : $history->currency.' '.number_format((float) $history->price, 2) }}</td>
                                <td class="px-3 py-3">{{ $history->effective_from->format('M j, Y H:i') }}</td>
                                <td class="px-3 py-3">{{ $history->effective_to?->format('M j, Y H:i') ?? 'Current' }}</td>
                                <td class="px-3 py-3 capitalize">{{ str_replace('_', ' ', $history->action->value) }}</td>
                                <td class="px-3 py-3">{{ $history->action_by_name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-8 text-center text-slate-500">No plan history is available yet.</td>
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
