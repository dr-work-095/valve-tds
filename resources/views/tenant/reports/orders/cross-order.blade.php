@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports — Cross-order & links'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="mx-auto px-4 py-6 sm:px-6">
        @include('tenant.reports.orders.partials.header-and-filters')

        <div class="divide-y divide-slate-200 dark:divide-slate-700">
            {{-- A15: Linked SO <-> PO Margin & Schedule Alignment --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Linked SO ↔ PO margin &amp; schedule alignment</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Indicative pre-tax gross margin and delivery schedule comparison across linked sales and purchase orders.</p>
                    </div>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'so-po-margin'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[920px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">SO #</th>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Linked PO(s)</th>
                                <th class="px-3 py-2.5">SO delivery / PO delivery</th>
                                <th class="px-3 py-2.5 text-right">SO subtotal</th>
                                <th class="px-3 py-2.5 text-right">PO subtotal</th>
                                <th class="px-3 py-2.5 text-right">Est. margin</th>
                                <th class="px-3 py-2.5">Alignment</th>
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
                                <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No linked SO–PO references match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A16: Uncovered Outsourcing / Trading Sales Orders --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Uncovered outsourcing / trading sales orders</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Open confirmed SOs containing outsourcing or trading items without any linked PO.</p>
                    </div>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'uncovered-so'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">SO #</th>
                                <th class="px-3 py-2.5">Status</th>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Requested delivery</th>
                                <th class="px-3 py-2.5 text-right">External lines</th>
                                <th class="px-3 py-2.5 text-right">Uncovered value</th>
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
                                <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">All open outsourcing/trading sales orders have linked purchase orders.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A17 & A18 --}}
            <section class="grid gap-8 py-6 lg:grid-cols-2">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Dual-role business partner summary</h2>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'partner-ledger'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">Partner</th>
                                    <th class="px-3 py-2 text-right">Sales (SO)</th>
                                    <th class="px-3 py-2 text-right">Purchases (PO)</th>
                                    <th class="px-3 py-2 text-right">Net balance</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                @forelse ($partners as $row)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <a href="{{ route('tenant.contacts.show', $row['contact_id']) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $row['name'] }}</a>
                                            @if ($row['is_dual_role'])<span class="ml-1.5 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700">Dual role</span>@endif
                                        </td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($row['sales_total']) }} ({{ $row['so_count'] }})</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($row['purchase_total']) }} ({{ $row['po_count'] }})</td>
                                        <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $money($row['net_balance']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">No partner order activity found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Datasheet-to-sales-order reference</h2>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'datasheet-conversion'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200">Export CSV</a>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-3 py-2">Valve model</th>
                                    <th class="px-3 py-2 text-right">Datasheets</th>
                                    <th class="px-3 py-2 text-right">Projects</th>
                                    <th class="px-3 py-2 text-right">Matched SOs</th>
                                    <th class="px-3 py-2 text-right">Matched value</th>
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
                                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">No generated datasheets match the selected filters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-layouts.dashboard>
