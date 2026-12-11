@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports â€” Sales analytics'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="mx-auto min-w-0 overflow-x-clip px-4 py-6 sm:px-6">
        @include('tenant.reports.orders.partials.header-and-filters')

        {{-- Sales report tabs (small titles) --}}
        <div class="border-b border-slate-200 dark:border-slate-700">
            <nav class="-mb-px flex gap-4 overflow-x-auto sm:gap-6" role="tablist" aria-label="Sales reports">
                <button id="sales-order-book-tab" type="button" role="tab" aria-selected="true" aria-controls="sales-order-book-panel" data-sales-tab="order-book" title="Sales order book &amp; revenue summary" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-blue-600 px-1 py-2 text-sm font-semibold text-blue-700 transition-colors dark:border-blue-400 dark:text-blue-300">
                    <span>Order book</span>
                </button>
                <button id="sales-customers-projects-tab" type="button" role="tab" aria-selected="false" aria-controls="sales-customers-projects-panel" data-sales-tab="customers-projects" tabindex="-1" title="Customer-wise sales &amp; concentration and project &amp; customer PO tracking" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Customers &amp; projects</span>
                </button>
                <button id="sales-fulfilment-demand-tab" type="button" role="tab" aria-selected="false" aria-controls="sales-fulfilment-demand-panel" data-sales-tab="fulfilment-demand" tabindex="-1" title="Sales fulfilment mix and valve model, size &amp; pressure class demand" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Fulfilment &amp; valve demand</span>
                </button>
                <button id="sales-tax-team-tab" type="button" role="tab" aria-selected="false" aria-controls="sales-tax-team-panel" data-sales-tab="tax-team" tabindex="-1" title="Sales discount &amp; GST register and sales team order activity" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Tax &amp; team</span>
                </button>
            </nav>
        </div>

        <div>
            {{-- A4: Monthly Order Book --}}
            <section id="sales-order-book-panel" role="tabpanel" aria-labelledby="sales-order-book-tab" data-sales-panel="order-book" tabindex="0" class="py-6">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Sales order book &amp; revenue summary</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Sales order book metrics">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Confirmed sales<x-metric-help text="Total value of all sales orders that are approved. Draft and cancelled orders are not counted here. The small text below shows how many orders are still open and how many are completed." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($kpis['confirmed_sales_value']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $kpis['confirmed_sales_count'] }} SOs ({{ $kpis['open_confirmed_count'] }} open / {{ $kpis['fulfilled_sales_count'] }} fulfilled)</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Overdue SO lines<x-metric-help text="Order lines whose delivery date has passed but are still not delivered. The value shows their total amount." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['overdue_sales_count'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['overdue_sales_count']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['overdue_sales_value']) }}</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'sales-summary'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Month</th>
                                <th class="px-3 py-2.5 text-right">Draft<x-metric-help text="Sales orders created in this month but not yet approved." /></th>
                                <th class="px-3 py-2.5 text-right">Open<x-metric-help text="Approved sales orders that are still being worked on and not yet fully sent." /></th>
                                <th class="px-3 py-2.5 text-right">Fulfilled<x-metric-help text="Sales orders fully sent or delivered to the customer." /></th>
                                <th class="px-3 py-2.5 text-right">Cancelled<x-metric-help text="Sales orders permanently stopped in this month." /></th>
                                <th class="px-3 py-2.5 text-right">Subtotal<x-metric-help text="Total amount before discount and tax, only for confirmed orders in this month. Draft and cancelled orders are not counted." /></th>
                                <th class="px-3 py-2.5 text-right">Tax<x-metric-help text="Total tax amount on confirmed orders in this month." /></th>
                                <th class="px-3 py-2.5 text-right">Grand total<x-metric-help text="Final payable amount for confirmed orders in this month, after discount and tax." /></th>
                                <th class="px-3 py-2.5 text-right">AOV<x-metric-help text="Average order value: grand total divided by the number of confirmed orders in this month. Short form of average order value." /></th>
                                <th class="px-3 py-2.5 text-right">MoM %<x-metric-help text="How much this month's grand total changed compared to last month, as a percentage. A dash means it is the first month, so there is nothing to compare with." /></th>
                                <th class="px-3 py-2.5 text-right">Conv / Cancel %<x-metric-help text="Left number: confirmed orders out of all orders created this month, including drafts. Right number: cancelled orders out of all non-draft orders. Both are percentages." /></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($monthlyBook as $row)
                                <tr>
                                    <td class="px-3 py-2.5 font-medium">{{ $row['month_label'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['draft_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['open_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['fulfilled_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['cancelled_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['subtotal']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['tax_total']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($row['grand_total']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['avg_order_value']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['mom_growth'] !== null ? $row['mom_growth'].'%' : 'â€”' }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['conversion_rate'] }}% / {{ $row['cancellation_rate'] }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="px-3 py-6 text-center text-slate-500">No sales orders match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A5: Customer-Wise Sales & Concentration --}}
            <section id="sales-customers-projects-panel" role="tabpanel" aria-labelledby="sales-customers-projects-tab" data-sales-panel="customers-projects" tabindex="0" class="hidden py-6" hidden>
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Customer-wise sales &amp; concentration</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3 lg:grid-cols-4" aria-label="Customer sales metrics">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Top 5 concentration<x-metric-help text="Share of total sales coming from the top 5 customers, as a percentage. A high number means sales depend heavily on a few customers." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $customerConcentration['top5_share'] }}%</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Share of the top 5 customers</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Repeat customers<x-metric-help text="Number of customers who placed more than one order." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $customerConcentration['repeat_customers'] }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Ordered more than once</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Dormant customers<x-metric-help text="Active customers who have ordered before but placed no non-cancelled order in the last 60 days." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $customerConcentration['dormant_customers']->count() }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">No order in last 60 days</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'customers'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">GSTIN</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Avg discount %<x-metric-help text="Average discount given to this customer, as a percentage of the order subtotal before discount." /></th>
                                <th class="px-3 py-2.5 text-right">Grand total<x-metric-help text="Final payable amount from this customer, after discount and tax." /></th>
                                <th class="px-3 py-2.5 text-right">Share %<x-metric-help text="This customer's share of total confirmed sales, as a percentage." /></th>
                                <th class="px-3 py-2.5 text-right">AOV<x-metric-help text="Average order value for this customer: their grand total divided by their number of orders." /></th>
                                <th class="px-3 py-2.5">Last order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($customerRows as $row)
                                <tr>
                                    <td class="px-3 py-2.5"><a href="{{ route('tenant.contacts.show', $row['customer_id']) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $row['customer_name'] }}</a></td>
                                    <td class="px-3 py-2.5 font-mono text-xs">{{ $row['gstin'] ?: 'â€”' }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['order_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['avg_discount_pct'] }}%</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($row['grand_total']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['revenue_share'] }}%</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['avg_order_value']) }}</td>
                                    <td class="px-3 py-2.5">{{ $row['last_order_date'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No customer sales records found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A6: Project & Customer PO Tracking --}}
            <section class="pb-6 pt-2">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Project &amp; customer PO tracking</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Project tracking metrics">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Projects / POs<x-metric-help text="Number of project or customer PO references found on sales orders." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($projectRows->count()) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">With project or PO reference</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total project value<x-metric-help text="Combined grand total of all sales orders with a project or customer PO reference." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($projectRows->sum('grand_total')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Combined grand total</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'projects'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                        <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">Project / PO</th>
                                    <th class="px-3 py-2">Customer</th>
                                    <th class="px-3 py-2 text-right">SOs<x-metric-help text="Number of sales orders linked to this project or customer PO." /></th>
                                    <th class="px-3 py-2 text-right">Total<x-metric-help text="Combined grand total of the sales orders for this project or customer PO." /></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                @forelse ($projectRows as $row)
                                    <tr>
                                        <td class="px-3 py-2"><p class="font-medium">{{ $row['project_reference'] }}</p><p class="text-xs text-slate-500">PO: {{ $row['customer_po_number'] }}</p></td>
                                        <td class="px-3 py-2">{{ $row['customer_name'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $row['order_count'] }}</td>
                                        <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($row['grand_total']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">No project or customer PO references found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                </div>
            </section>

            {{-- A7: Sales Fulfilment Mix --}}
            <section id="sales-fulfilment-demand-panel" role="tabpanel" aria-labelledby="sales-fulfilment-demand-tab" data-sales-panel="fulfilment-demand" tabindex="0" class="hidden py-6" hidden>
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Sales fulfilment mix</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Sales fulfilment metrics">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Uncovered external SOs<x-metric-help text="Sales orders that are still open and need items from outside suppliers. No purchase order is made for these items yet, so purchasing is still pending for them." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['uncovered_so_count'] > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['uncovered_so_count']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['uncovered_so_value']) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total line value<x-metric-help text="Total value of all order lines across every fulfilment type, including tax." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($fulfilmentMix->sum('line_total')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">All fulfilment types</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'fulfilment-mix'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                        <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">Fulfilment type</th>
                                    <th class="px-3 py-2 text-right">Orders<x-metric-help text="Number of sales orders that have at least one line of this fulfilment type." /></th>
                                    <th class="px-3 py-2 text-right">Lines<x-metric-help text="Number of order lines with this fulfilment type." /></th>
                                    <th class="px-3 py-2 text-right">Line total<x-metric-help text="Total value of lines with this fulfilment type, including tax." /></th>
                                    <th class="px-3 py-2 text-right">Share %<x-metric-help text="This fulfilment type's share of the total item value, as a percentage." /></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                @foreach ($fulfilmentMix as $mix)
                                    <tr>
                                        <td class="px-3 py-2 font-medium">{{ $mix['label'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $mix['order_count'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $mix['line_count'] }}</td>
                                        <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($mix['line_total']) }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $mix['share_pct'] }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                </div>

            {{-- A8: Valve Model, Size, Pressure Class & End Connection Demand --}}
            <section class="pb-6 pt-2">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Valve model, size &amp; pressure class demand</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Valve demand metrics">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Catalog orders<x-metric-help text="Total orders counted across catalog valve configurations in the table below. An order with several catalog groups is counted once per group." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($valveDemand->where('is_catalog', true)->sum('order_count')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Catalog valve configurations</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Custom / service orders<x-metric-help text="Total orders counted across custom and service lines in the table below, which are not linked to a catalog valve configuration." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($valveDemand->where('is_catalog', false)->sum('order_count')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Custom and service lines</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'valve-demand'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                    <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Model / Group</th>
                                <th class="px-3 py-2.5">Size</th>
                                <th class="px-3 py-2.5">Class</th>
                                <th class="px-3 py-2.5">End connection</th>
                                <th class="px-3 py-2.5 text-right">Orders<x-metric-help text="Number of sales orders containing this valve configuration." /></th>
                                <th class="px-3 py-2.5 text-right">Qty<x-metric-help text="Total ordered quantity for this configuration." /></th>
                                <th class="px-3 py-2.5 text-right">Avg unit price<x-metric-help text="Average selling price per unit for this configuration, calculated without tax." /></th>
                                <th class="px-3 py-2.5 text-right">Line total<x-metric-help text="Total value of lines for this configuration, including tax." /></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($valveDemand as $row)
                                <tr>
                                    <td class="px-3 py-2.5"><p class="font-medium">{{ $row['model_name'] }}</p><p class="text-xs text-slate-500">{{ $row['valve_category'] }}</p></td>
                                    <td class="px-3 py-2.5">{{ $row['size'] }}</td>
                                    <td class="px-3 py-2.5">{{ $row['pressure_class'] }}</td>
                                    <td class="px-3 py-2.5">{{ $row['end_connection'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['order_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['total_quantity'] }} {{ $row['unit'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['avg_unit_price']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($row['line_total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No sales order items found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            </section>

            {{-- A9: Sales Discount & GST Tax Register --}}
            <section id="sales-tax-team-panel" role="tabpanel" aria-labelledby="sales-tax-team-tab" data-sales-panel="tax-team" tabindex="0" class="hidden py-6" hidden>
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Sales discount &amp; GST register</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3 lg:grid-cols-4" aria-label="Sales tax metrics">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Draft pipeline<x-metric-help text="Total number of draft sales orders and draft purchase orders that are still waiting for approval." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $kpis['draft_sales_count'] + $kpis['draft_purchase_count'] }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">SO {{ $kpis['draft_sales_count'] }} Â· PO {{ $kpis['draft_purchase_count'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Taxable value<x-metric-help text="Total amount on which tax is charged, across all tax rates. This is the line total minus the tax amount." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($salesTaxRegister->sum('taxable_value')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Before tax, all rates</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total tax<x-metric-help text="Total tax amount across all tax rates in the table below." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($salesTaxRegister->sum('tax_amount')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">All tax rates combined</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'sales-tax-register'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                        <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">Tax %</th>
                                    <th class="px-3 py-2 text-right">Lines<x-metric-help text="Number of order lines charged at this tax rate." /></th>
                                    <th class="px-3 py-2 text-right">Discount<x-metric-help text="Total discount amount on lines at this tax rate." /></th>
                                    <th class="px-3 py-2 text-right">Taxable<x-metric-help text="Amount on which tax is charged at this rate: line total minus tax amount." /></th>
                                    <th class="px-3 py-2 text-right">Tax<x-metric-help text="Total tax amount on lines at this tax rate." /></th>
                                    <th class="px-3 py-2 text-right">Total<x-metric-help text="Total value of lines at this tax rate, including tax." /></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                @forelse ($salesTaxRegister as $tax)
                                    <tr>
                                        <td class="px-3 py-2 font-medium">{{ $tax['tax_percentage'] }}%</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $tax['line_count'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['discount_total']) }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['taxable_value']) }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['tax_amount']) }}</td>
                                        <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($tax['line_total']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">No tax records found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($highDiscountOrders->isNotEmpty())
                        <p class="mt-3 text-xs text-amber-700 dark:text-amber-300">High discount (&gt;10%): {{ $highDiscountOrders->pluck('order_number')->join(', ') }}</p>
                    @endif

            {{-- A10: Sales Team Activity --}}
            <section class="pb-6 pt-2">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Sales team order activity</h2>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Sales team metrics">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Team members<x-metric-help text="Number of team members who created at least one sales order." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($salesTeam->count()) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Created sales orders</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Team confirmed value<x-metric-help text="Total grand total of confirmed sales orders created by the whole team. Draft and cancelled orders are not counted." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($salesTeam->sum('confirmed_value')) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Confirmed orders only</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'sales-team'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-clip">
                        <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">User</th>
                                    <th class="px-3 py-2 text-right">Created<x-metric-help text="Total sales orders created by this user, in all statuses." /></th>
                                    <th class="px-3 py-2 text-right">Draft<x-metric-help text="Sales orders created by this user that are still in draft." /></th>
                                    <th class="px-3 py-2 text-right">Confirmed<x-metric-help text="Sales orders created by this user that are approved. This includes open and fulfilled orders, but not drafts or cancelled ones." /></th>
                                    <th class="px-3 py-2 text-right">Confirmed value<x-metric-help text="Total grand total of this user's confirmed orders." /></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                @forelse ($salesTeam as $member)
                                    <tr>
                                        <td class="px-3 py-2 font-medium">{{ $member['user_name'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $member['total_created'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $member['draft_count'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $member['confirmed_count'] }}</td>
                                        <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($member['confirmed_value']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">No user activity found.</td></tr>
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
                const tabs = [...document.querySelectorAll('[data-sales-tab]')];
                const panels = [...document.querySelectorAll('[data-sales-panel]')];
                const storageKey = 'sales-reports-tab';

                const activateTab = (name, { updateHistory = true } = {}) => {
                    tabs.forEach((tab) => {
                        const selected = tab.dataset.salesTab === name;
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
                        const active = panel.dataset.salesPanel === name;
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
                    if (tabs.some((tab) => tab.dataset.salesTab === fromHash)) {
                        return fromHash;
                    }
                    try {
                        const saved = sessionStorage.getItem(storageKey);
                        if (saved && tabs.some((tab) => tab.dataset.salesTab === saved)) {
                            return saved;
                        }
                    } catch (e) { /* storage unavailable */ }
                    return 'order-book';
                };

                tabs.forEach((tab, index) => {
                    tab.addEventListener('click', () => activateTab(tab.dataset.salesTab));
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
