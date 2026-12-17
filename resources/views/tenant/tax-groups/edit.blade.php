<x-layouts.dashboard :page-title="'Edit tax group'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="mb-5 flex items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">Edit tax group</h1>
            <a href="{{ route('tenant.tax-groups.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300">Back to tax configuration</a>
        </div>
        <form method="POST" action="{{ route('tenant.tax-groups.update', $taxGroup) }}">
            @method('PUT')
            @include('tenant.tax-groups.form', ['taxGroup' => $taxGroup, 'scopes' => $scopes])
            <div class="mt-6 flex items-center gap-3">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save tax group</button>
                <a href="{{ route('tenant.tax-groups.index') }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
