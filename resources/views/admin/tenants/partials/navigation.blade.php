@php
    $sections = [
        ['key' => 'info', 'label' => 'Basic information', 'route' => 'admin.tenants.edit'],
        ['key' => 'billing', 'label' => 'Billing', 'route' => 'admin.tenants.billing.show'],
        ['key' => 'metrics', 'label' => 'Metrics', 'route' => 'admin.tenants.metrics'],
    ];
@endphp

<nav class="mb-6 flex flex-wrap gap-2" aria-label="Tenant sections">
    @foreach ($sections as $section)
        <a href="{{ route($section['route'], $tenant) }}"
            @class([
                'rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                'bg-blue-600 text-white' => $activeSection === $section['key'],
                'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700' => $activeSection !== $section['key'],
            ])
            @if ($activeSection === $section['key']) aria-current="page" @endif>
            {{ $section['label'] }}
        </a>
    @endforeach
</nav>
