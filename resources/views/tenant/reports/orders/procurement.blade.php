@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports — Procurement analytics'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="mx-auto min-w-0 overflow-x-clip px-4 py-6 sm:px-6">
        @include('tenant.reports.orders.partials.header-and-filters')

        {{-- Procurement report tabs (small titles) --}}
        <div class="border-b border-slate-200 dark:border-slate-700">
            <nav class="-mb-px flex gap-4 overflow-x-auto sm:gap-6" role="tablist" aria-label="Purchase reports">
                <button id="procurement-spend-tab" type="button" role="tab" aria-selected="true" aria-controls="procurement-spend-panel" data-procurement-tab="spend" title="Monthly purchase summary" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-blue-600 px-1 py-2 text-sm font-semibold text-blue-700 transition-colors dark:border-blue-400 dark:text-blue-300">
                    <span>Monthly purchases</span>
                </button>
                <button id="procurement-suppliers-supply-tab" type="button" role="tab" aria-selected="false" aria-controls="procurement-suppliers-supply-panel" data-procurement-tab="suppliers-supply" tabindex="-1" title="Purchases by supplier and by purchase type" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Suppliers</span>
                </button>
                <button id="procurement-material-demand-tab" type="button" role="tab" aria-selected="false" aria-controls="procurement-material-demand-panel" data-procurement-tab="material-demand" tabindex="-1" title="Materials and valves bought, and their prices" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Materials &amp; prices</span>
                </button>
                <button id="procurement-tax-team-tab" type="button" role="tab" aria-selected="false" aria-controls="procurement-tax-team-panel" data-procurement-tab="tax-team" tabindex="-1" title="Purchase discount, GST details and purchase team work" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Tax &amp; team</span>
                </button>
            </nav>
        </div>

        <div>
            {{-- A11: Procurement Spend Summary --}}
            <section id="procurement-spend-panel" role="tabpanel" aria-labelledby="procurement-spend-tab" data-procurement-panel="spend" tabindex="0" class="py-6">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Monthly purchase summary</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Monthly purchases">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Approved purchases<x-metric-help text="Total value of all approved purchase orders. The small text below shows how many purchase orders there are." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($kpis['approved_purchase_value']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $kpis['approved_purchase_count'] }} purchase orders</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Late purchase items<x-metric-help text="Purchase items whose delivery date has passed but the material is still not received. The value is their total amount." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['overdue_purchase_count'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['overdue_purchase_count']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['overdue_purchase_value']) }}</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'procurement-summary'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Month</th>
                                <th class="px-3 py-2.5 text-right">Draft (not approved)<x-metric-help text="Purchase orders created this month but not yet approved." /></th>
                                <th class="px-3 py-2.5 text-right">Approved<x-metric-help text="Purchase orders approved this month. Only approved orders are counted in the money amounts below." /></th>
                                <th class="px-3 py-2.5 text-right">Before discount &amp; tax<x-metric-help text="Total amount before discount and tax, only for approved purchase orders this month." /></th>
                                <th class="px-3 py-2.5 text-right">Tax<x-metric-help text="Total tax amount on approved purchase orders this month." /></th>
                                <th class="px-3 py-2.5 text-right">Final total<x-metric-help text="Final amount to be paid for approved purchase orders this month, after discount and tax." /></th>
                                <th class="px-3 py-2.5 text-right">Average per order<x-metric-help text="Average purchase order size: final total divided by the number of approved orders this month." /></th>
                                <th class="px-3 py-2.5 text-right">Change vs last month %<x-metric-help text="How much this month's purchasing changed compared to last month, as a percentage. A dash means it is the first month, so nothing to compare." /></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($monthlySpend as $row)
                                <tr>
                                    <td class="px-3 py-2.5 font-medium">{{ $row['month_label'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['draft_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['approved_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['subtotal']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['tax_total']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($row['grand_total']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['avg_po_value']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['mom_growth'] !== null ? $row['mom_growth'].'%' : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No purchase orders match the filters you selected.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A12: Supplier-Wise Spend & Lead Time --}}
            <section id="procurement-suppliers-supply-panel" role="tabpanel" aria-labelledby="procurement-suppliers-supply-tab" data-procurement-panel="suppliers-supply" tabindex="0" class="hidden py-6" hidden>
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Purchases by supplier</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Purchases by supplier">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Top 3 suppliers' share<x-metric-help text="Share of total purchases going to the top 3 suppliers, as a percentage. A high number means purchases depend heavily on a few suppliers." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $top3SpendShare }}%</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Share of purchases with top 3 suppliers</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Suppliers<x-metric-help text="Suppliers who have purchase orders in the filters you selected." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($supplierRows->count()) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">With purchase orders</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'suppliers'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Supplier</th>
                                <th class="px-3 py-2.5">GSTIN</th>
                                <th class="px-3 py-2.5 text-right">Purchase orders<x-metric-help text="Number of purchase orders from this supplier." /></th>
                                <th class="px-3 py-2.5 text-right">Final total<x-metric-help text="Final amount to be paid to this supplier, after discount and tax." /></th>
                                <th class="px-3 py-2.5 text-right">Share of total %<x-metric-help text="This supplier's share of total purchases, as a percentage." /></th>
                                <th class="px-3 py-2.5 text-right">Average delivery time<x-metric-help text="Average days this supplier takes to deliver: expected delivery date minus order date, averaged across their orders." /></th>
                                <th class="px-3 py-2.5">Last order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($supplierRows as $row)
                                <tr>
                                    <td class="px-3 py-2.5"><a href="{{ route('tenant.contacts.show', $row['supplier_id']) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $row['supplier_name'] }}</a></td>
                                    <td class="px-3 py-2.5 font-mono text-xs">{{ $row['gstin'] ?: '—' }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['po_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($row['grand_total']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['spend_share'] }}%</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['avg_lead_days'] !== null ? $row['avg_lead_days'].' d' : '—' }}</td>
                                    <td class="px-3 py-2.5">{{ $row['last_po_date'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">No supplier purchase details found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>


            {{-- A13: Supply Type & Item Category Breakdown --}}
            <section class="pb-6 pt-2">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Purchases by type and item kind</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Purchases by type and item kind">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Purchase groups<x-metric-help text="Number of purchase type and item kind combinations below. For example, buying materials counts as one group." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($supplyMix->count()) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Purchase type × item kind</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total purchase value<x-metric-help text="Total value of all purchase order items of every type, including tax." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($supplyMix->sum('line_total')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">All purchase types</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'supply-mix'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Purchase type</th>
                                <th class="px-3 py-2.5">Item kind</th>
                                <th class="px-3 py-2.5 text-right">Purchase orders<x-metric-help text="Purchase orders that have at least one item of this purchase type and item kind." /></th>
                                <th class="px-3 py-2.5 text-right">Items<x-metric-help text="Number of purchase order items of this purchase type and item kind. One “item” means one line in an order." /></th>
                                <th class="px-3 py-2.5 text-right">Item total<x-metric-help text="Total paid for items of this purchase type and item kind, including tax." /></th>
                                <th class="px-3 py-2.5 text-right">Share of total %<x-metric-help text="This group's share of total purchases, as a percentage." /></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($supplyMix as $row)
                                <tr>
                                    <td class="px-3 py-2.5 font-medium">{{ $row['supply_type'] }}</td>
                                    <td class="px-3 py-2.5">{{ $row['item_type'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['po_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['line_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($row['line_total']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['share_pct'] }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">No purchase items found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            </section>


            {{-- A14: Material & Valve Procurement Demand --}}
            <section id="procurement-material-demand-panel" role="tabpanel" aria-labelledby="procurement-material-demand-tab" data-procurement-panel="material-demand" tabindex="0" class="hidden py-6" hidden>
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Materials and valves bought, and their prices</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Materials and valves bought">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Items shown<x-metric-help text="Materials and valve types bought in purchase orders below." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($materialValveDemand->count()) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400\">Materials and valves</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total paid<x-metric-help text="Total amount paid for the materials and valves below, including tax." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($materialValveDemand->sum('line_total')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400\">Standard items only</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'material-demand'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Type</th>
                                <th class="px-3 py-2.5">Item</th>
                                <th class="px-3 py-2.5 text-right">Suppliers<x-metric-help text="How many different suppliers sold this item." /></th>
                                <th class="px-3 py-2.5 text-right">Quantity<x-metric-help text="Total quantity ordered of this item." /></th>
                                <th class="px-3 py-2.5 text-right">Lowest price<x-metric-help text="Lowest price paid for one piece of this item." /></th>
                                <th class="px-3 py-2.5 text-right">Average price<x-metric-help text="Average price paid for one piece of this item." /></th>
                                <th class="px-3 py-2.5 text-right">Highest price<x-metric-help text="Highest price paid for one piece of this item." /></th>
                                <th class="px-3 py-2.5 text-right">Latest price<x-metric-help text="Price paid for one piece in the latest purchase order of this item." /></th>
                                <th class="px-3 py-2.5 text-right">Total paid<x-metric-help text="Total amount paid for this item, including tax." /></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($materialValveDemand as $row)
                                <tr>
                                    <td class="px-3 py-2.5">{{ $row['item_type'] }}</td>
                                    <td class="px-3 py-2.5 font-medium">{{ $row['item_label'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['supplier_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['total_quantity'] }} {{ $row['unit'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['min_unit_price']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['avg_unit_price']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['max_unit_price']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['latest_unit_price']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($row['line_total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="px-3 py-6 text-center text-slate-500">No standard material or valve purchase items found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>


            {{-- Purchase Discount & GST Register --}}
            <section id="procurement-tax-team-panel" role="tabpanel" aria-labelledby="procurement-tax-team-tab" data-procurement-panel="tax-team" tabindex="0" class="hidden py-6" hidden>
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Purchase discount and GST details<x-metric-help text="Every purchase item grouped by tax rate (for example 18% or 5%). For each rate: how many items, discount received, amount before tax, tax paid and final total. Your accountant can use the before-tax and tax columns for GST filing and input tax credit. You can also download this table with Export CSV and share it ready for tax filing." /></h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3 lg:grid-cols-4" aria-label="Purchase GST details">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Draft orders waiting<x-metric-help text="Total draft (not yet approved) sales orders and purchase orders still waiting for approval." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $kpis['draft_sales_count'] + $kpis['draft_purchase_count'] }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Sales orders {{ $kpis['draft_sales_count'] }} · Purchase orders {{ $kpis['draft_purchase_count'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Amount before tax<x-metric-help text="Total amount on which tax is charged, across all tax rates. This is the item total minus the tax amount." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($purchaseTaxRegister->sum('taxable_value')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Before tax, all rates</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total tax<x-metric-help text="Total tax amount across all tax rates below." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($purchaseTaxRegister->sum('tax_amount')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">All tax rates combined</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'purchase-tax-register'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2">Tax %</th>
                                <th class="px-3 py-2 text-right">Items<x-metric-help text="Purchase order items charged at this tax rate. One “item” means one line in an order." /></th>
                                <th class="px-3 py-2 text-right">Discount<x-metric-help text="Total discount received from suppliers on items at this tax rate." /></th>
                                <th class="px-3 py-2 text-right">Before tax<x-metric-help text="Amount on which tax is charged at this rate: item total minus tax amount." /></th>
                                <th class="px-3 py-2 text-right">CGST</th>
                                <th class="px-3 py-2 text-right">SGST</th>
                                <th class="px-3 py-2 text-right">IGST</th>
                                <th class="px-3 py-2 text-right">Tax<x-metric-help text="Tax paid on items at this tax rate." /></th>
                                <th class="px-3 py-2 text-right">Final total<x-metric-help text="Total value of items at this tax rate, including tax." /></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($purchaseTaxRegister as $tax)
                                <tr>
                                    <td class="px-3 py-2 font-medium">{{ $tax['tax_percentage'] }}%</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $tax['line_count'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['discount_total']) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['taxable_value']) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['cgst_amount']) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['sgst_amount']) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['igst_amount']) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['tax_amount']) }}</td>
                                    <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($tax['line_total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="px-3 py-6 text-center text-slate-500">No purchase GST / tax records found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            {{-- Purchase HSN / SAC Summary --}}
            <section class="py-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Purchase HSN / SAC summary</h2>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'purchase-hsn-summary'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                </div>
                <div class="overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2">HSN / SAC</th>
                                <th class="px-3 py-2 text-right">Items</th>
                                <th class="px-3 py-2 text-right">Qty</th>
                                <th class="px-3 py-2 text-right">Before tax</th>
                                <th class="px-3 py-2 text-right">CGST</th>
                                <th class="px-3 py-2 text-right">SGST</th>
                                <th class="px-3 py-2 text-right">IGST</th>
                                <th class="px-3 py-2 text-right">Total tax</th>
                                <th class="px-3 py-2 text-right">Final total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($purchaseHsnSummary as $hsn)
                                <tr>
                                    <td class="px-3 py-2 font-mono font-medium">{{ $hsn['hsn_code'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $hsn['line_count'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($hsn['total_quantity'], 2) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($hsn['taxable_value']) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($hsn['cgst_amount']) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($hsn['sgst_amount']) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($hsn['igst_amount']) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $money($hsn['tax_amount']) }}</td>
                                    <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($hsn['line_total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="px-3 py-6 text-center text-slate-500">No HSN / SAC records found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>


            {{-- Procurement Team Activity --}}
            <section class="pb-6 pt-2">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Work by purchase team members</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Purchase team work">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Team members<x-metric-help text="Team members who created at least one purchase order." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($procurementTeam->count()) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Created purchase orders</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Team approved purchases value<x-metric-help text="Total final value of approved purchase orders created by the whole team. Draft orders are not counted." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($procurementTeam->sum('approved_value')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Approved orders only</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'procurement-team'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2">Team member</th>
                                <th class="px-3 py-2 text-right">Created<x-metric-help text="Total purchase orders created by this team member, in all stages." /></th>
                                <th class="px-3 py-2 text-right">Draft (not approved)<x-metric-help text="Purchase orders created by this team member that are still in draft." /></th>
                                <th class="px-3 py-2 text-right">Approved<x-metric-help text="Purchase orders created by this team member that are approved." /></th>
                                <th class="px-3 py-2 text-right">Approved purchases value<x-metric-help text="Total final value of this team member's approved purchase orders." /></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($procurementTeam as $member)
                                <tr>
                                    <td class="px-3 py-2 font-medium">{{ $member['user_name'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $member['total_created'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $member['draft_count'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $member['approved_count'] }}</td>
                                    <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($member['approved_value']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">No team member work found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            </section>
        </div>
    </div>


    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const tabs = [...document.querySelectorAll('[data-procurement-tab]')];
                const panels = [...document.querySelectorAll('[data-procurement-panel]')];
                const storageKey = 'procurement-reports-tab';

                const activateTab = (name, { updateHistory = true } = {}) => {
                    tabs.forEach((tab) => {
                        const selected = tab.dataset.procurementTab === name;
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
                        const active = panel.dataset.procurementPanel === name;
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
                    if (tabs.some((tab) => tab.dataset.procurementTab === fromHash)) {
                        return fromHash;
                    }
                    try {
                        const saved = sessionStorage.getItem(storageKey);
                        if (saved && tabs.some((tab) => tab.dataset.procurementTab === saved)) {
                            return saved;
                        }
                    } catch (e) { /* storage unavailable */ }
                    return 'spend';
                };

                tabs.forEach((tab, index) => {
                    tab.addEventListener('click', () => activateTab(tab.dataset.procurementTab));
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

