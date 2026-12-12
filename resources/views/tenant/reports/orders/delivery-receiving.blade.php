@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $qty = fn (mixed $value): string => rtrim(rtrim(number_format((float) $value, 3), '0'), '.') ?: '0';
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
    $exportBtn = 'inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800';
@endphp
<x-layouts.dashboard :page-title="'Order reports — Delivery and receiving'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="mx-auto w-full max-w-full min-w-0 overflow-x-clip px-4 py-6 sm:px-6">
        @include('tenant.reports.orders.partials.header-and-filters')
        <div class="border-b border-slate-200 dark:border-slate-700">
            <nav class="-mb-px flex max-w-full gap-4 overflow-x-auto sm:gap-6" role="tablist" aria-label="Delivery and receiving reports">
                <button id="dr-pending-send-tab" type="button" role="tab" aria-selected="true" aria-controls="dr-pending-send-panel" data-dr-tab="pending-send" title="Items still to send to customers" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-blue-600 px-1 py-2 text-sm font-semibold text-blue-700 dark:border-blue-400 dark:text-blue-300"><span>Items still to send</span></button>
                <button id="dr-pending-receive-tab" type="button" role="tab" aria-selected="false" aria-controls="dr-pending-receive-panel" data-dr-tab="pending-receive" tabindex="-1" title="Items still to receive from suppliers" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 dark:text-slate-400"><span>Items still to receive</span></button>
                <button id="dr-on-time-tab" type="button" role="tab" aria-selected="false" aria-controls="dr-on-time-panel" data-dr-tab="on-time" tabindex="-1" title="On-time delivery performance" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 dark:text-slate-400"><span>Delivered on time %</span></button>
                <button id="dr-register-tab" type="button" role="tab" aria-selected="false" aria-controls="dr-register-panel" data-dr-tab="register" tabindex="-1" title="Challan and goods receipt register" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-slate-500 dark:text-slate-400"><span>Sending &amp; receiving register</span></button>
            </nav>
        </div>
        <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">Note: Deliveries and receipts made before this feature was switched on are not recorded here. Enter a challan / goods receipt only for actual new movement, so pending quantities stay correct.</p>
        <section id="dr-pending-send-panel" role="tabpanel" aria-labelledby="dr-pending-send-tab" data-dr-panel="pending-send" tabindex="0" class="py-6">
            <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Items still to send to customers</h2>
            <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3 lg:grid-cols-4" aria-label="Items still to send">
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Value still to send<x-metric-help text="Total value of quantity not yet sent, for approved sales orders. Item total × (still to send ÷ ordered quantity)." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $money($pendingDeliveries['total_pending_value']) }}</p><p class="mt-1 text-xs text-slate-500">{{ $pendingDeliveries['lines']->count() }} items waiting</p></div>
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Not sent at all<x-metric-help text="Items never sent, even partly. Sent quantity is zero for these items." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ number_format($pendingDeliveries['unshipped_count']) }}</p><p class="mt-1 text-xs text-slate-500">Items with nothing sent yet</p></div>
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Partly sent<x-metric-help text="Items sent partly. Some quantity is sent, balance is still to send." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ number_format($pendingDeliveries['partial_count']) }}</p><p class="mt-1 text-xs text-slate-500">Items partly sent</p></div>
                <div class="col-span-2 flex items-center justify-end sm:col-span-1"><a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'pending-deliveries'])) }}" class="{{ $exportBtn }}">Export CSV</a></div>
            </dl>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">@foreach ($pendingDeliveries['aging_buckets'] as $label => $count)<span>{{ $label }}: <strong class="text-slate-700 dark:text-slate-200">{{ $count }}</strong></span>@endforeach</div>
            <div class="mt-4 max-w-full overflow-x-auto"><table class="w-full table-fixed wrap-anywhere text-left text-sm">
                <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40"><tr>
                    <th class="px-3 py-2.5">Sales order no.</th><th class="px-3 py-2.5">Customer</th><th class="px-3 py-2.5">Item</th>
                    <th class="px-3 py-2.5 text-right">Ordered quantity</th><th class="px-3 py-2.5 text-right">Sent so far<x-metric-help text="Total quantity sent against this item, through all challans entered so far." /></th>
                    <th class="px-3 py-2.5 text-right">Still to send<x-metric-help text="Ordered quantity minus sent so far. Closed items are not shown here." /></th>
                    <th class="px-3 py-2.5 text-right">Value still to send<x-metric-help text="Item total × (still to send ÷ ordered quantity)." /></th>
                    <th class="px-3 py-2.5">Promised date</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Late period<x-metric-help text="How late we are against the promised date. “On time” means promised date is today or in future." /></th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                @forelse ($pendingDeliveries['lines'] as $row)
                    <tr><td class="px-3 py-2.5"><a href="{{ $row['url'] }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $row['order_number'] }}</a><p class="text-xs text-slate-500">Item {{ $row['line_number'] }} · {{ $row['project_reference'] }}</p></td>
                    <td class="px-3 py-2.5">{{ $row['customer_name'] }}<p class="text-xs text-slate-500">Customer order: {{ $row['customer_po_number'] }}</p></td>
                    <td class="px-3 py-2.5">{{ $row['description'] }}<p class="text-xs text-slate-500">{{ $row['fulfilment_label'] }}</p></td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $qty($row['ordered_quantity']) }} {{ $row['unit'] }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $qty($row['delivered_quantity']) }}</td>
                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $qty($row['pending_quantity']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['pending_value']) }}</td>
                    <td class="px-3 py-2.5">{{ $row['due_date'] }}</td>
                    <td class="px-3 py-2.5"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $row['badge_classes'] }}">{{ $row['status_label'] }}</span></td>
                    <td class="px-3 py-2.5">{{ $row['aging'] }}</td></tr>
                @empty
                    <tr><td colspan="10" class="px-3 py-6 text-center text-slate-500">Everything is sent. No item is waiting to send.</td></tr>
                @endforelse
                </tbody></table></div>
        </section>
        <section id="dr-pending-receive-panel" role="tabpanel" aria-labelledby="dr-pending-receive-tab" data-dr-panel="pending-receive" tabindex="0" class="hidden py-6" hidden>
            <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Items still to receive from suppliers</h2>
            <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3 lg:grid-cols-4" aria-label="Items still to receive">
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Value still to receive<x-metric-help text="Total value of good quantity not yet received, for approved purchase orders. Item total × (still to receive ÷ ordered quantity)." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $money($pendingReceipts['total_pending_value']) }}</p><p class="mt-1 text-xs text-slate-500">{{ $pendingReceipts['lines']->count() }} items waiting</p></div>
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Partly received orders<x-metric-help text="Purchase orders where at least one item is partly received. Follow up with these suppliers first." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ number_format($pendingReceipts['partial_po_count']) }}</p><p class="mt-1 text-xs text-slate-500">Orders partly received</p></div>
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Rejected %<x-metric-help text="Rejected quantity ÷ (accepted + rejected quantity), for pending items. Rejected quantity still counts as still to receive — supplier must send good material." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $pendingReceipts['rejected_rate'] }}%</p><p class="mt-1 text-xs text-slate-500">Rejected share of all checked quantity</p></div>
                <div class="col-span-2 flex items-center justify-end sm:col-span-1"><a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'pending-receipts'])) }}" class="{{ $exportBtn }}">Export CSV</a></div>
            </dl>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">@foreach ($pendingReceipts['aging_buckets'] as $label => $count)<span>{{ $label }}: <strong class="text-slate-700 dark:text-slate-200">{{ $count }}</strong></span>@endforeach</div>
            <div class="mt-4 max-w-full overflow-x-auto"><table class="w-full table-fixed wrap-anywhere text-left text-sm">
                <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40"><tr>
                    <th class="px-3 py-2.5">Purchase order no.</th><th class="px-3 py-2.5">Supplier</th><th class="px-3 py-2.5">Item</th>
                    <th class="px-3 py-2.5 text-right">Ordered quantity</th><th class="px-3 py-2.5 text-right">Received so far<x-metric-help text="Good (accepted) quantity received so far. Rejected quantity is counted separately." /></th>
                    <th class="px-3 py-2.5 text-right">Rejected so far<x-metric-help text="Quantity checked and rejected. It does not reduce “still to receive”." /></th>
                    <th class="px-3 py-2.5 text-right">Still to receive<x-metric-help text="Ordered quantity minus accepted quantity received so far." /></th>
                    <th class="px-3 py-2.5 text-right">Value still to receive</th><th class="px-3 py-2.5">Expected date</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Late period</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                @forelse ($pendingReceipts['lines'] as $row)
                    <tr><td class="px-3 py-2.5"><a href="{{ $row['url'] }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $row['order_number'] }}</a><p class="text-xs text-slate-500">Item {{ $row['line_number'] }}</p></td>
                    <td class="px-3 py-2.5">{{ $row['supplier_name'] }}</td>
                    <td class="px-3 py-2.5">{{ $row['description'] }}<p class="text-xs text-slate-500">{{ $row['item_type'] }} · {{ $row['supply_label'] }}</p></td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $qty($row['ordered_quantity']) }} {{ $row['unit'] }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $qty($row['received_quantity']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $qty($row['rejected_quantity']) }}</td>
                    <td class="px-3 py-2.5 text-right font-medium tabular-nums">{{ $qty($row['pending_quantity']) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['pending_value']) }}</td>
                    <td class="px-3 py-2.5">{{ $row['due_date'] }}</td>
                    <td class="px-3 py-2.5"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $row['badge_classes'] }}">{{ $row['status_label'] }}</span></td>
                    <td class="px-3 py-2.5">{{ $row['aging'] }}</td></tr>
                @empty
                    <tr><td colspan="11" class="px-3 py-6 text-center text-slate-500">Everything is received. No item is waiting to receive.</td></tr>
                @endforelse
                </tbody></table></div>
        </section>
        <section id="dr-on-time-panel" role="tabpanel" aria-labelledby="dr-on-time-tab" data-dr-panel="on-time" tabindex="0" class="hidden min-w-0 max-w-full py-6" hidden>
            <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Delivered on time</h2>
            <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3 lg:grid-cols-4" aria-label="Delivered on time">
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Sent on time %<x-metric-help text="Fully sent items whose final challan date is on or before the promised date, as a percentage of all fully sent items with a promised date." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $onTime['customer_otd_pct'] !== null ? $onTime['customer_otd_pct'].'%' : '—' }}</p><p class="mt-1 text-xs text-slate-500">{{ $onTime['customer_completed_count'] }} items fully sent</p></div>
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Received on time %<x-metric-help text="Fully received items whose final goods receipt date is on or before the expected date, as a percentage of all fully received items." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $onTime['supplier_otd_pct'] !== null ? $onTime['supplier_otd_pct'].'%' : '—' }}</p><p class="mt-1 text-xs text-slate-500">{{ $onTime['supplier_completed_count'] }} items fully received</p></div>
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Average late days (sent)<x-metric-help text="Average days late for fully sent items that were late. Zero means no late item." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $onTime['avg_sales_slip_days'] }}</p><p class="mt-1 text-xs text-slate-500">For late items only</p></div>
                <div class="col-span-2 flex items-center justify-end sm:col-span-1"><a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'on-time-delivery'])) }}" class="{{ $exportBtn }}">Export CSV</a></div>
            </dl>
            <p class="mt-2 text-xs text-slate-500">Average time to send fully: <strong class="text-slate-700 dark:text-slate-200">{{ $onTime['avg_sales_lead_days'] ?? '—' }}</strong> days · Average time to receive fully: <strong class="text-slate-700 dark:text-slate-200">{{ $onTime['avg_purchase_lead_days'] ?? '—' }}</strong> days · Average late days (received): <strong class="text-slate-700 dark:text-slate-200">{{ $onTime['avg_purchase_slip_days'] }}</strong></p>
            <div class="mt-4 grid max-w-full gap-6 lg:grid-cols-2">
                <div class="min-w-0"><h3 class="mb-2 text-sm font-semibold text-slate-900 dark:text-white">Sent items — on time or late</h3><div class="max-w-full overflow-x-auto"><table class="w-full table-fixed wrap-anywhere text-left text-sm">
                    <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40"><tr><th class="px-3 py-2">Sales order</th><th class="px-3 py-2">Promised date</th><th class="px-3 py-2">Final sent date</th><th class="px-3 py-2">Result<x-metric-help text="Final sent date is the last challan date for this item." /></th></tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">@forelse ($onTime['sales_lines'] as $row)<tr><td class="px-3 py-2">{{ $row['order_number'] }}<p class="text-xs text-slate-500">{{ $row['partner'] }} · Item {{ $row['line_number'] }}</p></td><td class="px-3 py-2">{{ $row['promised_date'] }}</td><td class="px-3 py-2">{{ $row['final_date'] }}</td><td class="px-3 py-2">{{ $row['on_time'] ? 'On time' : 'Late by '.$row['days_delta'].' days' }}</td></tr>@empty<tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">No item is fully sent yet.</td></tr>@endforelse</tbody></table></div></div>
                <div class="min-w-0"><h3 class="mb-2 text-sm font-semibold text-slate-900 dark:text-white">Received items — on time or late</h3><div class="max-w-full overflow-x-auto"><table class="w-full table-fixed wrap-anywhere text-left text-sm">
                    <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40"><tr><th class="px-3 py-2">Purchase order</th><th class="px-3 py-2">Expected date</th><th class="px-3 py-2">Final received date</th><th class="px-3 py-2">Result</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">@forelse ($onTime['purchase_lines'] as $row)<tr><td class="px-3 py-2">{{ $row['order_number'] }}<p class="text-xs text-slate-500">{{ $row['partner'] }} · Item {{ $row['line_number'] }}</p></td><td class="px-3 py-2">{{ $row['promised_date'] }}</td><td class="px-3 py-2">{{ $row['final_date'] }}</td><td class="px-3 py-2">{{ $row['on_time'] ? 'On time' : 'Late by '.$row['days_delta'].' days' }}</td></tr>@empty<tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">No item is fully received yet.</td></tr>@endforelse</tbody></table></div></div>
            </div>
        </section>
        <section id="dr-register-panel" role="tabpanel" aria-labelledby="dr-register-tab" data-dr-panel="register" tabindex="0" class="hidden py-6" hidden>
            <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">Sending &amp; receiving register</h2>
            <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3 lg:grid-cols-4" aria-label="Register summary">
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Challans sent<x-metric-help text="Number of delivery challans (DC) recorded." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ number_format($register['sent_count']) }}</p><p class="mt-1 text-xs text-slate-500">Value {{ $money($register['sent_value']) }}</p></div>
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Goods receipts<x-metric-help text="Number of goods receipts (GRN) recorded from suppliers." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ number_format($register['received_count']) }}</p><p class="mt-1 text-xs text-slate-500">Value {{ $money($register['received_value']) }}</p></div>
                <div><p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total movements<x-metric-help text="Challans sent plus goods receipts, in the current filter." /></p><p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ number_format($register['sent_count'] + $register['received_count']) }}</p><p class="mt-1 text-xs text-slate-500">Sent + received</p></div>
                <div class="col-span-2 flex items-center justify-end sm:col-span-1"><a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'delivery-receipt-register'])) }}" class="{{ $exportBtn }}">Export CSV</a></div>
            </dl>
            <div class="mt-4 max-w-full overflow-x-auto"><table class="w-full table-fixed wrap-anywhere text-left text-sm">
                <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40"><tr>
                    <th class="px-3 py-2.5">Type</th><th class="px-3 py-2.5">Date</th><th class="px-3 py-2.5">Challan / goods receipt no.</th><th class="px-3 py-2.5">Order no.</th><th class="px-3 py-2.5">Party</th><th class="px-3 py-2.5">Party challan no.</th>
                    <th class="px-3 py-2.5 text-right">Quantity<x-metric-help text="For sent: quantity sent in this challan. For received: good (accepted) quantity in this receipt." /></th>
                    <th class="px-3 py-2.5 text-right">Rejected quantity</th><th class="px-3 py-2.5 text-right">Value<x-metric-help text="Item total × (quantity in this challan/receipt ÷ ordered quantity)." /></th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                @forelse ($register['rows'] as $row)
                    <tr><td class="px-3 py-2.5 font-medium">{{ $row['kind'] }}</td><td class="px-3 py-2.5">{{ $row['date'] }}</td><td class="px-3 py-2.5 font-medium">{{ $row['doc_number'] }}</td><td class="px-3 py-2.5">{{ $row['order_number'] }}</td><td class="px-3 py-2.5">{{ $row['partner'] }}</td><td class="px-3 py-2.5">{{ $row['challan'] }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $qty($row['quantity']) }}</td><td class="px-3 py-2.5 text-right tabular-nums">{{ isset($row['rejected_quantity']) ? $qty($row['rejected_quantity']) : '—' }}</td><td class="px-3 py-2.5 text-right tabular-nums">{{ $money($row['value']) }}</td></tr>
                @empty
                    <tr><td colspan="9" class="px-3 py-6 text-center text-slate-500">No challan or goods receipt recorded yet.</td></tr>
                @endforelse
                </tbody></table></div>
        </section>
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const tabs = [...document.querySelectorAll('[data-dr-tab]')];
                const panels = [...document.querySelectorAll('[data-dr-panel]')];
                const key = 'delivery-receiving-tab';
                const activate = (name, hist = true) => {
                    tabs.forEach((t) => { const s = t.dataset.drTab === name; t.setAttribute('aria-selected', String(s)); t.tabIndex = s ? 0 : -1; t.classList.toggle('border-blue-600', s); t.classList.toggle('text-blue-700', s); t.classList.toggle('dark:border-blue-400', s); t.classList.toggle('dark:text-blue-300', s); t.classList.toggle('border-transparent', !s); t.classList.toggle('text-slate-500', !s); });
                    panels.forEach((p) => { const a = p.dataset.drPanel === name; p.hidden = !a; p.classList.toggle('hidden', !a); });
                    try { sessionStorage.setItem(key, name); } catch (e) {}
                    if (hist) history.replaceState(null, '', '#' + name);
                };
                const resolve = () => { const h = location.hash.replace('#',''); if (tabs.some((t)=>t.dataset.drTab===h)) return h; try { const s = sessionStorage.getItem(key); if (s && tabs.some((t)=>t.dataset.drTab===s)) return s; } catch(e){} return 'pending-send'; };
                tabs.forEach((t, i) => {
                    t.addEventListener('click', () => activate(t.dataset.drTab));
                    t.addEventListener('keydown', (e) => { if (!['ArrowLeft','ArrowRight','Home','End'].includes(e.key)) return; e.preventDefault(); let n = i; if (e.key==='ArrowRight') n=(i+1)%tabs.length; if (e.key==='ArrowLeft') n=(i-1+tabs.length)%tabs.length; if (e.key==='Home') n=0; if (e.key==='End') n=tabs.length-1; tabs[n].focus(); tabs[n].click(); });
                });
                addEventListener('hashchange', () => activate(resolve(), false));
                activate(resolve(), false);
            });
        </script>
    @endpush
    </div>
</x-layouts.dashboard>
