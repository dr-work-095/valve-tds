@php
    $sections = [
        ['key' => 'info', 'label' => 'Basic information', 'route' => 'admin.tenants.edit'],
        ['key' => 'billing', 'label' => 'Billing', 'route' => 'admin.tenants.billing.show'],
        ['key' => 'metrics', 'label' => 'Metrics', 'route' => 'admin.tenants.metrics'],
    ];
@endphp

<nav class="mb-6 border-b border-slate-200 dark:border-slate-700" aria-label="Tenant sections">
    <div class="flex gap-6">
    @foreach ($sections as $section)
        <a href="{{ route($section['route'], $tenant) }}"
            @class([
                'border-b-2 px-1 py-3 text-sm font-semibold transition-colors',
                'border-blue-600 text-blue-700 dark:text-blue-300' => $activeSection === $section['key'],
                'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400 dark:hover:text-white' => $activeSection !== $section['key'],
            ])
            @if ($activeSection === $section['key']) aria-current="page" @endif>
            {{ $section['label'] }}
        </a>
    @endforeach
    </div>
</nav>
