<div>
    <!-- Life is available only in the present moment. - Thich Nhat Hanh -->
</div>
<div class="p-4 sm:p-6 lg:p-8">
    <div class="mb-6">
        <a href="{{ route('admin.plans.index') }}" class="text-sm font-medium text-blue-700 hover:text-blue-900">← Plans</a>
        <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $plan ? 'Edit plan' : 'Create plan' }}</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">A plan is a single price charged manually for its configured duration. Trial plans are free and use a day-based duration.</p>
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

    <form method="POST" action="{{ $formAction }}" class="max-w-3xl space-y-6 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">
        @csrf
        @if ($formMethod !== 'POST')
            @method($formMethod)
        @endif

        <section>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Plan details</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Name</label>
                    <input id="name" name="name" value="{{ old('name', $plan?->name ?? '') }}" required maxlength="255"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                @if ($plan)
                    <div class="sm:col-span-2">
                        <span class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Code</span>
                        <code class="block rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600 dark:bg-slate-900 dark:text-slate-300">{{ $plan->code }}</code>
                    </div>
                @endif
                <div class="sm:col-span-2">
                    <label for="description" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Description</label>
                    <textarea id="description" name="description" rows="3" maxlength="5000"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">{{ old('description', $plan?->description ?? '') }}</textarea>
                    @error('description') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="amount" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Price (INR)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0" max="9999999999.99"
                        value="{{ old('amount', $plan?->amount ?? '0.00') }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    @error('amount') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-[7rem_minmax(0,1fr)] gap-2">
                    <div>
                        <label for="interval_count" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Every</label>
                        <input id="interval_count" name="interval_count" type="number" min="1" max="120"
                            value="{{ old('interval_count', $plan?->interval_count ?? 1) }}" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label for="interval_unit" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Interval</label>
                        <select id="interval_unit" name="interval_unit" required
                            class="tom-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                            @foreach (['day' => 'Days', 'week' => 'Weeks', 'month' => 'Months', 'year' => 'Years'] as $unit => $label)
                                <option value="{{ $unit }}" @selected(old('interval_unit', $plan?->interval_unit ?? 'month') === $unit)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('interval_count') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                    @error('interval_unit') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <input type="hidden" name="is_trial" value="0">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
                        <input type="checkbox" name="is_trial" value="1" @checked((bool) old('is_trial', $plan?->is_trial ?? false))
                            class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        Trial plan (must be INR 0.00 and day-based)
                    </label>
                    @error('is_trial') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Plan limits</h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Leave blank for unlimited. Existing subscriptions keep their current limit snapshots.</p>
                </div>
                @foreach ([
                    'active_users_limit' => 'Active user limit',
                    'active_valve_models_limit' => 'Active valve model limit',
                    'monthly_pdfs_limit' => 'Monthly datasheet limit',
                ] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="number" min="0" max="100000"
                            value="{{ old($field, $plan?->{$field}) }}" placeholder="Unlimited"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                        @error($field) <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <div>
                    <label for="sort_order" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Sort order</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" max="65535"
                        value="{{ old('sort_order', $plan?->sort_order ?? 0) }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    @error('sort_order') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-center">
                    <input type="hidden" name="is_active" value="0">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
                        <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $plan?->is_active ?? true))
                            class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        Available for new assignments
                    </label>
                    @error('is_active') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.plans.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">Cancel</a>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">{{ $submitLabel }}</button>
        </div>
    </form>
</div>
