<div>
    <!-- Life is available only in the present moment. - Thich Nhat Hanh -->
</div>
<div class="page-container">
    <div class="mb-4">
        <a href="{{ route('admin.plans.index') }}" class="text-link text-sm font-medium">← Plans</a>
        <h1 class="page-title mt-3">{{ $plan ? 'Edit plan' : 'Create plan' }}</h1>
        <p class="page-subtitle">A plan is a single price charged manually for its configured duration. Trial plans are free and use a day-based duration.</p>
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

    <form method="POST" action="{{ $formAction }}" class="panel" style="max-width: 48rem; padding: 1.5rem; display: flex; flex-direction: column; gap: 1.5rem;">
        @csrf
        @if ($formMethod !== 'POST')
            @method($formMethod)
        @endif

        <section>
            <h2 class="section-heading">Plan details</h2>
            <div class="form-grid form-grid--2 mt-4">
                <div class="sm-col-span-2">
                    <label for="name" class="form-label">Name</label>
                    <input id="name" name="name" value="{{ old('name', $plan?->name ?? '') }}" required maxlength="255" class="form-control">
                    @error('name') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
                @if ($plan)
                    <div class="sm-col-span-2">
                        <span class="form-label">Code</span>
                        <code class="form-control" style="display: block; background: var(--bg-muted); color: var(--text-muted);">{{ $plan->code }}</code>
                    </div>
                @endif
                <div class="sm-col-span-2">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" rows="3" maxlength="5000" class="form-control">{{ old('description', $plan?->description ?? '') }}</textarea>
                    @error('description') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="amount" class="form-label">Price (INR)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0" max="9999999999.99" value="{{ old('amount', $plan?->amount ?? '0.00') }}" required class="form-control">
                    @error('amount') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
                <div style="display: grid; grid-template-columns: 7rem minmax(0, 1fr); gap: 0.5rem;">
                    <div>
                        <label for="interval_count" class="form-label">Every</label>
                        <input id="interval_count" name="interval_count" type="number" min="1" max="120" value="{{ old('interval_count', $plan?->interval_count ?? 1) }}" required class="form-control">
                    </div>
                    <div>
                        <label for="interval_unit" class="form-label">Interval</label>
                        <select id="interval_unit" name="interval_unit" required class="tom-select form-control">
                            @foreach (['day' => 'Days', 'week' => 'Weeks', 'month' => 'Months', 'year' => 'Years'] as $unit => $label)
                                <option value="{{ $unit }}" @selected(old('interval_unit', $plan?->interval_unit ?? 'month') === $unit)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('interval_count') <p class="form-error">{{ $message }}</p> @enderror
                    @error('interval_unit') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="sm-col-span-2">
                    <input type="hidden" name="is_trial" value="0">
                    <label class="form-checkbox-label">
                        <input type="checkbox" name="is_trial" value="1" @checked((bool) old('is_trial', $plan?->is_trial ?? false))>
                        Trial plan (must be INR 0.00 and day-based)
                    </label>
                    @error('is_trial') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="sm-col-span-2">
                    <h3 class="report-subheading" style="margin: 0;">Plan limits</h3>
                    <p class="text-xs text-muted mt-1">Leave blank for unlimited. Existing subscriptions keep their current limit snapshots.</p>
                </div>
                @foreach ([
                    'active_users_limit' => 'Active user limit',
                    'active_valve_models_limit' => 'Active valve model limit',
                    'monthly_pdfs_limit' => 'Monthly datasheet limit',
                ] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="number" min="0" max="100000" value="{{ old($field, $plan?->{$field}) }}" placeholder="Unlimited" class="form-control">
                        @error($field) <p class="form-error mt-1">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <div>
                    <label for="sort_order" class="form-label">Sort order</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" max="65535" value="{{ old('sort_order', $plan?->sort_order ?? 0) }}" required class="form-control">
                    @error('sort_order') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="form-checkbox-wrap">
                    <input type="hidden" name="is_active" value="0">
                    <label class="form-checkbox-label">
                        <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $plan?->is_active ?? true))>
                        Available for new assignments
                    </label>
                    @error('is_active') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <div class="form-actions" style="border-top: 0; padding-top: 0;">
            <a href="{{ route('admin.plans.index') }}" class="btn btn-outline-neutral">Cancel</a>
            <button type="submit" class="btn btn-primary btn-primary--solid">{{ $submitLabel }}</button>
        </div>
    </form>
</div>
