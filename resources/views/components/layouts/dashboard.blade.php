@php
    $focusEditor = $focusEditor ?? false;
    $reportsActive = request()->routeIs('tenant.reports.orders.*');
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
                <div class="brand-main">
                    <span class="brand-mark">
                        <i data-lucide="sliders-horizontal" class="nav-icon" aria-hidden="true"></i>
                    </span>
                    <span class="brand-label">ValveTDS</span>
                </div>
                <button id="mobileCloseBtn" type="button" class="mobile-close-btn" aria-label="Close navigation">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </div>

            <div class="sidebar-scroll">
                <nav class="nav-stack" aria-label="Main navigation">
                    <div class="nav-group">
                        <p class="nav-label nav-section-title">Overview</p>
                        <a href="{{ $adminMode ? route('admin.dashboard') : route('dashboard') }}"
                            @class(['nav-link', 'is-active' => request()->routeIs('admin.dashboard', 'dashboard')])
                            title="Dashboard"
                            @if (request()->routeIs('admin.dashboard', 'dashboard')) aria-current="page" @endif>
                            <i data-lucide="layout-dashboard" class="nav-icon" aria-hidden="true"></i>
                            <span class="nav-label">Dashboard</span>
                        </a>
                    </div>
                    @if ($adminMode)
                        @php
                            $tenantsActive = request()->routeIs('admin.tenants.*');
                            $plansActive = request()->routeIs('admin.plans.*');
                            $adminUsersActive = request()->routeIs('admin.admin-users.*');
                        @endphp
                        <div class="nav-group">
                            <p class="nav-label nav-section-title">Administration</p>

                            <div class="nav-item">
                                <button type="button"
                                    @class(['nav-link nav-parent', 'has-active' => $tenantsActive])
                                    data-nav-sub-toggle="sub-tenants"
                                    data-has-active="{{ $tenantsActive ? 'true' : 'false' }}"
                                    data-default-url="{{ route('admin.tenants.index') }}"
                                    aria-expanded="{{ $tenantsActive ? 'true' : 'false' }}"
                                    aria-controls="sub-tenants"
                                    title="Tenants">
                                    <i data-lucide="building-2" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label nav-parent-label">Tenants</span>
                                    <i data-lucide="chevron-down" class="nav-label nav-sub-chevron" aria-hidden="true"></i>
                                </button>
                                <div id="sub-tenants" @class(['nav-submenu', 'is-collapsed' => ! $tenantsActive])>
                                    <a href="{{ route('admin.tenants.index') }}"
                                        @class(['nav-sublink', 'is-active' => request()->routeIs('admin.tenants.index', 'admin.tenants.edit', 'admin.tenants.billing.*', 'admin.tenants.metrics')])
                                        @if (request()->routeIs('admin.tenants.index')) aria-current="page" @endif>All tenants</a>
                                    <a href="{{ route('admin.tenants.create') }}"
                                        @class(['nav-sublink', 'is-active' => request()->routeIs('admin.tenants.create')])
                                        @if (request()->routeIs('admin.tenants.create')) aria-current="page" @endif>Add tenant</a>
                                </div>
                            </div>

                            @if ($user->isSuperAdmin())
                                <div class="nav-item">
                                    <button type="button"
                                        @class(['nav-link nav-parent', 'has-active' => $plansActive])
                                        data-nav-sub-toggle="sub-plans"
                                        data-has-active="{{ $plansActive ? 'true' : 'false' }}"
                                        data-default-url="{{ route('admin.plans.index') }}"
                                        aria-expanded="{{ $plansActive ? 'true' : 'false' }}"
                                        aria-controls="sub-plans"
                                        title="Plans">
                                        <i data-lucide="credit-card" class="nav-icon" aria-hidden="true"></i>
                                        <span class="nav-label nav-parent-label">Plans</span>
                                        <i data-lucide="chevron-down" class="nav-label nav-sub-chevron" aria-hidden="true"></i>
                                    </button>
                                    <div id="sub-plans" @class(['nav-submenu', 'is-collapsed' => ! $plansActive])>
                                        <a href="{{ route('admin.plans.index') }}"
                                            @class(['nav-sublink', 'is-active' => request()->routeIs('admin.plans.index', 'admin.plans.edit')])
                                            @if (request()->routeIs('admin.plans.index')) aria-current="page" @endif>All plans</a>
                                        <a href="{{ route('admin.plans.create') }}"
                                            @class(['nav-sublink', 'is-active' => request()->routeIs('admin.plans.create')])
                                            @if (request()->routeIs('admin.plans.create')) aria-current="page" @endif>Add plan</a>
                                    </div>
                                </div>

                                <div class="nav-item">
                                    <button type="button"
                                        @class(['nav-link nav-parent', 'has-active' => $adminUsersActive])
                                        data-nav-sub-toggle="sub-admin-users"
                                        data-has-active="{{ $adminUsersActive ? 'true' : 'false' }}"
                                        data-default-url="{{ route('admin.admin-users.index') }}"
                                        aria-expanded="{{ $adminUsersActive ? 'true' : 'false' }}"
                                        aria-controls="sub-admin-users"
                                        title="Admin users">
                                        <i data-lucide="users" class="nav-icon" aria-hidden="true"></i>
                                        <span class="nav-label nav-parent-label">Admin users</span>
                                        <i data-lucide="chevron-down" class="nav-label nav-sub-chevron" aria-hidden="true"></i>
                                    </button>
                                    <div id="sub-admin-users" @class(['nav-submenu', 'is-collapsed' => ! $adminUsersActive])>
                                        <a href="{{ route('admin.admin-users.index') }}"
                                            @class(['nav-sublink', 'is-active' => request()->routeIs('admin.admin-users.index', 'admin.admin-users.edit')])
                                            @if (request()->routeIs('admin.admin-users.index')) aria-current="page" @endif>All admin users</a>
                                        <a href="{{ route('admin.admin-users.create') }}"
                                            @class(['nav-sublink', 'is-active' => request()->routeIs('admin.admin-users.create')])
                                            @if (request()->routeIs('admin.admin-users.create')) aria-current="page" @endif>Add admin user</a>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        @php
                            $contactsActive = request()->routeIs('tenant.contacts.*');
                            $salesOrdersActive = request()->routeIs('tenant.sales-orders.*');
                            $datasheetsActive = request()->routeIs('tenant.datasheets.*');
                            $materialsActive = request()->routeIs('tenant.materials.*');
                            $valveModelsActive = request()->routeIs('tenant.valve-models.*');
                            $purchaseOrdersActive = request()->routeIs('tenant.purchase-orders.*');
                            $taxGroupsActive = request()->routeIs('tenant.tax-groups.*');
                        @endphp
                        <div class="nav-group">
                            <p class="nav-label nav-section-title">Sales</p>

                            <div class="nav-item">
                                <button type="button"
                                    @class(['nav-link nav-parent', 'has-active' => $contactsActive])
                                    data-nav-sub-toggle="sub-contacts"
                                    data-has-active="{{ $contactsActive ? 'true' : 'false' }}"
                                    data-default-url="{{ route('tenant.contacts.index') }}"
                                    aria-expanded="{{ $contactsActive ? 'true' : 'false' }}"
                                    aria-controls="sub-contacts"
                                    title="Contacts">
                                    <i data-lucide="users" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label nav-parent-label">Contacts</span>
                                    <i data-lucide="chevron-down" class="nav-label nav-sub-chevron" aria-hidden="true"></i>
                                </button>
                                <div id="sub-contacts" @class(['nav-submenu', 'is-collapsed' => ! $contactsActive])>
                                    <a href="{{ route('tenant.contacts.index') }}"
                                        @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.contacts.index', 'tenant.contacts.show', 'tenant.contacts.edit')])
                                        @if (request()->routeIs('tenant.contacts.index')) aria-current="page" @endif>All contacts</a>
                                    <a href="{{ route('tenant.contacts.create') }}"
                                        @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.contacts.create')])
                                        @if (request()->routeIs('tenant.contacts.create')) aria-current="page" @endif>Add contact</a>
                                </div>
                            </div>

                            <div class="nav-item">
                                <button type="button"
                                    @class(['nav-link nav-parent', 'has-active' => $salesOrdersActive])
                                    data-nav-sub-toggle="sub-sales-orders"
                                    data-has-active="{{ $salesOrdersActive ? 'true' : 'false' }}"
                                    data-default-url="{{ route('tenant.sales-orders.index') }}"
                                    aria-expanded="{{ $salesOrdersActive ? 'true' : 'false' }}"
                                    aria-controls="sub-sales-orders"
                                    title="Sales orders">
                                    <i data-lucide="receipt-text" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label nav-parent-label">Sales orders</span>
                                    <i data-lucide="chevron-down" class="nav-label nav-sub-chevron" aria-hidden="true"></i>
                                </button>
                                <div id="sub-sales-orders" @class(['nav-submenu', 'is-collapsed' => ! $salesOrdersActive])>
                                    <a href="{{ route('tenant.sales-orders.index') }}"
                                        @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.sales-orders.index', 'tenant.sales-orders.show', 'tenant.sales-orders.edit')])
                                        @if (request()->routeIs('tenant.sales-orders.index')) aria-current="page" @endif>All sales orders</a>
                                    <a href="{{ route('tenant.sales-orders.create') }}"
                                        @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.sales-orders.create')])
                                        @if (request()->routeIs('tenant.sales-orders.create')) aria-current="page" @endif>New sales order</a>
                                </div>
                            </div>
                        </div>

                        <div class="nav-group">
                            <p class="nav-label nav-section-title">Engineering</p>

                            <div class="nav-item">
                                <button type="button"
                                    @class(['nav-link nav-parent', 'has-active' => $datasheetsActive])
                                    data-nav-sub-toggle="sub-datasheets"
                                    data-has-active="{{ $datasheetsActive ? 'true' : 'false' }}"
                                    data-default-url="{{ route('tenant.datasheets.index') }}"
                                    aria-expanded="{{ $datasheetsActive ? 'true' : 'false' }}"
                                    aria-controls="sub-datasheets"
                                    title="Datasheets">
                                    <i data-lucide="file-spreadsheet" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label nav-parent-label">Datasheets</span>
                                    <i data-lucide="chevron-down" class="nav-label nav-sub-chevron" aria-hidden="true"></i>
                                </button>
                                <div id="sub-datasheets" @class(['nav-submenu', 'is-collapsed' => ! $datasheetsActive])>
                                    <a href="{{ route('tenant.datasheets.index') }}"
                                        @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.datasheets.index')])
                                        @if (request()->routeIs('tenant.datasheets.index')) aria-current="page" @endif>All datasheets</a>
                                    <a href="{{ route('tenant.datasheets.create') }}"
                                        @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.datasheets.create', 'tenant.datasheets.editor')])
                                        @if (request()->routeIs('tenant.datasheets.create')) aria-current="page" @endif>Create datasheet</a>
                                </div>
                            </div>

                            @if ($user->role === 'admin')
                                <div class="nav-item">
                                    <button type="button"
                                        @class(['nav-link nav-parent', 'has-active' => $materialsActive])
                                        data-nav-sub-toggle="sub-materials"
                                        data-has-active="{{ $materialsActive ? 'true' : 'false' }}"
                                        data-default-url="{{ route('tenant.materials.index') }}"
                                        aria-expanded="{{ $materialsActive ? 'true' : 'false' }}"
                                        aria-controls="sub-materials"
                                        title="Materials">
                                        <i data-lucide="box" class="nav-icon" aria-hidden="true"></i>
                                        <span class="nav-label nav-parent-label">Materials</span>
                                        <i data-lucide="chevron-down" class="nav-label nav-sub-chevron" aria-hidden="true"></i>
                                    </button>
                                    <div id="sub-materials" @class(['nav-submenu', 'is-collapsed' => ! $materialsActive])>
                                        <a href="{{ route('tenant.materials.index') }}"
                                            @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.materials.index', 'tenant.materials.edit')])
                                            @if (request()->routeIs('tenant.materials.index')) aria-current="page" @endif>All materials</a>
                                        <a href="{{ route('tenant.materials.create') }}"
                                            @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.materials.create')])
                                            @if (request()->routeIs('tenant.materials.create')) aria-current="page" @endif>Add material</a>
                                    </div>
                                </div>

                                <div class="nav-item">
                                    <button type="button"
                                        @class(['nav-link nav-parent', 'has-active' => $valveModelsActive])
                                        data-nav-sub-toggle="sub-valve-models"
                                        data-has-active="{{ $valveModelsActive ? 'true' : 'false' }}"
                                        data-default-url="{{ route('tenant.valve-models.index') }}"
                                        aria-expanded="{{ $valveModelsActive ? 'true' : 'false' }}"
                                        aria-controls="sub-valve-models"
                                        title="Valve models">
                                        <i data-lucide="sliders-horizontal" class="nav-icon" aria-hidden="true"></i>
                                        <span class="nav-label nav-parent-label">Valve models</span>
                                        <i data-lucide="chevron-down" class="nav-label nav-sub-chevron" aria-hidden="true"></i>
                                    </button>
                                    <div id="sub-valve-models" @class(['nav-submenu', 'is-collapsed' => ! $valveModelsActive])>
                                        <a href="{{ route('tenant.valve-models.index') }}"
                                            @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.valve-models.index', 'tenant.valve-models.show', 'tenant.valve-models.edit')])
                                            @if (request()->routeIs('tenant.valve-models.index')) aria-current="page" @endif>All valve models</a>
                                        <a href="{{ route('tenant.valve-models.create') }}"
                                            @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.valve-models.create')])
                                            @if (request()->routeIs('tenant.valve-models.create')) aria-current="page" @endif>Add valve model</a>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="nav-group">
                            <p class="nav-label nav-section-title">Procurement</p>
                            <div class="nav-item">
                                <button type="button"
                                    @class(['nav-link nav-parent', 'has-active' => $purchaseOrdersActive])
                                    data-nav-sub-toggle="sub-purchase-orders"
                                    data-has-active="{{ $purchaseOrdersActive ? 'true' : 'false' }}"
                                    data-default-url="{{ route('tenant.purchase-orders.index') }}"
                                    aria-expanded="{{ $purchaseOrdersActive ? 'true' : 'false' }}"
                                    aria-controls="sub-purchase-orders"
                                    title="Purchase orders">
                                    <i data-lucide="shopping-cart" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label nav-parent-label">Purchase orders</span>
                                    <i data-lucide="chevron-down" class="nav-label nav-sub-chevron" aria-hidden="true"></i>
                                </button>
                                <div id="sub-purchase-orders" @class(['nav-submenu', 'is-collapsed' => ! $purchaseOrdersActive])>
                                    <a href="{{ route('tenant.purchase-orders.index') }}"
                                        @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.purchase-orders.index', 'tenant.purchase-orders.show', 'tenant.purchase-orders.edit')])
                                        @if (request()->routeIs('tenant.purchase-orders.index')) aria-current="page" @endif>All purchase orders</a>
                                    <a href="{{ route('tenant.purchase-orders.create') }}"
                                        @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.purchase-orders.create')])
                                        @if (request()->routeIs('tenant.purchase-orders.create')) aria-current="page" @endif>New purchase order</a>
                                </div>
                            </div>
                        </div>

                        <div class="nav-group">
                            <button type="button"
                                class="nav-label nav-group-toggle"
                                data-nav-group-toggle="nav-reports-panel"
                                data-has-active="{{ $reportsActive ? 'true' : 'false' }}"
                                aria-expanded="true"
                                aria-controls="nav-reports-panel">
                                <span>Reports</span>
                                <i data-lucide="chevron-down" class="nav-group-chevron" aria-hidden="true"></i>
                            </button>
                            <div id="nav-reports-panel" class="nav-group-panel">
                                <a href="{{ route('tenant.reports.orders.index') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.reports.orders.index')])
                                    title="Overview & schedule"
                                    @if (request()->routeIs('tenant.reports.orders.index')) aria-current="page" @endif>
                                    <i data-lucide="bar-chart-3" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label">Overview &amp; schedule</span>
                                </a>
                                <a href="{{ route('tenant.reports.orders.sales') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.reports.orders.sales')])
                                    title="Sales analytics"
                                    @if (request()->routeIs('tenant.reports.orders.sales')) aria-current="page" @endif>
                                    <i data-lucide="trending-up" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label">Sales analytics</span>
                                </a>
                                <a href="{{ route('tenant.reports.orders.procurement') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.reports.orders.procurement')])
                                    title="Purchase analytics"
                                    @if (request()->routeIs('tenant.reports.orders.procurement')) aria-current="page" @endif>
                                    <i data-lucide="file-text" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label">Purchase analytics</span>
                                </a>
                                <a href="{{ route('tenant.reports.orders.cross-order') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.reports.orders.cross-order')])
                                    title="Linked orders"
                                    @if (request()->routeIs('tenant.reports.orders.cross-order')) aria-current="page" @endif>
                                    <i data-lucide="git-compare-arrows" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label">Linked orders</span>
                                </a>
                                <a href="{{ route('tenant.reports.orders.delivery-receiving') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.reports.orders.delivery-receiving')])
                                    title="Delivery & receiving"
                                    @if (request()->routeIs('tenant.reports.orders.delivery-receiving')) aria-current="page" @endif>
                                    <i data-lucide="truck" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label">Delivery &amp; receiving</span>
                                </a>
                            </div>
                        </div>

                        @if ($user->role === 'admin')
                            <div class="nav-group">
                                <p class="nav-label nav-section-title">Settings</p>
                                <a href="{{ route('tenant.settings.edit') }}"
                                    @class(['nav-link', 'is-active' => request()->routeIs('tenant.settings.*')])
                                    title="Company settings"
                                    @if (request()->routeIs('tenant.settings.*')) aria-current="page" @endif>
                                    <i data-lucide="settings" class="nav-icon" aria-hidden="true"></i>
                                    <span class="nav-label">Company settings</span>
                                </a>
                                <div class="nav-item">
                                    <button type="button"
                                        @class(['nav-link nav-parent', 'has-active' => $taxGroupsActive])
                                        data-nav-sub-toggle="sub-tax-groups"
                                        data-has-active="{{ $taxGroupsActive ? 'true' : 'false' }}"
                                        data-default-url="{{ route('tenant.tax-groups.index') }}"
                                        aria-expanded="{{ $taxGroupsActive ? 'true' : 'false' }}"
                                        aria-controls="sub-tax-groups"
                                        title="Tax configuration">
                                        <i data-lucide="percent" class="nav-icon" aria-hidden="true"></i>
                                        <span class="nav-label nav-parent-label">Tax configuration</span>
                                        <i data-lucide="chevron-down" class="nav-label nav-sub-chevron" aria-hidden="true"></i>
                                    </button>
                                    <div id="sub-tax-groups" @class(['nav-submenu', 'is-collapsed' => ! $taxGroupsActive])>
                                        <a href="{{ route('tenant.tax-groups.index') }}"
                                            @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.tax-groups.index', 'tenant.tax-groups.edit')])
                                            @if (request()->routeIs('tenant.tax-groups.index')) aria-current="page" @endif>All tax groups</a>
                                        <a href="{{ route('tenant.tax-groups.create') }}"
                                            @class(['nav-sublink', 'is-active' => request()->routeIs('tenant.tax-groups.create')])
                                            @if (request()->routeIs('tenant.tax-groups.create')) aria-current="page" @endif>Add tax group</a>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endif
                </nav>
            </div>
        </aside>
        @endunless

        <div class="app-content">
            @unless ($focusEditor)
            <header class="app-header">
                <div class="app-header-left">
                    <button id="mobileMenuBtn" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="sidebar" class="mobile-menu-btn">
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
