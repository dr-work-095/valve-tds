@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports — Sales analytics'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="mx-auto px-4 py-6 sm:px-6">
        @include('tenant.reports.orders.partials.header-and-filters')

        <div class="divide-y divide-slate-200 dark:divide-slate-700">
            {{-- A4: Monthly Order Book --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Sales order book &amp; revenue summary</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Monthly confirmed order values, AOV, MoM growth, conversion, and cancellation rates.</p>
                    </div>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'sales-summary'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[920px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Month</th>
                                <th class="px-3 py-2.5 text-right">Draft</th>
                                <th class="px-3 py-2.5 text-right">Open</th>
                                <th class="px-3 py-2.5 text-right">Fulfilled</th>
                                <th class="px-3 py-2.5 text-right">Cancelled</th>
                                <th class="px-3 py-2.5 text-right">Subtotal</th>
                                <th class="px-3 py-2.5 text-right">Tax</th>
                                <th class="px-3 py-2.5 text-right">Grand total</th>
                                <th class="px-3 py-2.5 text-right">AOV</th>
                                <th class="px-3 py-2.5 text-right">MoM %</th>
                                <th class="px-3 py-2.5 text-right">Conv / Cancel %</th>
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
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['mom_growth'] !== null ? $row['mom_growth'].'%' : '—' }}</td>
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
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Customer-wise sales &amp; concentration</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Top 5 concentration: {{ $customerConcentration['top5_share'] }}% · Repeat customers: {{ $customerConcentration['repeat_customers'] }} · Dormant active customers (&gt;60d): {{ $customerConcentration['dormant_customers']->count() }}
                        </p>
                    </div>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'customers'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[840px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">GSTIN</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Avg discount %</th>
                                <th class="px-3 py-2.5 text-right">Grand total</th>
                                <th class="px-3 py-2.5 text-right">Share %</th>
                                <th class="px-3 py-2.5 text-right">AOV</th>
                                <th class="px-3 py-2.5">Last order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($customerRows as $row)
                                <tr>
                                    <td class="px-3 py-2.5"><a href="{{ route('tenant.contacts.show', $row['customer_id']) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $row['customer_name'] }}</a></td>
                                    <td class="px-3 py-2.5 font-mono text-xs">{{ $row['gstin'] ?: '—' }}</td>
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

            {{-- A6: Project & Customer PO Tracking + A7: Fulfilment Mix --}}
            <section class="grid gap-8 py-6 lg:grid-cols-2">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Project &amp; customer PO tracking</h2>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'projects'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">Project / PO</th>
                                    <th class="px-3 py-2">Customer</th>
                                    <th class="px-3 py-2 text-right">SOs</th>
                                    <th class="px-3 py-2 text-right">Total</th>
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
                </div>

                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Sales fulfilment mix</h2>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'fulfilment-mix'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">Fulfilment type</th>
                                    <th class="px-3 py-2 text-right">Orders</th>
                                    <th class="px-3 py-2 text-right">Lines</th>
                                    <th class="px-3 py-2 text-right">Line total</th>
                                    <th class="px-3 py-2 text-right">Share %</th>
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
                </div>
            </section>

            {{-- A8: Valve Model, Size, Pressure Class & End Connection Demand --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Valve model, size &amp; pressure class demand</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Ordered quantities and selling prices across catalog valve configurations and custom lines.</p>
                    </div>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'valve-demand'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Model / Group</th>
                                <th class="px-3 py-2.5">Size</th>
                                <th class="px-3 py-2.5">Class</th>
                                <th class="px-3 py-2.5">End connection</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Qty</th>
                                <th class="px-3 py-2.5 text-right">Avg unit price</th>
                                <th class="px-3 py-2.5 text-right">Line total</th>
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

            {{-- A9 & A10: Tax Register & Team Activity --}}
            <section class="grid gap-8 py-6 lg:grid-cols-2">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Sales discount &amp; GST register</h2>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'sales-tax-register'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">Tax %</th>
                                    <th class="px-3 py-2 text-right">Lines</th>
                                    <th class="px-3 py-2 text-right">Discount</th>
                                    <th class="px-3 py-2 text-right">Taxable</th>
                                    <th class="px-3 py-2 text-right">Tax</th>
                                    <th class="px-3 py-2 text-right">Total</th>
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
                </div>

                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Sales team order activity</h2>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'sales-team'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">User</th>
                                    <th class="px-3 py-2 text-right">Created</th>
                                    <th class="px-3 py-2 text-right">Draft</th>
                                    <th class="px-3 py-2 text-right">Confirmed</th>
                                    <th class="px-3 py-2 text-right">Confirmed value</th>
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
                </div>
            </section>
        </div>
    </div>
</x-layouts.dashboard>
