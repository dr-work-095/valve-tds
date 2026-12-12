@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports — Cross-order & links'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="mx-auto min-w-0 overflow-x-clip px-4 py-6 sm:px-6">
        @include('tenant.reports.orders.partials.header-and-filters')

        {{-- Cross-order report tabs (small titles) --}}
        <div class="border-b border-slate-200 dark:border-slate-700">
            <nav class="-mb-px flex gap-4 overflow-x-auto sm:gap-6" role="tablist" aria-label="Sales and purchase links">
                <button id="cross-order-margin-tab" type="button" role="tab" aria-selected="true" aria-controls="cross-order-margin-panel" data-cross-order-tab="margin" title="Profit on orders linked to purchases" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-blue-600 px-1 py-2 text-sm font-semibold text-blue-700 transition-colors dark:border-blue-400 dark:text-blue-300">
                    <span>Profit &amp; dates</span>
                </button>
                <button id="cross-order-uncovered-partners-tab" type="button" role="tab" aria-selected="false" aria-controls="cross-order-uncovered-partners-panel" data-cross-order-tab="uncovered-partners" tabindex="-1" title="Orders waiting for purchase and partners who are both customer and supplier" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Waiting orders &amp; partners</span>
                </button>
                <button id="cross-order-datasheet-tab" type="button" role="tab" aria-selected="false" aria-controls="cross-order-datasheet-panel" data-cross-order-tab="datasheet" tabindex="-1" title="Datasheet-to-sales-order reference" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Datasheet reference</span>
                </button>
            </nav>
        </div>

        <div>
            {{-- A15: Linked SO <-> PO Margin & Schedule Alignment --}}
            <section id="cross-order-margin-panel" role="tabpanel" aria-labelledby="cross-order-margin-tab" data-cross-order-panel="margin" tabindex="0" class="py-6">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Profit on sales orders linked to purchase orders</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Profit on linked orders">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Linked orders<x-metric-help text="Sales orders that have at least one linked purchase order." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($linkedMargins->count()) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Sales orders with linked purchases</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Late delivery risk<x-metric-help text="Linked orders where the purchase arrives after the customer's requested date. These orders need attention." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $linkedMargins->contains(fn (array $r): bool => str_contains($r['schedule_status'], 'Late')) ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($linkedMargins->filter(fn (array $r): bool => str_contains($r['schedule_status'], 'Late'))->count()) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Purchase arrives after customer date</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'so-po-margin'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Sales order no.</th>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Linked purchase order(s)</th>
                                <th class="px-3 py-2.5">Customer date / purchase date</th>
                                <th class="px-3 py-2.5 text-right">Sales amount before tax<x-metric-help text="Sales order amount before discount and tax." /></th>
                                <th class="px-3 py-2.5 text-right">Purchase amount before tax<x-metric-help text="Total purchase amount before discount and tax, for all purchase orders linked to this sales order." /></th>
                                <th class="px-3 py-2.5 text-right">Estimated profit (% of sales)<x-metric-help text="Profit before tax: sales amount minus purchase amount. The percentage shows profit compared to the sales amount. Red means a loss." /></th>
                                <th class="px-3 py-2.5">Dates match?<x-metric-help text="Whether the purchase delivery date matches the customer's requested date. “Late risk” means the purchase arrives after the customer date, so delivery to the customer may be delayed." /></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($linkedMargins as $row)
                                <tr>
                                    <td class="px-3 py-2.5"><a href="{{ route('tenant.sales-orders.show', $row['sales_order_id']) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $row['so_number'] }}</a></td>
                                    <td class="px-3 py-2.5">{{ $row['customer_name'] }}</td>
                                    <td class="px-3 py-2.5">{{ $row['po_numbers'] }}</td>
                                    <td class="px-3 py-2.5">{{ $row['so_requested_delivery'] }} / {{ $row['po_expected_delivery'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['so_subtotal']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['po_subtotal']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums {{ $row['estimated_margin'] < 0 ? 'text-red-600' : 'text-emerald-700 dark:text-emerald-400' }}">{{ $money($row['estimated_margin']) }} ({{ $row['estimated_margin_pct'] }}%)</td>
                                    <td class="px-3 py-2.5 {{ str_contains($row['schedule_status'], 'Late') ? 'font-semibold text-red-600' : '' }}">{{ $row['schedule_status'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No sales orders linked to purchase orders match the filters you selected.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A16: Uncovered Outsourcing / Trading Sales Orders --}}
            <section id="cross-order-uncovered-partners-panel" role="tabpanel" aria-labelledby="cross-order-uncovered-partners-tab" data-cross-order-panel="uncovered-partners" tabindex="0" class="hidden py-6" hidden>
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Sales orders still waiting for a purchase order</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Sales orders waiting for purchase">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Orders waiting for purchase<x-metric-help text="Open sales orders that need items from outside suppliers. No purchase order is made for these items yet." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['uncovered_so_count'] > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['uncovered_so_count']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['uncovered_so_value']) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Items waiting for purchase<x-metric-help text="Outsourcing or trading items with no linked purchase order yet. One “item” means one line in an order." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($uncoveredSos->sum('uncovered_line_count')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Items without a purchase order</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'uncovered-so'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Sales order no.</th>
                                <th class="px-3 py-2.5">Status</th>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Customer delivery date</th>
                                <th class="px-3 py-2.5 text-right">Outside items waiting<x-metric-help text="Outsourcing or trading items on this order with no linked purchase order yet." /></th>
                                <th class="px-3 py-2.5 text-right">Value without purchase order<x-metric-help text="Total value of items on this order that still have no linked purchase order." /></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($uncoveredSos as $row)
                                <tr>
                                    <td class="px-3 py-2.5"><a href="{{ route('tenant.sales-orders.show', $row['sales_order_id']) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $row['order_number'] }}</a></td>
                                    <td class="px-3 py-2.5"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $row['badge_classes'] }}">{{ $row['status_label'] }}</span></td>
                                    <td class="px-3 py-2.5">{{ $row['customer_name'] }}</td>
                                    <td class="px-3 py-2.5">{{ $row['requested_delivery_date'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['uncovered_line_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($row['uncovered_value']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">All open outsourcing / trading sales orders now have a linked purchase order.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            {{-- A17: Dual-Role Business Partner Summary --}}
            <section class="pb-6 pt-2">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Partners who buy from and sell to us</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Partners who buy and sell">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Partners<x-metric-help text="Contacts who have sales orders, purchase orders, or both." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($partners->count()) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">With sales or purchase orders</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Both customer and supplier<x-metric-help text="Contacts who are both customers and suppliers. They are marked “Both roles” in the table below." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($partners->where('is_dual_role', true)->count()) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Buy from us and sell to us</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'partner-ledger'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">Partner</th>
                                    <th class="px-3 py-2 text-right">Sold to partner<x-metric-help text="Total amount sold to this partner on sales orders. The number in brackets is how many orders." /></th>
                                    <th class="px-3 py-2 text-right">Bought from partner<x-metric-help text="Total amount bought from this partner on purchase orders. The number in brackets is how many orders." /></th>
                                    <th class="px-3 py-2 text-right">Difference (sold − bought)<x-metric-help text="Sold total minus bought total for this partner. A plus number means this partner owes you more than you owe them." /></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                @forelse ($partners as $row)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <a href="{{ route('tenant.contacts.show', $row['contact_id']) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $row['name'] }}</a>
                                            @if ($row['is_dual_role'])<span class="ml-1.5 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700">Both roles</span>@endif
                                        </td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($row['sales_total']) }} ({{ $row['so_count'] }})</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($row['purchase_total']) }} ({{ $row['po_count'] }})</td>
                                        <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($row['net_balance']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">No partner sales or purchase orders found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                </div>
            </section>
            </section>

            {{-- A18: Datasheet-to-Sales-Order Reference Correlation --}}
            <section id="cross-order-datasheet-panel" role="tabpanel" aria-labelledby="cross-order-datasheet-tab" data-cross-order-panel="datasheet" tabindex="0" class="hidden py-6" hidden>
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Datasheets and matching sales orders</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Datasheets and matching sales orders">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Datasheets<x-metric-help text="Generated datasheets counted below, for all valve models." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($datasheetCorrelation->sum('datasheet_count')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Generated datasheets</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Matching sales order value<x-metric-help text="Total value of sales orders matched to these datasheets by valve model, project, or customer name." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($datasheetCorrelation->sum('matched_so_value')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Matched sales orders</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'datasheet-conversion'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">Valve model</th>
                                    <th class="px-3 py-2 text-right">Datasheets<x-metric-help text="Generated datasheets for this valve model." /></th>
                                    <th class="px-3 py-2 text-right">Projects<x-metric-help text="Different projects found on these datasheets." /></th>
                                    <th class="px-3 py-2 text-right">Matching sales orders<x-metric-help text="Sales orders matched to this model's datasheets by model, project, or customer name." /></th>
                                    <th class="px-3 py-2 text-right">Matching value<x-metric-help text="Total value of the matching sales orders for this model." /></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                @forelse ($datasheetCorrelation as $row)
                                    <tr>
                                        <td class="px-3 py-2 font-medium">{{ $row['model_name'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $row['datasheet_count'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $row['distinct_projects'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $row['matched_so_count'] }}</td>
                                        <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($row['matched_so_value']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">No datasheets match the filters you selected.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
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
                        tab.classList.toggle('border-blue-600', selected);
                        tab.classList.toggle('text-blue-700', selected);
                        tab.classList.toggle('dark:border-blue-400', selected);
                        tab.classList.toggle('dark:text-blue-300', selected);
                        tab.classList.toggle('border-transparent', !selected);
                        tab.classList.toggle('text-slate-500', !selected);
                        tab.classList.toggle('dark:text-slate-400', !selected);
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
