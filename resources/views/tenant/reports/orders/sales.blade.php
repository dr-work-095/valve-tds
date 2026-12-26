@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports — Sales analytics'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container min-w-0 overflow-x-clip">
        @include('tenant.reports.orders.partials.header-and-filters')

        {{-- Sales report tabs (small titles) --}}
        <div class="tabs-bar tabs-bar--flush">
            <nav class="tabs-list" role="tablist" aria-label="Sales reports">
                <button id="sales-order-book-tab" type="button" role="tab" aria-selected="true" aria-controls="sales-order-book-panel" data-sales-tab="order-book" title="Monthly sales orders and money received" class="tab-btn is-active">
                    <span>Monthly sales</span>
                </button>
                <button id="sales-customers-projects-tab" type="button" role="tab" aria-selected="false" aria-controls="sales-customers-projects-panel" data-sales-tab="customers-projects" tabindex="-1" title="Sales by customer and by project" class="tab-btn">
                    <span>Customers &amp; projects</span>
                </button>
                <button id="sales-fulfilment-demand-tab" type="button" role="tab" aria-selected="false" aria-controls="sales-fulfilment-demand-panel" data-sales-tab="fulfilment-demand" tabindex="-1" title="How items are made and which valves are sold most" class="tab-btn">
                    <span>Items &amp; valves</span>
                </button>
                <button id="sales-tax-team-tab" type="button" role="tab" aria-selected="false" aria-controls="sales-tax-team-panel" data-sales-tab="tax-team" tabindex="-1" title="Discount, GST details and sales team work" class="tab-btn">
                    <span>Tax &amp; team</span>
                </button>
            </nav>
        </div>

        <div>
            {{-- A4: Monthly Order Book --}}
            <section id="sales-order-book-panel" role="tabpanel" aria-labelledby="sales-order-book-tab" data-sales-panel="order-book" tabindex="0" class="report-section">
                <h2 class="report-heading">Monthly sales orders and money received</h2>
                <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Monthly sales">
                    <div>
                        <p class="kpi-label">Approved sales<x-metric-help text="Total value of all approved sales orders. Draft and cancelled orders are not counted." /></p>
                        <p class="kpi-value">{{ $money($kpis['confirmed_sales_value']) }}</p>
                        <p class="kpi-sub">{{ $kpis['confirmed_sales_count'] }} sales orders ({{ $kpis['open_confirmed_count'] }} open / {{ $kpis['fulfilled_sales_count'] }} sent)</p>
                    </div>
                    <div>
                        <p class="kpi-label">Late sales items<x-metric-help text="Sales order items whose delivery date has passed but are still not delivered. The value is their total amount." /></p>
                        <p class="kpi-value {{ $kpis['overdue_sales_count'] > 0 ? 'kpi-value--danger' : '' }}">{{ number_format($kpis['overdue_sales_count']) }}</p>
                        <p class="kpi-sub">Value {{ $money($kpis['overdue_sales_value']) }}</p>
                    </div>
                    <div class="report-kpi-action">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'sales-summary'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                    </div>
                </dl>
                <div class="report-table-wrap--clip">
                    <table class="data-table data-table--fixed data-table--report">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th class="text-right">Draft (not approved)<x-metric-help text="Sales orders created this month but not yet approved." /></th>
                                <th class="text-right">Open<x-metric-help text="Approved sales orders still being worked on and not yet fully sent." /></th>
                                <th class="text-right">Sent / delivered<x-metric-help text="Sales orders fully sent or delivered to the customer." /></th>
                                <th class="text-right">Cancelled<x-metric-help text="Sales orders permanently stopped in this month." /></th>
                                <th class="text-right">Before discount &amp; tax<x-metric-help text="Total amount before discount and tax, only for approved orders this month. Draft and cancelled orders are not counted." /></th>
                                <th class="text-right">Tax<x-metric-help text="Total tax amount on approved orders this month." /></th>
                                <th class="text-right">Final total<x-metric-help text="Final amount to be paid for approved orders this month, after discount and tax." /></th>
                                <th class="text-right">Average per order<x-metric-help text="Final total divided by the number of approved orders this month. It shows the average size of one order." /></th>
                                <th class="text-right">Change vs last month %<x-metric-help text="How much this month's final total changed compared to last month, as a percentage. A dash means it is the first month, so nothing to compare." /></th>
                                <th class="text-right">Approved % / Cancelled %<x-metric-help text="Left number: approved orders out of all orders created this month, including drafts. Right number: cancelled orders out of all orders except drafts. Both are percentages." /></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($monthlyBook as $row)
                                <tr>
                                    <td class="font-medium">{{ $row['month_label'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['draft_count'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['open_count'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['fulfilled_count'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['cancelled_count'] }}</td>
                                    <td class="text-right tabular-nums">{{ $money($row['subtotal']) }}</td>
                                    <td class="text-right tabular-nums">{{ $money($row['tax_total']) }}</td>
                                    <td class="text-right font-medium tabular-nums">{{ $money($row['grand_total']) }}</td>
                                    <td class="text-right tabular-nums">{{ $money($row['avg_order_value']) }}</td>
                                    <td class="text-right tabular-nums">{{ $row['mom_growth'] !== null ? $row['mom_growth'].'%' : '—' }}</td>
                                    <td class="text-right tabular-nums">{{ $row['conversion_rate'] }}% / {{ $row['cancellation_rate'] }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="report-cell-empty">No sales orders match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A5 & A6: Customer-Wise Sales & Projects --}}
            <div id="sales-customers-projects-panel" role="tabpanel" aria-labelledby="sales-customers-projects-tab" data-sales-panel="customers-projects" tabindex="0" class="hidden" hidden>
                <section class="report-section">
                    <h2 class="report-heading">Sales by customer</h2>
                    <dl class="report-kpi-grid report-kpi-grid--4" aria-label="Sales by customer">
                        <div>
                            <p class="kpi-label">Top 5 customers' share<x-metric-help text="Share of total sales coming from the top 5 customers, as a percentage. A high number means sales depend heavily on a few customers." /></p>
                            <p class="kpi-value">{{ $customerConcentration['top5_share'] }}%</p>
                            <p class="kpi-sub">Share of the top 5 customers</p>
                        </div>
                        <div>
                            <p class="kpi-label">Repeat customers<x-metric-help text="Customers who placed more than one order." /></p>
                            <p class="kpi-value">{{ $customerConcentration['repeat_customers'] }}</p>
                            <p class="kpi-sub">Ordered more than once</p>
                        </div>
                        <div>
                            <p class="kpi-label">Inactive customers<x-metric-help text="Old customers who have not placed any order (except cancelled ones) in the last 60 days." /></p>
                            <p class="kpi-value">{{ $customerConcentration['dormant_customers']->count() }}</p>
                            <p class="kpi-sub">No order in last 60 days</p>
                        </div>
                        <div class="report-kpi-action">
                            <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'customers'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                        </div>
                    </dl>
                    <div class="report-table-wrap--clip">
                        <table class="data-table data-table--fixed data-table--report">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>GSTIN</th>
                                    <th class="text-right">Orders</th>
                                    <th class="text-right">Average discount %<x-metric-help text="Average discount given to this customer, as a percentage of the amount before discount." /></th>
                                    <th class="text-right">Final total<x-metric-help text="Final amount from this customer, after discount and tax." /></th>
                                    <th class="text-right">Share of total %<x-metric-help text="This customer's share of total approved sales, as a percentage." /></th>
                                    <th class="text-right">Average per order<x-metric-help text="This customer's average order size: their final total divided by their number of orders." /></th>
                                    <th>Last order</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($customerRows as $row)
                                    <tr>
                                        <td><a href="{{ route('tenant.contacts.show', $row['customer_id']) }}" class="text-link font-medium">{{ $row['customer_name'] }}</a></td>
                                        <td class="font-mono text-xs">{{ $row['gstin'] ?: '—' }}</td>
                                        <td class="text-right tabular-nums">{{ $row['order_count'] }}</td>
                                        <td class="text-right tabular-nums">{{ $row['avg_discount_pct'] }}%</td>
                                        <td class="text-right font-medium tabular-nums">{{ $money($row['grand_total']) }}</td>
                                        <td class="text-right tabular-nums">{{ $row['revenue_share'] }}%</td>
                                        <td class="text-right tabular-nums">{{ $money($row['avg_order_value']) }}</td>
                                        <td>{{ $row['last_order_date'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="report-cell-empty">No customer sales records found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="report-subsection">
                    <h2 class="report-heading">Sales by project / customer order</h2>
                    <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Sales by project">
                        <div>
                            <p class="kpi-label">Projects / customer orders<x-metric-help text="Number of project or customer purchase order (PO) numbers found on sales orders." /></p>
                            <p class="kpi-value">{{ number_format($projectRows->count()) }}</p>
                            <p class="kpi-sub">With project or customer order number</p>
                        </div>
                        <div>
                            <p class="kpi-label">Total project value<x-metric-help text="Combined final total of all sales orders with a project or customer order number." /></p>
                            <p class="kpi-value">{{ $money($projectRows->sum('grand_total')) }}</p>
                            <p class="kpi-sub">Combined final total</p>
                        </div>
                        <div class="report-kpi-action">
                            <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'projects'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                        </div>
                    </dl>
                    <div class="report-table-wrap--clip">
                        <table class="data-table data-table--fixed data-table--report-sm">
                            <thead>
                                <tr>
                                    <th>Project / customer order</th>
                                    <th>Customer</th>
                                    <th class="text-right">Sales orders<x-metric-help text="Number of sales orders linked to this project or customer order." /></th>
                                    <th class="text-right">Final total<x-metric-help text="Combined final total of the sales orders for this project or customer order." /></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($projectRows as $row)
                                    <tr>
                                        <td><p class="font-medium">{{ $row['project_reference'] }}</p><p class="report-cell-sub">Customer order: {{ $row['customer_po_number'] }}</p></td>
                                        <td>{{ $row['customer_name'] }}</td>
                                        <td class="text-right tabular-nums">{{ $row['order_count'] }}</td>
                                        <td class="text-right font-medium tabular-nums">{{ $money($row['grand_total']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="report-cell-empty">No project or customer order numbers found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {{-- A7 & A8: Sales Fulfilment Mix & Valve Demand --}}
            <div id="sales-fulfilment-demand-panel" role="tabpanel" aria-labelledby="sales-fulfilment-demand-tab" data-sales-panel="fulfilment-demand" tabindex="0" class="hidden" hidden>
                <section class="report-section">
                    <h2 class="report-heading">How sales items are made</h2>
                    <dl class="report-kpi-grid report-kpi-grid--3" aria-label="How sales items are made">
                        <div>
                            <p class="kpi-label">Orders waiting for purchase<x-metric-help text="Open sales orders that need items from outside suppliers. No purchase order is made for these items yet." /></p>
                            <p class="kpi-value {{ $kpis['uncovered_so_count'] > 0 ? 'kpi-value--warning' : '' }}">{{ number_format($kpis['uncovered_so_count']) }}</p>
                            <p class="kpi-sub">Value {{ $money($kpis['uncovered_so_value']) }}</p>
                        </div>
                        <div>
                            <p class="kpi-label">Total item value<x-metric-help text="Total value of all order items of every type, including tax." /></p>
                            <p class="kpi-value">{{ $money($fulfilmentMix->sum('line_total')) }}</p>
                            <p class="kpi-sub">All types combined</p>
                        </div>
                        <div class="report-kpi-action">
                            <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'fulfilment-mix'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                        </div>
                    </dl>
                    <div class="report-table-wrap--clip">
                        <table class="data-table data-table--fixed data-table--report-sm">
                            <thead>
                                <tr>
                                    <th>How item is made</th>
                                    <th class="text-right">Orders<x-metric-help text="Sales orders that have at least one item of this type." /></th>
                                    <th class="text-right">Items<x-metric-help text="Number of order items of this type. One “item” means one line in an order." /></th>
                                    <th class="text-right">Item total<x-metric-help text="Total value of items of this type, including tax." /></th>
                                    <th class="text-right">Share of total %<x-metric-help text="This type's share of the total item value, as a percentage." /></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($fulfilmentMix as $mix)
                                    <tr>
                                        <td class="font-medium">{{ $mix['label'] }}</td>
                                        <td class="text-right tabular-nums">{{ $mix['order_count'] }}</td>
                                        <td class="text-right tabular-nums">{{ $mix['line_count'] }}</td>
                                        <td class="text-right font-medium tabular-nums">{{ $money($mix['line_total']) }}</td>
                                        <td class="text-right tabular-nums">{{ $mix['share_pct'] }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="report-subsection">
                    <h2 class="report-heading">Which valves are sold most</h2>
                    <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Which valves are sold most">
                        <div>
                            <p class="kpi-label">Standard valve orders<x-metric-help text="Orders counted across standard (catalog) valve types in the table below. An order with several standard types is counted once per type." /></p>
                            <p class="kpi-value">{{ number_format($valveDemand->where('is_catalog', true)->sum('order_count')) }}</p>
                            <p class="kpi-sub">Standard valve types</p>
                        </div>
                        <div>
                            <p class="kpi-label">Custom / service orders<x-metric-help text="Orders counted across custom and service items below, which are not linked to a standard valve type." /></p>
                            <p class="kpi-value">{{ number_format($valveDemand->where('is_catalog', false)->sum('order_count')) }}</p>
                            <p class="kpi-sub">Custom and service items</p>
                        </div>
                        <div class="report-kpi-action">
                            <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'valve-demand'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                        </div>
                    </dl>
                    <div class="report-table-wrap--clip">
                        <table class="data-table data-table--fixed data-table--report">
                            <thead>
                                <tr>
                                    <th>Model / type</th>
                                    <th>Size</th>
                                    <th>Class</th>
                                    <th>End connection</th>
                                    <th class="text-right">Orders<x-metric-help text="Number of sales orders containing this valve type." /></th>
                                    <th class="text-right">Quantity<x-metric-help text="Total ordered quantity for this valve type." /></th>
                                    <th class="text-right">Average price per piece<x-metric-help text="Average selling price of one piece of this valve type, without tax." /></th>
                                    <th class="text-right">Item total<x-metric-help text="Total value of items of this valve type, including tax." /></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($valveDemand as $row)
                                    <tr>
                                        <td><p class="font-medium">{{ $row['model_name'] }}</p><p class="report-cell-sub">{{ $row['valve_category'] }}</p></td>
                                        <td>{{ $row['size'] }}</td>
                                        <td>{{ $row['pressure_class'] }}</td>
                                        <td>{{ $row['end_connection'] }}</td>
                                        <td class="text-right tabular-nums">{{ $row['order_count'] }}</td>
                                        <td class="text-right tabular-nums">{{ $row['total_quantity'] }} {{ $row['unit'] }}</td>
                                        <td class="text-right tabular-nums">{{ $money($row['avg_unit_price']) }}</td>
                                        <td class="text-right font-medium tabular-nums">{{ $money($row['line_total']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="report-cell-empty">No sales order items found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {{-- A9 & A10: Tax Register, HSN Summary & Sales Team --}}
            <div id="sales-tax-team-panel" role="tabpanel" aria-labelledby="sales-tax-team-tab" data-sales-panel="tax-team" tabindex="0" class="hidden" hidden>
                <section class="report-section">
                    <h2 class="report-heading">Sales discount and GST details</h2>
                    <dl class="report-kpi-grid report-kpi-grid--4" aria-label="Sales GST details">
                        <div>
                            <p class="kpi-label">Draft orders waiting<x-metric-help text="Total draft (not yet approved) sales orders and purchase orders still waiting for approval." /></p>
                            <p class="kpi-value">{{ $kpis['draft_sales_count'] + $kpis['draft_purchase_count'] }}</p>
                            <p class="kpi-sub">SO {{ $kpis['draft_sales_count'] }} · PO {{ $kpis['draft_purchase_count'] }}</p>
                        </div>
                        <div>
                            <p class="kpi-label">Amount before tax<x-metric-help text="Total amount on which tax is charged, across all tax rates. This is the item total minus the tax amount." /></p>
                            <p class="kpi-value">{{ $money($salesTaxRegister->sum('taxable_value')) }}</p>
                            <p class="kpi-sub">Before tax, all rates</p>
                        </div>
                        <div>
                            <p class="kpi-label">Total tax<x-metric-help text="Total tax amount across all tax rates below." /></p>
                            <p class="kpi-value">{{ $money($salesTaxRegister->sum('tax_amount')) }}</p>
                            <p class="kpi-sub">All tax rates combined</p>
                        </div>
                        <div class="report-kpi-action">
                            <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'sales-tax-register'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                        </div>
                    </dl>
                    <div class="report-table-wrap--clip">
                        <table class="data-table data-table--fixed data-table--report-sm">
                            <thead>
                                <tr>
                                    <th>Tax %</th>
                                    <th class="text-right">Items<x-metric-help text="Number of order items charged at this tax rate. One “item” means one line in an order." /></th>
                                    <th class="text-right">Discount<x-metric-help text="Total discount amount on items at this tax rate." /></th>
                                    <th class="text-right">Before tax<x-metric-help text="Amount on which tax is charged at this rate: item total minus tax amount." /></th>
                                    <th class="text-right">CGST</th>
                                    <th class="text-right">SGST</th>
                                    <th class="text-right">IGST</th>
                                    <th class="text-right">Tax<x-metric-help text="Total tax amount on items at this tax rate." /></th>
                                    <th class="text-right">Final total<x-metric-help text="Total value of items at this tax rate, including tax." /></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($salesTaxRegister as $tax)
                                    <tr>
                                        <td class="font-medium">{{ $tax['tax_percentage'] }}%</td>
                                        <td class="text-right tabular-nums">{{ $tax['line_count'] }}</td>
                                        <td class="text-right tabular-nums">{{ $money($tax['discount_total']) }}</td>
                                        <td class="text-right tabular-nums">{{ $money($tax['taxable_value']) }}</td>
                                        <td class="text-right tabular-nums">{{ $money($tax['cgst_amount']) }}</td>
                                        <td class="text-right tabular-nums">{{ $money($tax['sgst_amount']) }}</td>
                                        <td class="text-right tabular-nums">{{ $money($tax['igst_amount']) }}</td>
                                        <td class="text-right tabular-nums">{{ $money($tax['tax_amount']) }}</td>
                                        <td class="text-right font-medium tabular-nums">{{ $money($tax['line_total']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="report-cell-empty">No GST / tax records found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($highDiscountOrders->isNotEmpty())
                        <p class="report-note">High discount (&gt;10%): {{ $highDiscountOrders->pluck('order_number')->join(', ') }}</p>
                    @endif
                </section>

                <section class="report-section">
                    <div class="report-head-row">
                        <h2 class="report-heading">Sales HSN / SAC summary</h2>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'sales-hsn-summary'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                    </div>
                    <div class="report-table-wrap--clip">
                        <table class="data-table data-table--fixed data-table--report-sm">
                            <thead>
                                <tr>
                                    <th>HSN / SAC</th>
                                    <th class="text-right">Items</th>
                                    <th class="text-right">Qty</th>
                                    <th class="text-right">Before tax</th>
                                    <th class="text-right">CGST</th>
                                    <th class="text-right">SGST</th>
                                    <th class="text-right">IGST</th>
                                    <th class="text-right">Total tax</th>
                                    <th class="text-right">Final total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($salesHsnSummary as $hsn)
                                    <tr>
                                        <td class="font-mono font-medium">{{ $hsn['hsn_code'] }}</td>
                                        <td class="text-right tabular-nums">{{ $hsn['line_count'] }}</td>
                                        <td class="text-right tabular-nums">{{ number_format($hsn['total_quantity'], 2) }}</td>
                                        <td class="text-right tabular-nums">{{ $money($hsn['taxable_value']) }}</td>
                                        <td class="text-right tabular-nums">{{ $money($hsn['cgst_amount']) }}</td>
                                        <td class="text-right tabular-nums">{{ $money($hsn['sgst_amount']) }}</td>
                                        <td class="text-right tabular-nums">{{ $money($hsn['igst_amount']) }}</td>
                                        <td class="text-right tabular-nums">{{ $money($hsn['tax_amount']) }}</td>
                                        <td class="text-right font-medium tabular-nums">{{ $money($hsn['line_total']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="report-cell-empty">No HSN / SAC records found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="report-subsection">
                    <h2 class="report-heading">Work by sales team members</h2>
                    <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Sales team work">
                        <div>
                            <p class="kpi-label">Team members<x-metric-help text="Team members who created at least one sales order." /></p>
                            <p class="kpi-value">{{ number_format($salesTeam->count()) }}</p>
                            <p class="kpi-sub">Created sales orders</p>
                        </div>
                        <div>
                            <p class="kpi-label">Team approved sales value<x-metric-help text="Total final value of approved sales orders created by the whole team. Draft and cancelled orders are not counted." /></p>
                            <p class="kpi-value">{{ $money($salesTeam->sum('confirmed_value')) }}</p>
                            <p class="kpi-sub">Approved orders only</p>
                        </div>
                        <div class="report-kpi-action">
                            <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'sales-team'])) }}" class="btn btn-outline-neutral btn-sm">Export CSV</a>
                        </div>
                    </dl>
                    <div class="report-table-wrap--clip">
                        <table class="data-table data-table--fixed data-table--report-sm">
                            <thead>
                                <tr>
                                    <th>Team member</th>
                                    <th class="text-right">Created<x-metric-help text="Total sales orders created by this team member, in all stages." /></th>
                                    <th class="text-right">Draft (not approved)<x-metric-help text="Sales orders created by this team member that are still in draft." /></th>
                                    <th class="text-right">Approved<x-metric-help text="Sales orders created by this team member that are approved. This includes open and sent orders, but not drafts or cancelled ones." /></th>
                                    <th class="text-right">Approved sales value<x-metric-help text="Total final value of this team member's approved orders." /></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($salesTeam as $member)
                                    <tr>
                                        <td class="font-medium">{{ $member['user_name'] }}</td>
                                        <td class="text-right tabular-nums">{{ $member['total_created'] }}</td>
                                        <td class="text-right tabular-nums">{{ $member['draft_count'] }}</td>
                                        <td class="text-right tabular-nums">{{ $member['confirmed_count'] }}</td>
                                        <td class="text-right font-medium tabular-nums">{{ $money($member['confirmed_value']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="report-cell-empty">No team member work found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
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
                        tab.classList.toggle('is-active', selected);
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
