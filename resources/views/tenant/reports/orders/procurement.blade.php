@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports — Procurement analytics'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="mx-auto px-4 py-6 sm:px-6">
        @include('tenant.reports.orders.partials.header-and-filters')

        <div class="divide-y divide-slate-200 dark:divide-slate-700">
            {{-- A11: Procurement Spend Summary --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Procurement spend summary</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Monthly PO commitments, draft vs approved count, average PO value, and MoM spend trend.</p>
                    </div>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'procurement-summary'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Month</th>
                                <th class="px-3 py-2.5 text-right">Draft POs</th>
                                <th class="px-3 py-2.5 text-right">Approved POs</th>
                                <th class="px-3 py-2.5 text-right">Subtotal</th>
                                <th class="px-3 py-2.5 text-right">Tax</th>
                                <th class="px-3 py-2.5 text-right">Grand total</th>
                                <th class="px-3 py-2.5 text-right">Avg PO value</th>
                                <th class="px-3 py-2.5 text-right">MoM %</th>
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
                                <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No purchase orders match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A12: Supplier-Wise Spend & Lead Time --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Supplier-wise spend &amp; promised lead time</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Top 3 supplier concentration: {{ $top3SpendShare }}% of total spend.</p>
                    </div>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'suppliers'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[840px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Supplier</th>
                                <th class="px-3 py-2.5">GSTIN</th>
                                <th class="px-3 py-2.5 text-right">POs</th>
                                <th class="px-3 py-2.5 text-right">Grand total</th>
                                <th class="px-3 py-2.5 text-right">Share %</th>
                                <th class="px-3 py-2.5 text-right">Avg lead time</th>
                                <th class="px-3 py-2.5">Last PO</th>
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
                                <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">No supplier purchase records found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A13: Supply Type & Item Category Breakdown --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Supply type &amp; item category spend breakdown</h2>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'supply-mix'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Supply type</th>
                                <th class="px-3 py-2.5">Item category</th>
                                <th class="px-3 py-2.5 text-right">POs</th>
                                <th class="px-3 py-2.5 text-right">Lines</th>
                                <th class="px-3 py-2.5 text-right">Line total</th>
                                <th class="px-3 py-2.5 text-right">Share %</th>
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
                                <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">No purchase order items found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A14: Material & Valve Procurement Demand + Unit Price Variance --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Material &amp; valve demand + unit price variance</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Min, average, max, and latest unit prices across purchase orders.</p>
                    </div>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'material-demand'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Type</th>
                                <th class="px-3 py-2.5">Item</th>
                                <th class="px-3 py-2.5 text-right">Suppliers</th>
                                <th class="px-3 py-2.5 text-right">Qty</th>
                                <th class="px-3 py-2.5 text-right">Min price</th>
                                <th class="px-3 py-2.5 text-right">Avg price</th>
                                <th class="px-3 py-2.5 text-right">Max price</th>
                                <th class="px-3 py-2.5 text-right">Latest price</th>
                                <th class="px-3 py-2.5 text-right">Total spend</th>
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
                                <tr><td colspan="9" class="px-3 py-6 text-center text-slate-500">No catalog material or valve PO items found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A9 & A10 (Procurement) --}}
            <section class="grid gap-8 py-6 lg:grid-cols-2">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Purchase discount &amp; GST register</h2>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'purchase-tax-register'])) }}"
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
                                @forelse ($purchaseTaxRegister as $tax)
                                    <tr>
                                        <td class="px-3 py-2 font-medium">{{ $tax['tax_percentage'] }}%</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $tax['line_count'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['discount_total']) }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['taxable_value']) }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($tax['tax_amount']) }}</td>
                                        <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($tax['line_total']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">No purchase tax records found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Procurement team activity</h2>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'procurement-team'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">User</th>
                                    <th class="px-3 py-2 text-right">Created</th>
                                    <th class="px-3 py-2 text-right">Draft</th>
                                    <th class="px-3 py-2 text-right">Approved</th>
                                    <th class="px-3 py-2 text-right">Approved spend</th>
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
