<div>
    <!-- He who is contented is rich. - Laozi -->
</div>
<x-layouts.dashboard :page-title="'Plans'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="p-4 sm:p-6 lg:p-8">
        @if (session('status'))
            <div role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Plan catalog</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Each plan has one INR price and one billing interval. Existing subscriptions keep their saved terms.</p>
            </div>
            <a href="{{ route('admin.plans.create') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Create plan</a>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                    <tr>
                        <th scope="col" class="px-4 py-3">Plan</th>
                        <th scope="col" class="px-4 py-3">Price</th>
                        <th scope="col" class="px-4 py-3">Interval</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Subscriptions</th>
                        <th scope="col" class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse ($plans as $plan)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.plans.edit', $plan) }}" class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300">{{ $plan->name }}</a>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $plan->code }}{{ $plan->is_trial ? ' · Trial' : '' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $plan->currency }} {{ number_format((float) $plan->amount, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $plan->intervalLabel() }}</td>
                            <td class="px-4 py-3">{{ $plan->is_active ? 'Active' : 'Inactive' }}</td>
                            <td class="px-4 py-3">{{ number_format($plan->tenant_subscriptions_count) }} current · {{ number_format($plan->histories_count) }} history</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <a href="{{ route('admin.plans.edit', $plan) }}" class="font-medium text-blue-700 hover:text-blue-900 dark:text-blue-300">Edit</a>
                                @if ($plan->tenant_subscriptions_count === 0 && $plan->histories_count === 0)
                                    <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" class="ml-3 inline" onsubmit="return confirm('Delete this plan?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-medium text-red-700 hover:text-red-900">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-500 dark:text-slate-400">No plans have been created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-layouts.dashboard>
