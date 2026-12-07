@php
    $display = fn (mixed $value) => filled($value) ? $value : '—';
@endphp

<x-layouts.dashboard :page-title="$customer->name" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="p-4 sm:p-6 lg:p-8">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="mt-3 text-2xl font-semibold text-slate-900">{{ $customer->name }}</h1>
                <div class="mt-2 flex items-center gap-3">
                    <p class="text-sm text-slate-500">{{ $display($customer->code) }}</p>
                    <span @class([
                        'inline-flex rounded-full px-2.5 py-1 text-sm font-semibold',
                        'bg-emerald-50 text-emerald-700' => $customer->is_active,
                        'bg-slate-100 text-slate-600' => ! $customer->is_active,
                    ])>{{ $customer->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('tenant.contacts.edit', $customer) }}" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white">
                    Edit contact
                </a>
            </div>
        </div>

        <div class="mt-6 max-w-5xl">
            <section class="border-b border-slate-100 py-5 dark:border-slate-700">
                <h2 class="text-base font-semibold text-slate-900">Business details</h2>
                <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div class="border-b border-slate-100 py-2">
                        <dt class="text-slate-500">Contact code</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $display($customer->code) }}</dd>
                    </div>
                    <div class="border-b border-slate-100 py-2">
                        <dt class="text-slate-500">GSTIN</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $display($customer->gstin) }}</dd>
                    </div>
                    <div class="border-b border-slate-100 py-2">
                        <dt class="text-slate-500">Status</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $customer->is_active ? 'Active' : 'Inactive' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="border-b border-slate-100 py-5 dark:border-slate-700">
                <h2 class="text-base font-semibold text-slate-900">Contact information</h2>
                <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        'Primary person' => $customer->contact_name,
                        'Email' => $customer->email,
                        'Phone' => $customer->phone,
                        'Alternate phone' => $customer->alternate_phone,
                        'Website' => $customer->website,
                    ] as $label => $value)
                        <div class="border-b border-slate-100 py-2">
                            <dt class="text-slate-500">{{ $label }}</dt>
                            <dd class="mt-1 break-words font-medium text-slate-900">{{ $display($value) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="border-b border-slate-100 py-5 dark:border-slate-700">
                <h2 class="text-base font-semibold text-slate-900">Addresses</h2>
                <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                    <div class="border-b border-slate-100 py-2">
                        <dt class="text-slate-500">Billing address</dt>
                        <dd class="mt-1 whitespace-pre-line font-medium text-slate-900">{{ $display($customer->billing_address) }}</dd>
                    </div>
                    <div class="border-b border-slate-100 py-2">
                        <dt class="text-slate-500">Shipping / delivery address</dt>
                        <dd class="mt-1 whitespace-pre-line font-medium text-slate-900">{{ $display($customer->shipping_address) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="py-5">
                <h2 class="text-base font-semibold text-slate-900">Notes</h2>
                <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $display($customer->notes) }}</p>
            </section>
        </div>
    </div>
</x-layouts.dashboard>
