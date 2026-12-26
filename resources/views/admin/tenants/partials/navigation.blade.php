@php
    $sections = [
        ['key' => 'info', 'label' => 'Basic information', 'route' => 'admin.tenants.edit'],
        ['key' => 'billing', 'label' => 'Billing', 'route' => 'admin.tenants.billing.show'],
        ['key' => 'metrics', 'label' => 'Metrics', 'route' => 'admin.tenants.metrics'],
    ];
@endphp

<nav class="tabs-bar tabs-bar--flush mb-4" aria-label="Tenant sections">
    <div class="tabs-list">
        @foreach ($sections as $section)
            <a href="{{ route($section['route'], $tenant) }}"
                @class([
                    'tab-btn',
                    'is-active' => $activeSection === $section['key'],
                ])
                @if ($activeSection === $section['key']) aria-current="page" @endif>
                {{ $section['label'] }}
            </a>
        @endforeach
    </div>
</nav>
