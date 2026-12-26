@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports — Cross-order & links'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container min-w-0 overflow-x-clip">
        @include('tenant.reports.orders.partials.header-and-filters')

        {{-- Cross-order report tabs (small titles) --}}
        <div class="tabs-bar tabs-bar--flush">
            <nav class="tabs-list" role="tablist" aria-label="Sales and purchase links">
                <button id="cross-order-margin-tab" type="button" role="tab" aria-selected="true" aria-controls="cross-order-margin-panel" data-cross-order-tab="margin" title="Profit on orders linked to purchases" class="tab-btn is-active">
                    <span>Profit &amp; dates</span>
                </button>
                <button id="cross-order-uncovered-partners-tab" type="button" role="tab" aria-selected="false" aria-controls="cross-order-uncovered-partners-panel" data-cross-order-tab="uncovered-partners" tabindex="-1" title="Orders waiting for purchase and partners who are both customer and supplier" class="tab-btn">
                    <span>Waiting orders &amp; partners</span>
                </button>
                <button id="cross-order-datasheet-tab" type="button" role="tab" aria-selected="false" aria-controls="cross-order-datasheet-panel" data-cross-order-tab="datasheet" tabindex="-1" title="Datasheet-to-sales-order reference" class="tab-btn">
                    <span>Datasheet reference</span>
                </button>
            </nav>
        </div>

        <div>
            {{-- A15: Linked SO <-> PO Margin & Schedule Alignment --}}
            <section id="cross-order-margin-panel" role="tabpanel" aria-labelledby="cross-order-margin-tab" data-cross-order-panel="margin" tabindex="0" class="report-section">
                <h2 class="report-heading">Profit on sales orders linked to purchase orders</h2>
                <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Profit on linked orders">
                    <div>
                        <p class="kpi-label">Linked orders<x-metric-help text="Sales orders that have at least one linked purchase order." /></p>
                        <p class="kpi-value">{{ number_format($linkedMargins->count()) }}</p>
                        <p class="kpi-sub">Sales orders with linked purchases</p>
                    </div>
                    <div>
                        <p class="kpi-label">Late delivery risk<x-metric-help text="Linked orders where the purchase arrives after the customer's requested date. These orders need attention." /></p>
                        <p class="kpi-value {{ $linkedMargins->contains(fn (array $r): bool => str_contains($r['schedule_status'], 'Late')) ? 'kpi-value--danger' : '' }}">{{ number_format($linkedMargins->filter(fn (array $r): bool => str_contains($r['schedule_status'], 'Late'))->count()) }}</p>
                        <p class="kpi-sub">Purchase arrives after customer date</p>
                    </div>
                    <div class="report-kpi-action">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'so-po-margin'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                    </div>
                </dl>
                <div class="report-table-wrap--clip">
                    <table class="data-table data-table--fixed data-table--report">
                        <thead>
                            <tr>
                                <th>Sales order no.</th>
                                <th>Customer</th>
                                <th>Linked purchase order(s)</th>
                                <th>Customer date / purchase date</th>
                                <th class="text-right">Sales amount before tax<x-metric-help text="Sales order amount before discount and tax." /></th>
                                <th class="text-right">Purchase amount before tax<x-metric-help text="Total purchase amount before discount and tax, for all purchase orders linked to this sales order." /></th>
                                <th class="text-right">Estimated profit (% of sales)<x-metric-help text="Profit before tax: sales amount minus purchase amount. The percentage shows profit compared to the sales amount. Red means a loss." /></th>
                                <th>Dates match?<x-metric-help text="Whether the purchase delivery date matches the customer's requested date. “Late risk” means the purchase arrives after the customer date, so delivery to the customer may be delayed." /></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($linkedMargins as $row)
                                <tr>
                                    <td><a href="{{ route('tenant.sales-orders.show', $row['sales_order_id']) }}" class="text-link font-medium">{{ $row['so_number'] }}</a></td>
                                    <td>{{ $row['customer_name'] }}</td>
                                    <td>{{ $row['po_numbers'] }}</td>
                                    <td>{{ $row['so_requested_delivery'] }} / {{ $row['po_expected_delivery'] }}</td>
                                    <td class="text-right tabular-nums">{{ $money($row['so_subtotal']) }}</td>
                                    <td class="text-right tabular-nums">{{ $money($row['po_subtotal']) }}</td>
                                    <td class="text-right font-medium tabular-nums {{ $row['estimated_margin'] < 0 ? 'text-danger' : 'text-success' }}">{{ $money($row['estimated_margin']) }} ({{ $row['estimated_margin_pct'] }}%)</td>
                                    <td class="{{ str_contains($row['schedule_status'], 'Late') ? 'font-semibold text-danger' : '' }}">{{ $row['schedule_status'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="report-cell-empty">No sales orders linked to purchase orders match the filters you selected.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A16 & A17: Uncovered Sales Orders & Dual-Role Partners --}}
            <div id="cross-order-uncovered-partners-panel" role="tabpanel" aria-labelledby="cross-order-uncovered-partners-tab" data-cross-order-panel="uncovered-partners" tabindex="0" class="hidden" hidden>
                <section class="report-section">
                    <h2 class="report-heading">Sales orders still waiting for a purchase order</h2>
                    <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Sales orders waiting for purchase">
                        <div>
                            <p class="kpi-label">Orders waiting for purchase<x-metric-help text="Open sales orders that need items from outside suppliers. No purchase order is made for these items yet." /></p>
                            <p class="kpi-value {{ $kpis['uncovered_so_count'] > 0 ? 'kpi-value--warning' : '' }}">{{ number_format($kpis['uncovered_so_count']) }}</p>
                            <p class="kpi-sub">Value {{ $money($kpis['uncovered_so_value']) }}</p>
                        </div>
                        <div>
                            <p class="kpi-label">Items waiting for purchase<x-metric-help text="Outsourcing or trading items with no linked purchase order yet. One “item” means one line in an order." /></p>
                            <p class="kpi-value">{{ number_format($uncoveredSos->sum('uncovered_line_count')) }}</p>
                            <p class="kpi-sub">Items without a purchase order</p>
                        </div>
                        <div class="report-kpi-action">
                            <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'uncovered-so'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                        </div>
                    </dl>
                    <div class="report-table-wrap--clip">
                        <table class="data-table data-table--fixed data-table--report">
                            <thead>
                                <tr>
                                    <th>Sales order no.</th>
                                    <th>Status</th>
                                    <th>Customer</th>
                                    <th>Customer delivery date</th>
                                    <th class="text-right">Outside items waiting<x-metric-help text="Outsourcing or trading items on this order with no linked purchase order yet." /></th>
                                    <th class="text-right">Value without purchase order<x-metric-help text="Total value of items on this order that still have no linked purchase order." /></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($uncoveredSos as $row)
                                    <tr>
                                        <td><a href="{{ route('tenant.sales-orders.show', $row['sales_order_id']) }}" class="text-link font-medium">{{ $row['order_number'] }}</a></td>
                                        <td><span class="{{ $row['badge_classes'] }}">{{ $row['status_label'] }}</span></td>
                                        <td>{{ $row['customer_name'] }}</td>
                                        <td>{{ $row['requested_delivery_date'] }}</td>
                                        <td class="text-right tabular-nums">{{ $row['uncovered_line_count'] }}</td>
                                        <td class="text-right font-medium tabular-nums">{{ $money($row['uncovered_value']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="report-cell-empty">All open outsourcing / trading sales orders now have a linked purchase order.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="report-subsection">
                    <h2 class="report-heading">Partners who buy from and sell to us</h2>
                    <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Partners who buy and sell">
                        <div>
                            <p class="kpi-label">Partners<x-metric-help text="Contacts who have sales orders, purchase orders, or both." /></p>
                            <p class="kpi-value">{{ number_format($partners->count()) }}</p>
                            <p class="kpi-sub">With sales or purchase orders</p>
                        </div>
                        <div>
                            <p class="kpi-label">Both customer and supplier<x-metric-help text="Contacts who are both customers and suppliers. They are marked “Both roles” in the table below." /></p>
                            <p class="kpi-value">{{ number_format($partners->where('is_dual_role', true)->count()) }}</p>
                            <p class="kpi-sub">Buy from us and sell to us</p>
                        </div>
                        <div class="report-kpi-action">
                            <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'partner-ledger'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                        </div>
                    </dl>
                    <div class="report-table-wrap--clip">
                        <table class="data-table data-table--fixed data-table--report-sm">
                            <thead>
                                <tr>
                                    <th>Partner</th>
                                    <th class="text-right">Sold to partner<x-metric-help text="Total amount sold to this partner on sales orders. The number in brackets is how many orders." /></th>
                                    <th class="text-right">Bought from partner<x-metric-help text="Total amount bought from this partner on purchase orders. The number in brackets is how many orders." /></th>
                                    <th class="text-right">Difference (sold − bought)<x-metric-help text="Sold total minus bought total for this partner. A plus number means this partner owes you more than you owe them." /></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($partners as $row)
                                    <tr>
                                        <td>
                                            <a href="{{ route('tenant.contacts.show', $row['contact_id']) }}" class="text-link font-medium">{{ $row['name'] }}</a>
                                            @if ($row['is_dual_role'])<span class="badge badge-blue badge-ml">Both roles</span>@endif
                                        </td>
                                        <td class="text-right tabular-nums">{{ $money($row['sales_total']) }} ({{ $row['so_count'] }})</td>
                                        <td class="text-right tabular-nums">{{ $money($row['purchase_total']) }} ({{ $row['po_count'] }})</td>
                                        <td class="text-right font-medium tabular-nums">{{ $money($row['net_balance']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="report-cell-empty">No partner sales or purchase orders found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {{-- A18: Datasheet-to-Sales-Order Reference Correlation --}}
            <section id="cross-order-datasheet-panel" role="tabpanel" aria-labelledby="cross-order-datasheet-tab" data-cross-order-panel="datasheet" tabindex="0" class="report-section hidden" hidden>
                <h2 class="report-heading">Datasheets and matching sales orders</h2>
                <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Datasheets and matching sales orders">
                    <div>
                        <p class="kpi-label">Datasheets<x-metric-help text="Generated datasheets counted below, for all valve models." /></p>
                        <p class="kpi-value">{{ number_format($datasheetCorrelation->sum('datasheet_count')) }}</p>
                        <p class="kpi-sub">Generated datasheets</p>
                    </div>
                    <div>
                        <p class="kpi-label">Matching sales order value<x-metric-help text="Total value of sales orders matched to these datasheets by valve model, project, or customer name." /></p>
                        <p class="kpi-value">{{ $money($datasheetCorrelation->sum('matched_so_value')) }}</p>
                        <p class="kpi-sub">Matched sales orders</p>
                    </div>
                    <div class="report-kpi-action">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'datasheet-conversion'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                    </div>
                </dl>
                <div class="report-table-wrap--clip">
                    <table class="data-table data-table--fixed data-table--report-sm">
                        <thead>
                            <tr>
                                <th>Valve model</th>
                                <th class="text-right">Datasheets<x-metric-help text="Generated datasheets for this valve model." /></th>
                                <th class="text-right">Projects<x-metric-help text="Different projects found on these datasheets." /></th>
                                <th class="text-right">Matching sales orders<x-metric-help text="Sales orders matched to this model's datasheets by model, project, or customer name." /></th>
                                <th class="text-right">Matching value<x-metric-help text="Total value of the matching sales orders for this model." /></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($datasheetCorrelation as $row)
                                <tr>
                                    <td class="font-medium">{{ $row['model_name'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['datasheet_count'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['distinct_projects'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['matched_so_count'] }}</td>
                                    <td class="text-right font-medium tabular-nums">{{ $money($row['matched_so_value']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="report-cell-empty">No datasheets match the filters you selected.</td></tr>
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
                const tabs = [...document.querySelectorAll('[data-cross-order-tab]')];
                const panels = [...document.querySelectorAll('[data-cross-order-panel]')];
                const storageKey = 'cross-order-reports-tab';

                const activateTab = (name, { updateHistory = true } = {}) => {
                    tabs.forEach((tab) => {
                        const selected = tab.dataset.crossOrderTab === name;
                        tab.setAttribute('aria-selected', String(selected));
                        tab.tabIndex = selected ? 0 : -1;
                        tab.classList.toggle('is-active', selected);
                    });
                    panels.forEach((panel) => {
                        const active = panel.dataset.crossOrderPanel === name;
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
                    if (tabs.some((tab) => tab.dataset.crossOrderTab === fromHash)) {
                        return fromHash;
                    }
                    try {
                        const saved = sessionStorage.getItem(storageKey);
                        if (saved && tabs.some((tab) => tab.dataset.crossOrderTab === saved)) {
                            return saved;
                        }
                    } catch (e) { /* storage unavailable */ }
                    return 'margin';
                };

                tabs.forEach((tab, index) => {
                    tab.addEventListener('click', () => activateTab(tab.dataset.crossOrderTab));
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
