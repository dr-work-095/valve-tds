@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports — Overview'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="mx-auto px-4 py-6 sm:px-6">
        @include('tenant.reports.orders.partials.header-and-filters')

        <div class="divide-y divide-slate-200 dark:divide-slate-700">
            {{-- A3b: Sales Order Execution Pipeline --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Sales order execution pipeline</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Stage funnel, cycle times, dispatch readiness, and on-hold aging.</p>
                    </div>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'execution-pipeline'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-4 border-y border-slate-100 py-4 text-xs sm:grid-cols-3 lg:grid-cols-6 dark:border-slate-700">
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Dispatch readiness queue</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['dispatch_queue_count'] }} SOs · {{ $money($pipeline['dispatch_queue_value']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Hold rate / Cancel rate</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['hold_rate'] }}% / {{ $pipeline['cancellation_rate'] }}%</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Approved → In Production</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['cycle_times']['approved_to_in_production'] !== null ? $pipeline['cycle_times']['approved_to_in_production'].' d' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">In Production → Completed</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['cycle_times']['in_production_to_completed'] !== null ? $pipeline['cycle_times']['in_production_to_completed'].' d' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Completed → Ready Dispatch</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['cycle_times']['completed_to_ready'] !== null ? $pipeline['cycle_times']['completed_to_ready'].' d' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Ready → Dispatched</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['cycle_times']['ready_to_dispatched'] !== null ? $pipeline['cycle_times']['ready_to_dispatched'].' d' : '—' }}</dd>
                    </div>
                </dl>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Stage</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Total value</th>
                                <th class="px-3 py-2.5 text-right">Avg days in stage</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @foreach ($pipeline['funnel'] as $stage)
                                <tr>
                                    <td class="px-3 py-2.5"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $stage['badge_classes'] }}">{{ $stage['label'] }}</span></td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ number_format($stage['count']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($stage['value']) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $stage['avg_days'] }} d</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($pipeline['on_hold_orders']->isNotEmpty())
                    <div class="mt-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-amber-800 dark:text-amber-300">On-hold orders ({{ $pipeline['on_hold_orders']->count() }})</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Aging: 0–2d ({{ $pipeline['hold_buckets']['0–2 days'] }}) · 3–7d ({{ $pipeline['hold_buckets']['3–7 days'] }}) · 8–14d ({{ $pipeline['hold_buckets']['8–14 days'] }}) · 15+d ({{ $pipeline['hold_buckets']['15+ days'] }})
                            </p>
                        </div>
                        <div class="mt-2 overflow-x-auto">
                            <table class="w-full min-w-[780px] text-left text-sm">
                                <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                    <tr>
                                        <th class="px-3 py-2">SO #</th>
                                        <th class="px-3 py-2">Customer</th>
                                        <th class="px-3 py-2">Requested delivery</th>
                                        <th class="px-3 py-2 text-right">Days on hold</th>
                                        <th class="px-3 py-2 text-right">Value</th>
                                        <th class="px-3 py-2">Last note</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                    @foreach ($pipeline['on_hold_orders'] as $hold)
                                        <tr>
                                            <td class="px-3 py-2"><a href="{{ route('tenant.sales-orders.show', $hold['id']) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $hold['order_number'] }}</a></td>
                                            <td class="px-3 py-2">{{ $hold['customer_name'] }}</td>
                                            <td class="px-3 py-2 {{ $hold['is_overdue'] ? 'font-semibold text-red-600' : '' }}">{{ $hold['requested_delivery_date'] }}</td>
                                            <td class="px-3 py-2 text-right tabular-nums">{{ $hold['days_in_status'] }} d</td>
                                            <td class="px-3 py-2 text-right tabular-nums">{{ $money($hold['grand_total']) }}</td>
                                            <td class="px-3 py-2 text-slate-600 dark:text-slate-300">{{ $hold['last_note'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </section>

            {{-- A1: Due & Overdue Sales Delivery Schedule --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Due &amp; overdue sales delivery schedule</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Open confirmed SO line items scheduled for delivery.</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <p class="text-xs text-slate-500 dark:text-slate-400">Total</p>
                            <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ number_format($dueSales['total_count']) }} lines · {{ $money($dueSales['total_value']) }}</p>
                        </div>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'due-sales'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[920px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">SO #</th>
                                <th class="px-3 py-2.5">Status</th>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Item</th>
                                <th class="px-3 py-2.5">Fulfilment</th>
                                <th class="px-3 py-2.5 text-right">Qty</th>
                                <th class="px-3 py-2.5">Due date</th>
                                <th class="px-3 py-2.5">Schedule</th>
                                <th class="px-3 py-2.5 text-right">Line total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($dueSales['lines']->take(50) as $line)
                                <tr>
                                    <td class="px-3 py-2.5"><a href="{{ route('tenant.sales-orders.show', $line['sales_order_id']) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $line['order_number'] }}</a></td>
                                    <td class="px-3 py-2.5"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $line['badge_classes'] }}">{{ $line['status_label'] }}</span></td>
                                    <td class="px-3 py-2.5">{{ $line['customer_name'] }}</td>
                                    <td class="px-3 py-2.5">{{ $line['description'] }}</td>
                                    <td class="px-3 py-2.5">{{ $line['fulfilment_type'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $line['quantity'] }} {{ $line['unit'] }}</td>
                                    <td class="px-3 py-2.5">{{ $line['due_date'] }}</td>
                                    <td class="px-3 py-2.5 {{ $line['is_overdue'] ? 'font-semibold text-red-600' : '' }}">{{ $line['schedule_status'] }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($line['line_total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="px-3 py-6 text-center text-slate-500">No open confirmed sales order lines match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A2: Expected Purchase Receiving Schedule --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Expected purchase receiving schedule</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Approved PO line items scheduled for receiving.</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <p class="text-xs text-slate-500 dark:text-slate-400">Total</p>
                            <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ number_format($duePurchases['total_count']) }} lines · {{ $money($duePurchases['total_value']) }}</p>
                        </div>
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'due-purchases'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[880px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">PO #</th>
                                <th class="px-3 py-2.5">Supplier</th>
                                <th class="px-3 py-2.5">Item</th>
                                <th class="px-3 py-2.5">Supply type</th>
                                <th class="px-3 py-2.5 text-right">Qty</th>
                                <th class="px-3 py-2.5">Expected date</th>
                                <th class="px-3 py-2.5">Schedule</th>
                                <th class="px-3 py-2.5 text-right">Line total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($duePurchases['lines']->take(50) as $line)
                                <tr>
                                    <td class="px-3 py-2.5"><a href="{{ route('tenant.purchase-orders.show', $line['purchase_order_id']) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $line['order_number'] }}</a></td>
                                    <td class="px-3 py-2.5">{{ $line['supplier_name'] }}</td>
                                    <td class="px-3 py-2.5">{{ $line['description'] }}</td>
                                    <td class="px-3 py-2.5">{{ $line['supply_type'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $line['quantity'] }} {{ $line['unit'] }}</td>
                                    <td class="px-3 py-2.5">{{ $line['due_date'] }}</td>
                                    <td class="px-3 py-2.5 {{ $line['is_overdue'] ? 'font-semibold text-amber-700' : '' }}">{{ $line['schedule_status'] }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($line['line_total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No approved purchase order lines match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A3: Draft Aging & Approval Bottleneck --}}
            <section class="py-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Draft aging &amp; approval bottleneck</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Aging: 0–2d ({{ $draftAging['buckets']['0–2 days'] }}) · 3–7d ({{ $draftAging['buckets']['3–7 days'] }}) · 8–14d ({{ $draftAging['buckets']['8–14 days'] }}) · 15+d ({{ $draftAging['buckets']['15+ days'] }}) · At-risk drafts: {{ $draftAging['at_risk_count'] }} · Avg approval turnaround: {{ $draftAging['avg_approval_days'] !== null ? $draftAging['avg_approval_days'].' d' : '—' }}
                        </p>
                    </div>
                    <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'draft-aging'])) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Type</th>
                                <th class="px-3 py-2.5">Order #</th>
                                <th class="px-3 py-2.5">Partner</th>
                                <th class="px-3 py-2.5">Target delivery</th>
                                <th class="px-3 py-2.5">Created by</th>
                                <th class="px-3 py-2.5 text-right">Days in draft</th>
                                <th class="px-3 py-2.5">Urgency</th>
                                <th class="px-3 py-2.5 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($draftAging['orders'] as $draft)
                                <tr>
                                    <td class="px-3 py-2.5">{{ $draft['order_type'] }}</td>
                                    <td class="px-3 py-2.5"><a href="{{ $draft['url'] }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $draft['order_number'] }}</a></td>
                                    <td class="px-3 py-2.5">{{ $draft['partner_name'] }}</td>
                                    <td class="px-3 py-2.5">{{ $draft['target_delivery_date'] }}</td>
                                    <td class="px-3 py-2.5">{{ $draft['created_by'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $draft['days_in_draft'] }} d ({{ $draft['aging_bucket'] }})</td>
                                    <td class="px-3 py-2.5">@if ($draft['at_risk'])<span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">At risk</span>@else — @endif</td>
                                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $money($draft['grand_total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No draft sales or purchase orders match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-layouts.dashboard>
