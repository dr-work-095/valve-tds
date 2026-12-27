<div>
    <!-- He who is contented is rich. - Laozi -->
</div>
<x-layouts.dashboard :page-title="'Plans'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="page-container--compact">
        @if (session('status'))
            <div role="status" class="alert alert-success mb-4">{{ session('status') }}</div>
        @endif

        <div class="page-header mb-4" style="padding: 0;">
            <div>
                <h1 class="page-title">Plan catalog</h1>
                <p class="page-subtitle">Each plan has one INR price and one billing interval. Existing subscriptions keep their saved terms.</p>
            </div>
            <a href="{{ route('admin.plans.create') }}" class="btn btn-primary btn-primary--solid">Create plan</a>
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

        <section class="panel table-scroll">
            <table class="data-table data-table--report">
                <thead>
                    <tr>
                        <th scope="col">Plan</th>
                        <th scope="col">Price</th>
                        <th scope="col">Interval</th>
                        <th scope="col">Status</th>
                        <th scope="col">Subscriptions</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($plans as $plan)
                        <tr>
                            <td>
                                <a href="{{ route('admin.plans.edit', $plan) }}" class="text-link font-semibold">{{ $plan->name }}</a>
                                <p class="report-cell-sub">{{ $plan->code }}{{ $plan->is_trial ? ' · Trial' : '' }}</p>
                            </td>
                            <td>{{ $plan->currency }} {{ number_format((float) $plan->amount, 2) }}</td>
                            <td>{{ $plan->intervalLabel() }}</td>
                            <td>{{ $plan->is_active ? 'Active' : 'Inactive' }}</td>
                            <td>{{ number_format($plan->tenant_subscriptions_count) }} current · {{ number_format($plan->histories_count) }} history</td>
                            <td>
                                <div class="inline-row">
                                    <a href="{{ route('admin.plans.edit', $plan) }}" class="table-action-link">Edit</a>
                                    @if ($plan->tenant_subscriptions_count === 0 && $plan->histories_count === 0)
                                        <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" onsubmit="return confirm('Delete this plan?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-action-link table-action-link--danger">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="report-cell-empty">No plans have been created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-layouts.dashboard>
