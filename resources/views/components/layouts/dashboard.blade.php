@php
    $focusEditor = $focusEditor ?? false;
@endphp
<!DOCTYPE html>
<html lang="en" class="app-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} · ValveTDS</title>
    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body">
    <div class="app-shell">
    @unless ($focusEditor)
        <aside id="sidebar" class="sidebar">
            <div class="brand-row">
                <span class="brand-mark">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M5 7h14M5 12h14M5 17h14"/><circle cx="8" cy="7" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="10" cy="17" r="2"/>
                    </svg>
                </span>
                <span class="brand-label">ValveTDS</span>
            </div>

            <div class="sidebar-scroll">
                <nav class="nav-stack" aria-label="Main navigation">
                    <div class="nav-group">
                        <p class="nav-label nav-section-title">Overview</p>
                        <a href="{{ $adminMode ? route('admin.dashboard') : route('dashboard') }}"
                            @class(['nav-link', 'is-active' => request()->routeIs('admin.dashboard', 'dashboard')])
                            @if (request()->routeIs('admin.dashboard', 'dashboard')) aria-current="page" @endif>
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                            </svg>
                            <span class="nav-label">Dashboard</span>
                        </a>
                    </div>
                    @if ($adminMode)
                        <div class="nav-group">
                            <p class="nav-label nav-section-title">Administration</p>
                            <div @class(['nav-link-row', 'is-active' => request()->routeIs('admin.tenants.*')])>
                                <a href="{{ route('admin.tenants.index') }}"
                                    class="nav-link"
                                    @if (request()->routeIs('admin.tenants.*')) aria-current="page" @endif>
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <path d="M4 7h16M4 12h16M4 17h16"/><circle cx="8" cy="7" r="2"/><circle cx="16" cy="12" r="2"/>
                                    </svg>
                                    <span class="nav-label">Tenants</span>
                                </a>
                                <a href="{{ route('admin.tenants.create') }}"
                                    class="nav-create-link"
                                    title="Create tenant" aria-label="Create tenant">
                                    <i data-lucide="plus" aria-hidden="true"></i>
                                </a>
                            </div>
                            @if ($user->isSuperAdmin())
                                <div @class(['nav-link-row', 'is-active' => request()->routeIs('admin.plans.*')])>
                                    <a href="{{ route('admin.plans.index') }}"
                                        class="nav-link"
                                        @if (request()->routeIs('admin.plans.*')) aria-current="page" @endif>
                                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>
                                        </svg>
                                        <span class="nav-label">Plans</span>
                                    </a>
                                    <a href="{{ route('admin.plans.create') }}"
                                        class="nav-create-link"
                                        title="Create plan" aria-label="Create plan">
                                        <i data-lucide="plus" aria-hidden="true"></i>
                                    </a>
                                </div>
                                <div @class(['nav-link-row', 'is-active' => request()->routeIs('admin.admin-users.*')])>
                                    <a href="{{ route('admin.admin-users.index') }}"
                                        class="nav-link"
                                        @if (request()->routeIs('admin.admin-users.*')) aria-current="page" @endif>
                                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M17 11a3 3 0 1 0-2-5.2M18 14a5 5 0 0 1 3 4.6V20"/>
                                        </svg>
                                        <span class="nav-label">Admin users</span>
                                    </a>
                                    <a href="{{ route('admin.admin-users.create') }}"
                                        class="nav-create-link"
                                        title="Create admin user" aria-label="Create admin user">
                                        <i data-lucide="plus" aria-hidden="true"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="nav-stack">
                            <div class="nav-group">
                                <p class="nav-label nav-section-title">Sales</p>
                                <div @class(['nav-link-row', 'is-active' => request()->routeIs('tenant.contacts.*')])>
                                    <a href="{{ route('tenant.contacts.index') }}"
                                        class="nav-link"
                                        @if (request()->routeIs('tenant.contacts.*')) aria-current="page" @endif>
                                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 7a3 3 0 0 1 0 6M18 15a5 5 0 0 1 3 4.6V20"/>
                                        </svg>
                                        <span class="nav-label">Contacts</span>
                                    </a>
                                    <a href="{{ route('tenant.contacts.create') }}"
                                        class="nav-create-link"
                                        title="Create contact" aria-label="Create contact">
                                        <i data-lucide="plus" aria-hidden="true"></i>
                                    </a>
                                </div>
                                <div @class(['nav-link-row', 'is-active' => request()->routeIs('tenant.sales-orders.*')])>
                                    <a href="{{ route('tenant.sales-orders.index') }}"
                                        class="nav-link"
                                        @if (request()->routeIs('tenant.sales-orders.*')) aria-current="page" @endif>
                                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path d="M5 3h14v18l-3-2-4 2-4-2-3 2z"/><path d="M8 8h8M8 12h8M8 16h5"/>
                                        </svg>
                                        <span class="nav-label">Sales orders</span>
                                    </a>
                                    <a href="{{ route('tenant.sales-orders.create') }}"
                                        class="nav-create-link"
                                        title="Create sales order" aria-label="Create sales order">
                                        <i data-lucide="plus" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="nav-group">
                                <p class="nav-label nav-section-title">Engineering</p>
                                <div @class(['nav-link-row', 'is-active' => request()->routeIs('tenant.datasheets.*')])>
                                    <a href="{{ route('tenant.datasheets.index') }}"
                                        class="nav-link"
                                        @if (request()->routeIs('tenant.datasheets.*')) aria-current="page" @endif>
                                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>
                                        </svg>
                                        <span class="nav-label">Datasheets</span>
                                    </a>
                                    <a href="{{ route('tenant.datasheets.create') }}"
                                        class="nav-create-link"
                                        title="Create datasheet" aria-label="Create datasheet">
                                        <i data-lucide="plus" aria-hidden="true"></i>
                                    </a>
                                </div>
                                @if ($user->role === 'admin')
                                    <div @class(['nav-link-row', 'is-active' => request()->routeIs('tenant.materials.*')])>
                                        <a href="{{ route('tenant.materials.index') }}"
                                            class="nav-link"
                                            @if (request()->routeIs('tenant.materials.*')) aria-current="page" @endif>
                                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path d="M4 7h16M4 12h16M4 17h16"/><circle cx="8" cy="7" r="2"/><circle cx="16" cy="12" r="2"/>
                                            </svg>
                                            <span class="nav-label">Materials</span>
                                        </a>
                                        <a href="{{ route('tenant.materials.create') }}"
                                            class="nav-create-link"
                                            title="Create material" aria-label="Create material">
                                            <i data-lucide="plus" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                    <div @class(['nav-link-row', 'is-active' => request()->routeIs('tenant.valve-models.*')])>
                                        <a href="{{ route('tenant.valve-models.index') }}"
                                            class="nav-link"
                                            @if (request()->routeIs('tenant.valve-models.*')) aria-current="page" @endif>
                                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                                            </svg>
                                            <span class="nav-label">Valve models</span>
                                        </a>
                                        <a href="{{ route('tenant.valve-models.create') }}"
                                            class="nav-create-link"
                                            title="Create valve model" aria-label="Create valve model">
                                            <i data-lucide="plus" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                @endif
                            </div>
                            <div class="nav-group">
                                <p class="nav-label nav-section-title">Procurement</p>
                                <div @class(['nav-link-row', 'is-active' => request()->routeIs('tenant.purchase-orders.*')])>
                                    <a href="{{ route('tenant.purchase-orders.index') }}"
                                        class="nav-link"
                                        @if (request()->routeIs('tenant.purchase-orders.*')) aria-current="page" @endif>
                                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path d="M4 5h16v14H4z"/><path d="M8 9h8M8 13h5M16 17h2"/>
                                        </svg>
                                        <span class="nav-label">Purchase orders</span>
                                    </a>
                                    <a href="{{ route('tenant.purchase-orders.create') }}"
                                        class="nav-create-link"
                                        title="Create purchase order" aria-label="Create purchase order">
                                        <i data-lucide="plus" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="nav-group">
                                <p class="nav-label nav-section-title">Reports</p>
                                <a href="{{ route('tenant.reports.orders.index') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.reports.orders.index')])
                                    @if (request()->routeIs('tenant.reports.orders.index')) aria-current="page" @endif>
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <path d="M3 3v18h18"/><path d="M7 15v-4M12 15V7M17 15v-7"/>
                                    </svg>
                                    <span class="nav-label">Overview &amp; Schedule</span>
                                </a>
                                <a href="{{ route('tenant.reports.orders.sales') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.reports.orders.sales')])
                                    @if (request()->routeIs('tenant.reports.orders.sales')) aria-current="page" @endif>
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <path d="M5 3h14v18l-3-2-4 2-4-2-3 2z"/><path d="M8 8h8M8 12h8M8 16h5"/>
                                    </svg>
                                    <span class="nav-label">Sales Analytics</span>
                                </a>
                                <a href="{{ route('tenant.reports.orders.procurement') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.reports.orders.procurement')])
                                    @if (request()->routeIs('tenant.reports.orders.procurement')) aria-current="page" @endif>
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <path d="M4 5h16v14H4z"/><path d="M8 9h8M8 13h5M16 17h2"/>
                                    </svg>
                                    <span class="nav-label">Procurement Analytics</span>
                                </a>
                                <a href="{{ route('tenant.reports.orders.cross-order') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.reports.orders.cross-order')])
                                    @if (request()->routeIs('tenant.reports.orders.cross-order')) aria-current="page" @endif>
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <path d="M3 3v18h18"/><path d="M7 15v-4M12 15V7M17 15v-7"/>
                                    </svg>
                                    <span class="nav-label">Cross-Order &amp; Links</span>
                                </a>
                                <a href="{{ route('tenant.reports.orders.delivery-receiving') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.reports.orders.delivery-receiving')])
                                    @if (request()->routeIs('tenant.reports.orders.delivery-receiving')) aria-current="page" @endif>
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <path d="M3 8h13v8H3zM16 11h3l2 2v3h-5z"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>
                                    </svg>
                                    <span class="nav-label">Delivery &amp; Receiving</span>
                                </a>
                            </div>
                            @if ($user->role === 'admin')
                                <div class="nav-group">
                                    <p class="nav-label nav-section-title">Settings</p>
                                    <a href="{{ route('tenant.settings.edit') }}"
                                        @class(['nav-link', 'is-active' => request()->routeIs('tenant.settings.*')])
                                        @if (request()->routeIs('tenant.settings.*')) aria-current="page" @endif>
                                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.42 1.42-.06-.06A1.7 1.7 0 0 0 16.4 18l-.09.05V22h-2v-4.95l-.09-.05a1.7 1.7 0 0 0-1.88.34l-.06.06-1.42-1.42.06-.06A1.7 1.7 0 0 0 11.26 15H7v-2h4.26a1.7 1.7 0 0 0 1.88-1.34l.06-.06-1.42-1.42-.06.06A1.7 1.7 0 0 0 10.6 12H7v-2h3.6a1.7 1.7 0 0 0 1.88-1.34l.06-.06-1.42-1.42.06-.06A1.7 1.7 0 0 0 12.6 6H16v2h-3.4a1.7 1.7 0 0 0-.34 1.88l.06.06 1.42 1.42.06-.06A1.7 1.7 0 0 0 14.4 12H19v2h-4.6a1.7 1.7 0 0 0-1.88 1.34l-.06.06 1.42 1.42.06-.06A1.7 1.7 0 0 0 15.6 18H19v-2h-3.4a1.7 1.7 0 0 0-.34-1.88l-.06-.06L13.78 12.64"/>
                                        </svg>
                                        <span class="nav-label">Company settings</span>
                                    </a>
                                    <div @class(['nav-link-row', 'is-active' => request()->routeIs('tenant.tax-groups.*')])>
                                        <a href="{{ route('tenant.tax-groups.index') }}"
                                            class="nav-link"
                                            @if (request()->routeIs('tenant.tax-groups.*')) aria-current="page" @endif>
                                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path d="M9 14 15 8"/><circle cx="9.5" cy="8.5" r="1"/><circle cx="14.5" cy="13.5" r="1"/><path d="M4 5h16v14H4z"/>
                                            </svg>
                                            <span class="nav-label">Tax configuration</span>
                                        </a>
                                        <a href="{{ route('tenant.tax-groups.create') }}"
                                            class="nav-create-link"
                                            title="Create tax group" aria-label="Create tax group">
                                            <i data-lucide="plus" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </nav>
            </div>

            <div class="sidebar-footer">
                <button id="collapseBtn" type="button" aria-expanded="true" class="collapse-button">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"/><path d="M9 12h11"/>
                    </svg>
                    <span class="collapse-label">Collapse</span>
                </button>
            </div>
        </aside>
        @endunless

        <div class="app-content">
            @unless ($focusEditor)
            <header class="app-header">
                <div class="app-header-left">
                    <button id="mobileMenuBtn" type="button" aria-label="Open navigation" aria-expanded="false" class="mobile-menu-btn">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="app-breadcrumb">
                        <span>{{ $adminMode ? 'Administration' : ($tenant->company_name ?? 'Workspace') }}</span>
                        <span class="app-breadcrumb-sep">/</span>
                        <span class="app-breadcrumb-current">{{ $pageTitle }}</span>
                    </div>
                </div>
                <div class="app-header-right">
                    <div class="app-user-meta">
                        <p class="app-user-name">{{ $user->name }}</p>
                        <p class="app-user-role">{{ $adminMode ? ($user->isSuperAdmin() ? 'Super Admin' : 'Sales') : ucfirst($user->role) }}</p>
                    </div>
                    <span class="app-avatar" aria-hidden="true">
                        {{ collect(explode(' ', $user->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join('') }}
                    </span>
                    <form method="POST" action="{{ $adminMode ? route('admin.logout') : route('logout') }}">
                        @csrf
                        <button type="submit" class="app-signout-btn">Sign out</button>
                    </form>
                </div>
            </header>
            @endunless

            <main class="app-main">
                {{ $slot }}
                @unless ($focusEditor)
                <footer class="app-footer">ValveTDS · Technical documentation made simple</footer>
                @endunless
            </main>
        </div>
    </div>
    @unless ($focusEditor)
    <div id="mobileBackdrop" class="mobile-backdrop hidden"></div>
    @endunless
    @stack('scripts')
</body>
</html>
