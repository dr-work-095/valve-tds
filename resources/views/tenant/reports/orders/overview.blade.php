@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports — Overview'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        @include('tenant.reports.orders.partials.header-and-filters')

        {{-- Overview report tabs (small titles) --}}
        <div class="tabs-bar tabs-bar--flush">
            <nav class="tabs-list" role="tablist" aria-label="Overview reports">
                <button id="overview-execution-pipeline-tab" type="button" role="tab" aria-selected="true" aria-controls="overview-execution-pipeline-panel" data-overview-tab="execution-pipeline" title="Sales orders: work progress" class="tab-btn is-active">
                    <span>Work progress</span>
                </button>
                <button id="overview-due-sales-tab" type="button" role="tab" aria-selected="false" aria-controls="overview-due-sales-panel" data-overview-tab="due-sales" tabindex="-1" title="Sales delivery dates" class="tab-btn">
                    <span>Delivery dates</span>
                </button>
                <button id="overview-due-purchases-tab" type="button" role="tab" aria-selected="false" aria-controls="overview-due-purchases-panel" data-overview-tab="due-purchases" tabindex="-1" title="Purchase delivery dates" class="tab-btn">
                    <span>Purchase dates</span>
                </button>
                <button id="overview-draft-aging-tab" type="button" role="tab" aria-selected="false" aria-controls="overview-draft-aging-panel" data-overview-tab="draft-aging" tabindex="-1" title="Draft orders waiting for approval" class="tab-btn">
                    <span>Waiting for approval</span>
                </button>
            </nav>
        </div>

        <div>
            {{-- A3b: Sales Order Execution Pipeline --}}
            <section id="overview-execution-pipeline-panel" role="tabpanel" aria-labelledby="overview-execution-pipeline-tab" data-overview-panel="execution-pipeline" tabindex="0" class="report-section">
                <div class="report-head-row">
                    <h2 class="report-heading">Sales work progress</h2>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'execution-pipeline'])) }}" class="report-export-link">Export CSV</a>
                </div>
                <dl class="report-kpi-grid report-kpi-grid--2" aria-label="Sales work progress">
                    <div>
                        <p class="kpi-label">Approved sales<x-metric-help text="Total value of all approved sales orders. Draft and cancelled orders are not counted." /></p>
                        <p class="kpi-value">{{ $money($kpis['confirmed_sales_value']) }}</p>
                        <p class="kpi-sub">{{ $kpis['confirmed_sales_count'] }} sales orders ({{ $kpis['open_confirmed_count'] }} open / {{ $kpis['fulfilled_sales_count'] }} sent)</p>
                    </div>
                    <div>
                        <p class="kpi-label">Orders waiting for purchase<x-metric-help text="Open sales orders that need items from outside suppliers. No purchase order is made for these items yet." /></p>
                        <p class="kpi-value {{ $kpis['uncovered_so_count'] > 0 ? 'kpi-value--warning' : '' }}">{{ number_format($kpis['uncovered_so_count']) }}</p>
                        <p class="kpi-sub">Value {{ $money($kpis['uncovered_so_value']) }}</p>
                    </div>
                </dl>

                <dl class="report-cycle-strip">
                    <div>
                        <dt>Ready to send<x-metric-help text="Orders that are ready and waiting to be sent to the customer. The value is their total amount." /></dt>
                        <dd>{{ $pipeline['dispatch_queue_count'] }} orders · {{ $money($pipeline['dispatch_queue_value']) }}</dd>
                    </div>
                    <div>
                        <dt>On hold % / Cancelled %<x-metric-help text="Out of all orders except drafts, this shows the percentage kept on hold and the percentage cancelled." /></dt>
                        <dd>{{ $pipeline['hold_rate'] }}% / {{ $pipeline['cancellation_rate'] }}%</dd>
                    </div>
                    <div>
                        <dt>Approval to production start<x-metric-help text="Average days from approval to production start. A dash means no order has reached this stage yet." /></dt>
                        <dd>{{ $pipeline['cycle_times']['approved_to_in_production'] !== null ? $pipeline['cycle_times']['approved_to_in_production'].' d' : '—' }}</dd>
                    </div>
                    <div>
                        <dt>Production time<x-metric-help text="Average days taken to complete production once it starts. A dash means no order has completed production yet." /></dt>
                        <dd>{{ $pipeline['cycle_times']['in_production_to_completed'] !== null ? $pipeline['cycle_times']['in_production_to_completed'].' d' : '—' }}</dd>
                    </div>
                    <div>
                        <dt>Production done to ready to send<x-metric-help text="Average days from production complete to ready to send. A dash means no order has reached this stage yet." /></dt>
                        <dd>{{ $pipeline['cycle_times']['completed_to_ready'] !== null ? $pipeline['cycle_times']['completed_to_ready'].' d' : '—' }}</dd>
                    </div>
                    <div>
                        <dt>Ready to sent<x-metric-help text="Average days from ready to actually sent. A dash means no order has been sent yet." /></dt>
                        <dd>{{ $pipeline['cycle_times']['ready_to_dispatched'] !== null ? $pipeline['cycle_times']['ready_to_dispatched'].' d' : '—' }}</dd>
                    </div>
                </dl>

                <div class="report-table-wrap">
                    <table class="data-table data-table--min-640 data-table--report">
                        <thead>
                            <tr>
                                <th>Step</th>
                                <th class="text-right">Orders</th>
                                <th class="text-right">Total value</th>
                                <th class="text-right">Average days in step</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pipeline['funnel'] as $stage)
                                <tr>
                                    <td><span class="{{ $stage['badge_classes'] }}">{{ $stage['label'] }}</span></td>
                                    <td class="text-right tabular-nums">{{ number_format($stage['count']) }}</td>
                                    <td class="text-right font-medium tabular-nums">{{ $money($stage['value']) }}</td>
                                    <td class="text-right tabular-nums">{{ $stage['avg_days'] }} d</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($pipeline['on_hold_orders']->isNotEmpty())
                    <div class="mt-5">
                        <div class="report-section-head">
                            <h3 class="report-subheading report-subheading--warning">Orders on hold ({{ $pipeline['on_hold_orders']->count() }})</h3>
                            <p class="text-xs text-muted">
                                Waiting for: 0–2 days ({{ $pipeline['hold_buckets']['0–2 days'] }}) · 3–7 days ({{ $pipeline['hold_buckets']['3–7 days'] }}) · 8–14 days ({{ $pipeline['hold_buckets']['8–14 days'] }}) · 15+ days ({{ $pipeline['hold_buckets']['15+ days'] }})
                            </p>
                        </div>
                        <div class="report-table-wrap mt-2">
                            <table class="data-table data-table--min-780 data-table--report-sm">
                                <thead>
                                    <tr>
                                        <th>Sales order no.</th>
                                        <th>Customer</th>
                                        <th>Customer delivery date</th>
                                        <th class="text-right">Days on hold</th>
                                        <th class="text-right">Value</th>
                                        <th>Last note</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pipeline['on_hold_orders'] as $hold)
                                        <tr>
                                            <td><a href="{{ route('tenant.sales-orders.show', $hold['id']) }}" class="text-link font-medium">{{ $hold['order_number'] }}</a></td>
                                            <td>{{ $hold['customer_name'] }}</td>
                                            <td class="{{ $hold['is_overdue'] ? 'font-semibold text-danger' : '' }}">{{ $hold['requested_delivery_date'] }}</td>
                                            <td class="text-right tabular-nums">{{ $hold['days_in_status'] }} d</td>
                                            <td class="text-right tabular-nums">{{ $money($hold['grand_total']) }}</td>
                                            <td class="text-muted">{{ $hold['last_note'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </section>

            {{-- A1: Due & Overdue Sales Delivery Schedule --}}
            <section id="overview-due-sales-panel" role="tabpanel" aria-labelledby="overview-due-sales-tab" data-overview-panel="due-sales" tabindex="0" class="report-section hidden" hidden>
                <div class="report-head-row">
                    <h2 class="report-heading">Sales delivery dates</h2>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'due-sales'])) }}" class="report-export-link">Export CSV</a>
                </div>
                <dl class="report-kpi-grid report-kpi-grid--2" aria-label="Sales delivery dates">
                    <div>
                        <p class="kpi-label">Total items due<x-metric-help text="Number of open sales order items due for delivery, and their total value. One “item” means one line in an order." /></p>
                        <p class="kpi-value">{{ number_format($dueSales['total_count']) }}</p>
                        <p class="kpi-sub">items · {{ $money($dueSales['total_value']) }}</p>
                    </div>
                    <div>
                        <p class="kpi-label">Late sales items<x-metric-help text="Sales order items whose delivery date has passed but are still not delivered. The value is their total amount." /></p>
                        <p class="kpi-value {{ $kpis['overdue_sales_count'] > 0 ? 'kpi-value--danger' : '' }}">{{ number_format($kpis['overdue_sales_count']) }}</p>
                        <p class="kpi-sub">Value {{ $money($kpis['overdue_sales_value']) }}</p>
                    </div>
                </dl>
                <div class="report-table-wrap">
                    <table class="data-table data-table--min-920 data-table--report">
                        <thead>
                            <tr>
                                <th>Sales order no.</th>
                                <th>Status</th>
                                <th>Customer</th>
                                <th>Item</th>
                                <th>How item will be made</th>
                                <th class="text-right">Quantity</th>
                                <th>Delivery date</th>
                                <th>On time?</th>
                                <th class="text-right">Item total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dueSales['lines']->take(50) as $line)
                                <tr>
                                    <td><a href="{{ route('tenant.sales-orders.show', $line['sales_order_id']) }}" class="text-link font-medium">{{ $line['order_number'] }}</a></td>
                                    <td><span class="{{ $line['badge_classes'] }}">{{ $line['status_label'] }}</span></td>
                                    <td>{{ $line['customer_name'] }}</td>
                                    <td>{{ $line['description'] }}</td>
                                    <td>{{ $line['fulfilment_type'] }}</td>
                                    <td class="text-right tabular-nums">{{ $line['quantity'] }} {{ $line['unit'] }}</td>
                                    <td>{{ $line['due_date'] }}</td>
                                    <td class="{{ $line['is_overdue'] ? 'font-semibold text-danger' : '' }}">{{ $line['schedule_status'] }}</td>
                                    <td class="text-right font-medium tabular-nums">{{ $money($line['line_total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="report-cell-empty">No open approved sales order items match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A2: Expected Purchase Receiving Schedule --}}
            <section id="overview-due-purchases-panel" role="tabpanel" aria-labelledby="overview-due-purchases-tab" data-overview-panel="due-purchases" tabindex="0" class="report-section hidden" hidden>
                <div class="report-head-row">
                    <h2 class="report-heading">Purchase delivery dates</h2>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'due-purchases'])) }}" class="report-export-link">Export CSV</a>
                </div>
                <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Purchase delivery dates">
                    <div>
                        <p class="kpi-label">Total items coming<x-metric-help text="Approved purchase order items still waiting to be received, and their total value. One “item” means one line in an order." /></p>
                        <p class="kpi-value">{{ number_format($duePurchases['total_count']) }}</p>
                        <p class="kpi-sub">items · {{ $money($duePurchases['total_value']) }}</p>
                    </div>
                    <div>
                        <p class="kpi-label">Approved purchases<x-metric-help text="Total value of all approved purchase orders. The small text below shows how many purchase orders there are." /></p>
                        <p class="kpi-value">{{ $money($kpis['approved_purchase_value']) }}</p>
                        <p class="kpi-sub">{{ $kpis['approved_purchase_count'] }} purchase orders</p>
                    </div>
                    <div>
                        <p class="kpi-label">Late purchase items<x-metric-help text="Purchase items whose delivery date has passed but the material is still not received. The value is their total amount." /></p>
                        <p class="kpi-value {{ $kpis['overdue_purchase_count'] > 0 ? 'kpi-value--warning' : '' }}">{{ number_format($kpis['overdue_purchase_count']) }}</p>
                        <p class="kpi-sub">Value {{ $money($kpis['overdue_purchase_value']) }}</p>
                    </div>
                </dl>
                <div class="report-table-wrap">
                    <table class="data-table data-table--min-880 data-table--report">
                        <thead>
                            <tr>
                                <th>Purchase order no.</th>
                                <th>Supplier</th>
                                <th>Item</th>
                                <th>Purchase type</th>
                                <th class="text-right">Quantity</th>
                                <th>Expected delivery date</th>
                                <th>On time?</th>
                                <th class="text-right">Item total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($duePurchases['lines']->take(50) as $line)
                                <tr>
                                    <td><a href="{{ route('tenant.purchase-orders.show', $line['purchase_order_id']) }}" class="text-link font-medium">{{ $line['order_number'] }}</a></td>
                                    <td>{{ $line['supplier_name'] }}</td>
                                    <td>{{ $line['description'] }}</td>
                                    <td>{{ $line['supply_type'] }}</td>
                                    <td class="text-right tabular-nums">{{ $line['quantity'] }} {{ $line['unit'] }}</td>
                                    <td>{{ $line['due_date'] }}</td>
                                    <td class="{{ $line['is_overdue'] ? 'font-semibold text-warning' : '' }}">{{ $line['schedule_status'] }}</td>
                                    <td class="text-right font-medium tabular-nums">{{ $money($line['line_total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="report-cell-empty">No approved purchase order items match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A3: Draft Aging & Approval Bottleneck --}}
            <section id="overview-draft-aging-panel" role="tabpanel" aria-labelledby="overview-draft-aging-tab" data-overview-panel="draft-aging" tabindex="0" class="report-section hidden" hidden>
                <div class="report-head-row">
                    <h2 class="report-heading">Draft orders waiting for approval</h2>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'draft-aging'])) }}" class="report-export-link">Export CSV</a>
                </div>
                <dl class="report-kpi-grid report-kpi-grid--2" aria-label="Draft orders waiting for approval">
                    <div>
                        <p class="kpi-label">Draft orders waiting<x-metric-help text="Total draft (not yet approved) sales orders and purchase orders still waiting for approval." /></p>
                        <p class="kpi-value">{{ $kpis['draft_sales_count'] + $kpis['draft_purchase_count'] }}</p>
                        <p class="kpi-sub">Sales {{ $kpis['draft_sales_count'] }} · Purchase {{ $kpis['draft_purchase_count'] }}</p>
                    </div>
                </dl>

                <dl class="report-cycle-strip">
                    <div>
                        <dt>0–2 days<x-metric-help text="Number of draft orders waiting for approval for 0 to 2 days." /></dt>
                        <dd>{{ $draftAging['buckets']['0–2 days'] }}</dd>
                    </div>
                    <div>
                        <dt>3–7 days<x-metric-help text="Number of draft orders waiting for approval for 3 to 7 days." /></dt>
                        <dd>{{ $draftAging['buckets']['3–7 days'] }}</dd>
                    </div>
                    <div>
                        <dt>8–14 days<x-metric-help text="Number of draft orders waiting for approval for 8 to 14 days." /></dt>
                        <dd>{{ $draftAging['buckets']['8–14 days'] }}</dd>
                    </div>
                    <div>
                        <dt>15+ days<x-metric-help text="Draft orders waiting for approval for more than 15 days. These need attention soon." /></dt>
                        <dd>{{ $draftAging['buckets']['15+ days'] }}</dd>
                    </div>
                    <div>
                        <dt>Urgent drafts<x-metric-help text="Draft orders whose delivery date is within the next 7 days. Approve these soon, otherwise delivery may become late." /></dt>
                        <dd>{{ $draftAging['at_risk_count'] }}</dd>
                    </div>
                    <div>
                        <dt>Average approval time<x-metric-help text="Average days taken to approve a sales order, from the day it was created to the day it was approved." /></dt>
                        <dd>{{ $draftAging['avg_approval_days'] !== null ? $draftAging['avg_approval_days'].' d' : '—' }}</dd>
                    </div>
                </dl>
                <div class="report-table-wrap">
                    <table class="data-table data-table--min-780 data-table--report">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Order #</th>
                                <th>Partner</th>
                                <th>Target delivery</th>
                                <th>Created by</th>
                                <th class="text-right">Days waiting</th>
                                <th>Needs fast approval?</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($draftAging['orders'] as $draft)
                                <tr>
                                    <td>{{ $draft['order_type'] }}</td>
                                    <td><a href="{{ $draft['url'] }}" class="text-link font-medium">{{ $draft['order_number'] }}</a></td>
                                    <td>{{ $draft['partner_name'] }}</td>
                                    <td>{{ $draft['target_delivery_date'] }}</td>
                                    <td>{{ $draft['created_by'] }}</td>
                                    <td class="text-right tabular-nums">{{ $draft['days_in_draft'] }} d ({{ $draft['aging_bucket'] }})</td>
                                    <td>@if ($draft['at_risk'])<span class="badge badge-red">At risk</span>@else — @endif</td>
                                    <td class="text-right font-medium tabular-nums">{{ $money($draft['grand_total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="report-cell-empty">No draft (not yet approved) sales or purchase orders match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const tabs = [...document.querySelectorAll('[data-overview-tab]')];
                const panels = [...document.querySelectorAll('[data-overview-panel]')];
                const storageKey = 'order-reports-overview-tab';

                const activateTab = (name, { updateHistory = true } = {}) => {
                    tabs.forEach((tab) => {
                        const selected = tab.dataset.overviewTab === name;
                        tab.setAttribute('aria-selected', String(selected));
                        tab.tabIndex = selected ? 0 : -1;
                        tab.classList.toggle('is-active', selected);
                    });
                    panels.forEach((panel) => {
                        const active = panel.dataset.overviewPanel === name;
                        panel.hidden = !active;
                        panel.classList.toggle('hidden', !active);
                    });

                    try { sessionStorage.setItem(storageKey, name); } catch (e) { /* storage unavailable */ }
                    if (updateHistory) {
                        history.replaceState(null, '', '#' + name);
                    }
                };

                const resolveTab = () => {
                    const fromHash = window.location.hash.replace('#', '');
                    if (tabs.some((tab) => tab.dataset.overviewTab === fromHash)) {
                        return fromHash;
                    }
                    try {
                        const saved = sessionStorage.getItem(storageKey);
                        if (saved && tabs.some((tab) => tab.dataset.overviewTab === saved)) {
                            return saved;
                        }
                    } catch (e) { /* storage unavailable */ }
                    return 'execution-pipeline';
                };

                tabs.forEach((tab, index) => {
                    tab.addEventListener('click', () => activateTab(tab.dataset.overviewTab));
                    tab.addEventListener('keydown', (event) => {
                        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) {
                            return;
                        }
                        event.preventDefault();
                        let nextIndex = index;
                        if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
                        if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
                        if (event.key === 'Home') nextIndex = 0;
                        if (event.key === 'End') nextIndex = tabs.length - 1;
                        tabs[nextIndex].focus();
                        tabs[nextIndex].click();
                    });
                });

                window.addEventListener('hashchange', () => activateTab(resolveTab(), { updateHistory: false }));
                activateTab(resolveTab(), { updateHistory: false });
            });
        </script>
    @endpush
</x-layouts.dashboard>
