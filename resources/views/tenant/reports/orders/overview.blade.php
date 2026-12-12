@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
@endphp
<x-layouts.dashboard :page-title="'Order reports — Overview'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="mx-auto px-4 py-6 sm:px-6">
        @include('tenant.reports.orders.partials.header-and-filters')

        {{-- Overview report tabs (small titles) --}}
        <div class="border-b border-slate-200 dark:border-slate-700">
            <nav class="-mb-px flex gap-4 overflow-x-auto sm:gap-6" role="tablist" aria-label="Overview reports">
                <button id="overview-execution-pipeline-tab" type="button" role="tab" aria-selected="true" aria-controls="overview-execution-pipeline-panel" data-overview-tab="execution-pipeline" title="Sales orders: work progress" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-blue-600 px-1 py-2 text-sm font-semibold text-blue-700 transition-colors dark:border-blue-400 dark:text-blue-300">
                    <span>Work progress</span>
                </button>
                <button id="overview-due-sales-tab" type="button" role="tab" aria-selected="false" aria-controls="overview-due-sales-panel" data-overview-tab="due-sales" tabindex="-1" title="Sales delivery dates" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Delivery dates</span>
                </button>
                <button id="overview-due-purchases-tab" type="button" role="tab" aria-selected="false" aria-controls="overview-due-purchases-panel" data-overview-tab="due-purchases" tabindex="-1" title="Purchase delivery dates" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Purchase dates</span>
                </button>
                <button id="overview-draft-aging-tab" type="button" role="tab" aria-selected="false" aria-controls="overview-draft-aging-panel" data-overview-tab="draft-aging" tabindex="-1" title="Draft orders waiting for approval" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 transition-colors hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <span>Waiting for approval</span>
                </button>
            </nav>
        </div>

        <div>
            {{-- A3b: Sales Order Execution Pipeline --}}
            <section id="overview-execution-pipeline-panel" role="tabpanel" aria-labelledby="overview-execution-pipeline-tab" data-overview-panel="execution-pipeline" tabindex="0" class="py-6">
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Sales work progress">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Approved sales<x-metric-help text="Total value of all approved sales orders. Draft and cancelled orders are not counted." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $money($kpis['confirmed_sales_value']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $kpis['confirmed_sales_count'] }} sales orders ({{ $kpis['open_confirmed_count'] }} open / {{ $kpis['fulfilled_sales_count'] }} sent)</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Orders waiting for purchase<x-metric-help text="Open sales orders that need items from outside suppliers. No purchase order is made for these items yet." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['uncovered_so_count'] > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['uncovered_so_count']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['uncovered_so_value']) }}</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'execution-pipeline'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>

                <dl class="mt-4 grid grid-cols-2 gap-4 border-y border-slate-100 py-4 text-xs sm:grid-cols-3 lg:grid-cols-6 dark:border-slate-700">
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Ready to send<x-metric-help text="Orders that are ready and waiting to be sent to the customer. The value is their total amount." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['dispatch_queue_count'] }} orders · {{ $money($pipeline['dispatch_queue_value']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">On hold % / Cancelled %<x-metric-help text="Out of all orders except drafts, this shows the percentage kept on hold and the percentage cancelled." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['hold_rate'] }}% / {{ $pipeline['cancellation_rate'] }}%</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Approval to production start<x-metric-help text="Average days from approval to production start. A dash means no order has reached this stage yet." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['cycle_times']['approved_to_in_production'] !== null ? $pipeline['cycle_times']['approved_to_in_production'].' d' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Production time<x-metric-help text="Average days taken to complete production once it starts. A dash means no order has completed production yet." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['cycle_times']['in_production_to_completed'] !== null ? $pipeline['cycle_times']['in_production_to_completed'].' d' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Production done to ready to send<x-metric-help text="Average days from production complete to ready to send. A dash means no order has reached this stage yet." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['cycle_times']['completed_to_ready'] !== null ? $pipeline['cycle_times']['completed_to_ready'].' d' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Ready to sent<x-metric-help text="Average days from ready to actually sent. A dash means no order has been sent yet." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $pipeline['cycle_times']['ready_to_dispatched'] !== null ? $pipeline['cycle_times']['ready_to_dispatched'].' d' : '—' }}</dd>
                    </div>
                </dl>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Step</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Total value</th>
                                <th class="px-3 py-2.5 text-right">Average days in step</th>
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
                            <h3 class="text-sm font-semibold text-amber-800 dark:text-amber-300">Orders on hold ({{ $pipeline['on_hold_orders']->count() }})</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Waiting for: 0–2 days ({{ $pipeline['hold_buckets']['0–2 days'] }}) · 3–7 days ({{ $pipeline['hold_buckets']['3–7 days'] }}) · 8–14 days ({{ $pipeline['hold_buckets']['8–14 days'] }}) · 15+ days ({{ $pipeline['hold_buckets']['15+ days'] }})
                            </p>
                        </div>
                        <div class="mt-2 overflow-x-auto">
                            <table class="w-full min-w-[780px] text-left text-sm">
                                <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                                    <tr>
                                        <th class="px-3 py-2">Sales order no.</th>
                                        <th class="px-3 py-2">Customer</th>
                                        <th class="px-3 py-2">Customer delivery date</th>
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
            <section id="overview-due-sales-panel" role="tabpanel" aria-labelledby="overview-due-sales-tab" data-overview-panel="due-sales" tabindex="0" class="hidden py-6" hidden>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3" aria-label="Sales delivery dates">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total items due<x-metric-help text="Number of open sales order items due for delivery, and their total value. One “item” means one line in an order." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($dueSales['total_count']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">items · {{ $money($dueSales['total_value']) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Late sales items<x-metric-help text="Sales order items whose delivery date has passed but are still not delivered. The value is their total amount." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $kpis['overdue_sales_count'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white' }}">{{ number_format($kpis['overdue_sales_count']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Value {{ $money($kpis['overdue_sales_value']) }}</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-1">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'due-sales'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[920px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Sales order no.</th>
                                <th class="px-3 py-2.5">Status</th>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Item</th>
                                <th class="px-3 py-2.5">How item will be made</th>
                                <th class="px-3 py-2.5 text-right">Quantity</th>
                                <th class="px-3 py-2.5">Delivery date</th>
                                <th class="px-3 py-2.5">On time?</th>
                                <th class="px-3 py-2.5 text-right">Item total</th>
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
                                <tr><td colspan="9" class="px-3 py-6 text-center text-slate-500">No open approved sales order items match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A2: Expected Purchase Receiving Schedule --}}
            <section id="overview-due-purchases-panel" role="tabpanel" aria-labelledby="overview-due-purchases-tab" data-overview-panel="due-purchases" tabindex="0" class="hidden py-6" hidden>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3 lg:grid-cols-4" aria-label="Purchase delivery dates">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total items coming<x-metric-help text="Approved purchase order items still waiting to be received, and their total value. One “item” means one line in an order." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ number_format($duePurchases['total_count']) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">items · {{ $money($duePurchases['total_value']) }}</p>
                    </div>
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
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'due-purchases'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[880px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Purchase order no.</th>
                                <th class="px-3 py-2.5">Supplier</th>
                                <th class="px-3 py-2.5">Item</th>
                                <th class="px-3 py-2.5">Purchase type</th>
                                <th class="px-3 py-2.5 text-right">Quantity</th>
                                <th class="px-3 py-2.5">Expected delivery date</th>
                                <th class="px-3 py-2.5">On time?</th>
                                <th class="px-3 py-2.5 text-right">Item total</th>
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
                                <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No approved purchase order items match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- A3: Draft Aging & Approval Bottleneck --}}
            <section id="overview-draft-aging-panel" role="tabpanel" aria-labelledby="overview-draft-aging-tab" data-overview-panel="draft-aging" tabindex="0" class="hidden py-6" hidden>
                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3 lg:grid-cols-4" aria-label="Draft orders waiting for approval">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Draft orders waiting<x-metric-help text="Total draft (not yet approved) sales orders and purchase orders still waiting for approval." /></p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-slate-900 dark:text-white">{{ $kpis['draft_sales_count'] + $kpis['draft_purchase_count'] }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Sales {{ $kpis['draft_sales_count'] }} · Purchase {{ $kpis['draft_purchase_count'] }}</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-end sm:col-span-2 sm:col-start-2">
                        <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'draft-aging'])) }}"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">Export CSV</a>
                    </div>
                </dl>

                <dl class="mt-4 grid grid-cols-2 gap-4 border-y border-slate-100 py-4 text-xs sm:grid-cols-3 lg:grid-cols-6 dark:border-slate-700">
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">0–2 days<x-metric-help text="Number of draft orders waiting for approval for 0 to 2 days." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $draftAging['buckets']['0–2 days'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">3–7 days<x-metric-help text="Number of draft orders waiting for approval for 3 to 7 days." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $draftAging['buckets']['3–7 days'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">8–14 days<x-metric-help text="Number of draft orders waiting for approval for 8 to 14 days." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $draftAging['buckets']['8–14 days'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">15+ days<x-metric-help text="Draft orders waiting for approval for more than 15 days. These need attention soon." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $draftAging['buckets']['15+ days'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Urgent drafts<x-metric-help text="Draft orders whose delivery date is within the next 7 days. Approve these soon, otherwise delivery may become late." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $draftAging['at_risk_count'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Average approval time<x-metric-help text="Average days taken to approve a sales order, from the day it was created to the day it was approved." /></dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $draftAging['avg_approval_days'] !== null ? $draftAging['avg_approval_days'].' d' : '—' }}</dd>
                    </div>
                </dl>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                            <tr>
                                <th class="px-3 py-2.5">Type</th>
                                <th class="px-3 py-2.5">Order #</th>
                                <th class="px-3 py-2.5">Partner</th>
                                <th class="px-3 py-2.5">Target delivery</th>
                                <th class="px-3 py-2.5">Created by</th>
                                <th class="px-3 py-2.5 text-right">Days waiting</th>
                                <th class="px-3 py-2.5">Needs fast approval?</th>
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
                                <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No draft (not yet approved) sales or purchase orders match the selected filters.</td></tr>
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
                        tab.classList.toggle('border-blue-600', selected);
                        tab.classList.toggle('text-blue-700', selected);
                        tab.classList.toggle('dark:border-blue-400', selected);
                        tab.classList.toggle('dark:text-blue-300', selected);
                        tab.classList.toggle('border-transparent', !selected);
                        tab.classList.toggle('text-slate-500', !selected);
                        tab.classList.toggle('dark:text-slate-400', !selected);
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
