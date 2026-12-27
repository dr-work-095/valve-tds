<x-layouts.dashboard :page-title="'Add tax group'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <div class="report-head-row">
            <h1 class="page-title">Add tax group</h1>
            <a href="{{ route('tenant.tax-groups.index') }}" class="text-link text-sm font-medium">Back to tax configuration</a>
        </div>
        <form class="panel panel-body" method="POST" action="{{ route('tenant.tax-groups.store') }}">
            @include('tenant.tax-groups.form', ['scopes' => $scopes])
            <div class="inline-row mt-6">
                <button type="submit" class="btn btn-primary btn-primary--solid">Create tax group</button>
                <a href="{{ route('tenant.tax-groups.index') }}" class="btn btn-outline-neutral">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
