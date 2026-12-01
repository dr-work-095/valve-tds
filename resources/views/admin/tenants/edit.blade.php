<x-layouts.dashboard :page-title="'Tenant information'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="p-4 sm:p-6 lg:p-8">
        @include('admin.tenants.partials.navigation', ['activeSection' => 'info'])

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
            <a href="{{ route('admin.tenants.index') }}" class="text-sm font-medium text-blue-700 hover:text-blue-900 dark:text-blue-300">← {{ $isAdmin ? 'Tenants' : 'My tenants' }}</a>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $tenant->company_name }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Tenant UID: <span class="font-mono">{{ $tenant->tenant_uid }}</span></p>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Company details</h2>
                @if ($isAdmin)
                    <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}" class="mt-4">
                        @csrf
                        @method('PUT')
                        <label for="company_name" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Company name</label>
                        <input id="company_name" name="company_name" value="{{ old('company_name', $tenant->company_name) }}" required maxlength="255"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                        @error('company_name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        <button type="submit" class="mt-4 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save company details</button>
                    </form>
                @else
                    <dl class="mt-4 grid gap-3 text-sm">
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Company name</dt>
                            <dd class="font-medium text-slate-900 dark:text-white">{{ $tenant->company_name }}</dd>
                        </div>
                    </dl>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Ownership</h2>
                <dl class="mt-4 grid gap-3 text-sm">
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Sales person</dt>
                        <dd class="font-medium text-slate-900 dark:text-white">
                            @if ($tenant->creator?->role === \App\Enums\AdminRole::Sales)
                                {{ $tenant->creator->name }} <span class="font-normal text-slate-500">({{ $tenant->creator->email }})</span>
                            @else
                                Not assigned
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Created by</dt>
                        <dd class="font-medium text-slate-900 dark:text-white">
                            @if ($tenant->creator)
                                {{ $tenant->creator->name }} - {{ ucfirst($tenant->creator->role->value) }}{{ $tenant->creator->trashed() ? ' (deleted account)' : '' }}
                            @else
                                Not recorded
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Created</dt>
                        <dd class="font-medium text-slate-900 dark:text-white">{{ $tenant->created_at?->format('M j, Y H:i') ?? 'Not recorded' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:col-span-2 sm:p-6">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Database provisioning</h2>
                <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">
                    Status: <span class="font-semibold capitalize">{{ $tenant->provisioningStatus() }}</span>
                </p>
                @if ($tenant->provisioningError())
                    <p class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $tenant->provisioningError() }}</p>
                @endif
                @if ($isAdmin && $tenant->provisioningStatus() === 'failed')
                    <form method="POST" action="{{ route('admin.tenants.provisioning.retry', $tenant) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-50 dark:border-amber-700 dark:text-amber-200 dark:hover:bg-amber-950">Retry provisioning</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-layouts.dashboard>
