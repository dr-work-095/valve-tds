@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $qty = fn (mixed $value): string => rtrim(rtrim(number_format((float) $value, 3), '0'), '.') ?: '0';
    $activeQuery = array_filter($filters, fn (mixed $value, string $key): bool => $value !== null && $value !== '' && ! ($key === 'date_basis' && $value === 'order_date') && ! ($key === 'so_status' && $value === 'confirmed') && ! ($key === 'po_status' && $value === 'approved'), ARRAY_FILTER_USE_BOTH);
    $exportBtn = 'report-export-link';
@endphp
<x-layouts.dashboard :page-title="'Order reports — Delivery and receiving'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        @include('tenant.reports.orders.partials.header-and-filters')
        <div class="tabs-bar tabs-bar--flush">
            <nav class="tabs-list" role="tablist" aria-label="Delivery and receiving reports">
                <button id="dr-pending-send-tab" type="button" role="tab" aria-selected="true" aria-controls="dr-pending-send-panel" data-dr-tab="pending-send" title="Items still to send to customers" class="tab-btn is-active"><span>Items still to send</span></button>
                <button id="dr-pending-receive-tab" type="button" role="tab" aria-selected="false" aria-controls="dr-pending-receive-panel" data-dr-tab="pending-receive" tabindex="-1" title="Items still to receive from suppliers" class="tab-btn"><span>Items still to receive</span></button>
                <button id="dr-on-time-tab" type="button" role="tab" aria-selected="false" aria-controls="dr-on-time-panel" data-dr-tab="on-time" tabindex="-1" title="On-time delivery performance" class="tab-btn"><span>Delivered on time %</span></button>
                <button id="dr-register-tab" type="button" role="tab" aria-selected="false" aria-controls="dr-register-panel" data-dr-tab="register" tabindex="-1" title="Challan and goods receipt register" class="tab-btn"><span>Sending &amp; receiving register</span></button>
            </nav>
        </div>
        <p class="alert alert-warning mt-3">Note: Deliveries and receipts made before this feature was switched on are not recorded here. Enter a challan / goods receipt only for actual new movement, so pending quantities stay correct.</p>
        <section id="dr-pending-send-panel" role="tabpanel" aria-labelledby="dr-pending-send-tab" data-dr-panel="pending-send" tabindex="0" class="report-section">
            <div class="report-head-row">
                <h2 class="report-heading">Items still to send to customers</h2>
                <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'pending-deliveries'])) }}" class="{{ $exportBtn }}">Export CSV</a>
            </div>
            <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Items still to send">
                <div><p class="kpi-label">Value still to send<x-metric-help text="Total value of quantity not yet sent, for approved sales orders. Item total × (still to send ÷ ordered quantity)." /></p><p class="kpi-value">{{ $money($pendingDeliveries['total_pending_value']) }}</p><p class="kpi-sub">{{ $pendingDeliveries['lines']->count() }} items waiting</p></div>
                <div><p class="kpi-label">Not sent at all<x-metric-help text="Items never sent, even partly. Sent quantity is zero for these items." /></p><p class="kpi-value">{{ number_format($pendingDeliveries['unshipped_count']) }}</p><p class="kpi-sub">Items with nothing sent yet</p></div>
                <div><p class="kpi-label">Partly sent<x-metric-help text="Items sent partly. Some quantity is sent, balance is still to send." /></p><p class="kpi-value">{{ number_format($pendingDeliveries['partial_count']) }}</p><p class="kpi-sub">Items partly sent</p></div>
            </dl>
            <div class="report-meta-strip">@foreach ($pendingDeliveries['aging_buckets'] as $label => $count)<span>{{ $label }}: <strong>{{ $count }}</strong></span>@endforeach</div>
            <div class="report-table-wrap"><table class="data-table data-table--fixed data-table--report">
                <thead><tr>
                    <th>Sales order no.</th><th>Customer</th><th>Item</th>
                    <th class="text-right">Ordered quantity</th><th class="text-right">Sent so far<x-metric-help text="Total quantity sent against this item, through all challans entered so far." /></th>
                    <th class="text-right">Still to send<x-metric-help text="Ordered quantity minus sent so far. Closed items are not shown here." /></th>
                    <th class="text-right">Value still to send<x-metric-help text="Item total × (still to send ÷ ordered quantity)." /></th>
                    <th>Promised date</th><th>Status</th><th>Late period<x-metric-help text="How late we are against the promised date. “On time” means promised date is today or in future." /></th>
                </tr></thead>
                <tbody>
                @forelse ($pendingDeliveries['lines'] as $row)
                    <tr><td><a href="{{ $row['url'] }}" class="text-link font-medium">{{ $row['order_number'] }}</a><p class="report-cell-sub">Item {{ $row['line_number'] }} · {{ $row['project_reference'] }}</p></td>
                    <td>{{ $row['customer_name'] }}<p class="report-cell-sub">Customer order: {{ $row['customer_po_number'] }}</p></td>
                    <td>{{ $row['description'] }}<p class="report-cell-sub">{{ $row['fulfilment_label'] }}</p></td>
                    <td class="text-right tabular-nums">{{ $qty($row['ordered_quantity']) }} {{ $row['unit'] }}</td>
                    <td class="text-right tabular-nums">{{ $qty($row['delivered_quantity']) }}</td>
                    <td class="text-right font-medium tabular-nums">{{ $qty($row['pending_quantity']) }}</td>
                    <td class="text-right tabular-nums">{{ $money($row['pending_value']) }}</td>
                    <td>{{ $row['due_date'] }}</td>
                    <td><span class="{{ $row['badge_classes'] }}">{{ $row['status_label'] }}</span></td>
                    <td>{{ $row['aging'] }}</td></tr>
                @empty
                    <tr><td colspan="10" class="report-cell-empty">Everything is sent. No item is waiting to send.</td></tr>
                @endforelse
                </tbody></table></div>
        </section>
        <section id="dr-pending-receive-panel" role="tabpanel" aria-labelledby="dr-pending-receive-tab" data-dr-panel="pending-receive" tabindex="0" class="report-section hidden" hidden>
            <div class="report-head-row">
                <h2 class="report-heading">Items still to receive from suppliers</h2>
                <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'pending-receipts'])) }}" class="{{ $exportBtn }}">Export CSV</a>
            </div>
            <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Items still to receive">
                <div><p class="kpi-label">Value still to receive<x-metric-help text="Total value of good quantity not yet received, for approved purchase orders. Item total × (still to receive ÷ ordered quantity)." /></p><p class="kpi-value">{{ $money($pendingReceipts['total_pending_value']) }}</p><p class="kpi-sub">{{ $pendingReceipts['lines']->count() }} items waiting</p></div>
                <div><p class="kpi-label">Partly received orders<x-metric-help text="Purchase orders where at least one item is partly received. Follow up with these suppliers first." /></p><p class="kpi-value">{{ number_format($pendingReceipts['partial_po_count']) }}</p><p class="kpi-sub">Orders partly received</p></div>
                <div><p class="kpi-label">Rejected %<x-metric-help text="Rejected quantity ÷ (accepted + rejected quantity), for pending items. Rejected quantity still counts as still to receive — supplier must send good material." /></p><p class="kpi-value">{{ $pendingReceipts['rejected_rate'] }}%</p><p class="kpi-sub">Rejected share of all checked quantity</p></div>
            </dl>
            <div class="report-meta-strip">@foreach ($pendingReceipts['aging_buckets'] as $label => $count)<span>{{ $label }}: <strong>{{ $count }}</strong></span>@endforeach</div>
            <div class="report-table-wrap"><table class="data-table data-table--fixed data-table--report">
                <thead><tr>
                    <th>Purchase order no.</th><th>Supplier</th><th>Item</th>
                    <th class="text-right">Ordered quantity</th><th class="text-right">Received so far<x-metric-help text="Good (accepted) quantity received so far. Rejected quantity is counted separately." /></th>
                    <th class="text-right">Rejected so far<x-metric-help text="Quantity checked and rejected. It does not reduce “still to receive”." /></th>
                    <th class="text-right">Still to receive<x-metric-help text="Ordered quantity minus accepted quantity received so far." /></th>
                    <th class="text-right">Value still to receive</th><th>Expected date</th><th>Status</th><th>Late period</th>
                </tr></thead>
                <tbody>
                @forelse ($pendingReceipts['lines'] as $row)
                    <tr><td><a href="{{ $row['url'] }}" class="text-link font-medium">{{ $row['order_number'] }}</a><p class="report-cell-sub">Item {{ $row['line_number'] }}</p></td>
                    <td>{{ $row['supplier_name'] }}</td>
                    <td>{{ $row['description'] }}<p class="report-cell-sub">{{ $row['item_type'] }} · {{ $row['supply_label'] }}</p></td>
                    <td class="text-right tabular-nums">{{ $qty($row['ordered_quantity']) }} {{ $row['unit'] }}</td>
                    <td class="text-right tabular-nums">{{ $qty($row['received_quantity']) }}</td>
                    <td class="text-right tabular-nums">{{ $qty($row['rejected_quantity']) }}</td>
                    <td class="text-right font-medium tabular-nums">{{ $qty($row['pending_quantity']) }}</td>
                    <td class="text-right tabular-nums">{{ $money($row['pending_value']) }}</td>
                    <td>{{ $row['due_date'] }}</td>
                    <td><span class="{{ $row['badge_classes'] }}">{{ $row['status_label'] }}</span></td>
                    <td>{{ $row['aging'] }}</td></tr>
                @empty
                    <tr><td colspan="11" class="report-cell-empty">Everything is received. No item is waiting to receive.</td></tr>
                @endforelse
                </tbody></table></div>
        </section>
        <section id="dr-on-time-panel" role="tabpanel" aria-labelledby="dr-on-time-tab" data-dr-panel="on-time" tabindex="0" class="report-section hidden" hidden>
            <div class="report-head-row">
                <h2 class="report-heading">Delivered on time</h2>
                <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'on-time-delivery'])) }}" class="{{ $exportBtn }}">Export CSV</a>
            </div>
            <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Delivered on time">
                <div><p class="kpi-label">Sent on time %<x-metric-help text="Fully sent items whose final challan date is on or before the promised date, as a percentage of all fully sent items with a promised date." /></p><p class="kpi-value">{{ $onTime['customer_otd_pct'] !== null ? $onTime['customer_otd_pct'].'%' : '—' }}</p><p class="kpi-sub">{{ $onTime['customer_completed_count'] }} items fully sent</p></div>
                <div><p class="kpi-label">Received on time %<x-metric-help text="Fully received items whose final goods receipt date is on or before the expected date, as a percentage of all fully received items." /></p><p class="kpi-value">{{ $onTime['supplier_otd_pct'] !== null ? $onTime['supplier_otd_pct'].'%' : '—' }}</p><p class="kpi-sub">{{ $onTime['supplier_completed_count'] }} items fully received</p></div>
                <div><p class="kpi-label">Average late days (sent)<x-metric-help text="Average days late for fully sent items that were late. Zero means no late item." /></p><p class="kpi-value">{{ $onTime['avg_sales_slip_days'] }}</p><p class="kpi-sub">For late items only</p></div>
            </dl>
            <p class="report-note-muted">Average time to send fully: <strong>{{ $onTime['avg_sales_lead_days'] ?? '—' }}</strong> days · Average time to receive fully: <strong>{{ $onTime['avg_purchase_lead_days'] ?? '—' }}</strong> days · Average late days (received): <strong>{{ $onTime['avg_purchase_slip_days'] }}</strong></p>
            <div class="report-split-2 mt-4">
                <div><h3 class="report-subheading">Sent items — on time or late</h3><div class="report-table-wrap"><table class="data-table data-table--fixed data-table--report-sm">
                    <thead><tr><th>Sales order</th><th>Promised date</th><th>Final sent date</th><th>Result<x-metric-help text="Final sent date is the last challan date for this item." /></th></tr></thead>
                    <tbody>@forelse ($onTime['sales_lines'] as $row)<tr><td>{{ $row['order_number'] }}<p class="report-cell-sub">{{ $row['partner'] }} · Item {{ $row['line_number'] }}</p></td><td>{{ $row['promised_date'] }}</td><td>{{ $row['final_date'] }}</td><td>{{ $row['on_time'] ? 'On time' : 'Late by '.$row['days_delta'].' days' }}</td></tr>@empty<tr><td colspan="4" class="report-cell-empty">No item is fully sent yet.</td></tr>@endforelse</tbody></table></div></div>
                <div><h3 class="report-subheading">Received items — on time or late</h3><div class="report-table-wrap"><table class="data-table data-table--fixed data-table--report-sm">
                    <thead><tr><th>Purchase order</th><th>Expected date</th><th>Final received date</th><th>Result</th></tr></thead>
                    <tbody>@forelse ($onTime['purchase_lines'] as $row)<tr><td>{{ $row['order_number'] }}<p class="report-cell-sub">{{ $row['partner'] }} · Item {{ $row['line_number'] }}</p></td><td>{{ $row['promised_date'] }}</td><td>{{ $row['final_date'] }}</td><td>{{ $row['on_time'] ? 'On time' : 'Late by '.$row['days_delta'].' days' }}</td></tr>@empty<tr><td colspan="4" class="report-cell-empty">No item is fully received yet.</td></tr>@endforelse</tbody></table></div></div>
            </div>
        </section>
        <section id="dr-register-panel" role="tabpanel" aria-labelledby="dr-register-tab" data-dr-panel="register" tabindex="0" class="report-section hidden" hidden>
            <div class="report-head-row">
                <h2 class="report-heading">Sending &amp; receiving register</h2>
                <a href="{{ route('tenant.reports.orders.export.csv', array_merge($activeQuery, ['section' => 'delivery-receipt-register'])) }}" class="{{ $exportBtn }}">Export CSV</a>
            </div>
            <dl class="report-kpi-grid report-kpi-grid--3" aria-label="Register summary">
                <div><p class="kpi-label">Challans sent<x-metric-help text="Number of delivery challans (DC) recorded." /></p><p class="kpi-value">{{ number_format($register['sent_count']) }}</p><p class="kpi-sub">Value {{ $money($register['sent_value']) }}</p></div>
                <div><p class="kpi-label">Goods receipts<x-metric-help text="Number of goods receipts (GRN) recorded from suppliers." /></p><p class="kpi-value">{{ number_format($register['received_count']) }}</p><p class="kpi-sub">Value {{ $money($register['received_value']) }}</p></div>
                <div><p class="kpi-label">Total movements<x-metric-help text="Challans sent plus goods receipts, in the current filter." /></p><p class="kpi-value">{{ number_format($register['sent_count'] + $register['received_count']) }}</p><p class="kpi-sub">Sent + received</p></div>
            </dl>
            <div class="report-table-wrap"><table class="data-table data-table--fixed data-table--report">
                <thead><tr>
                    <th>Type</th><th>Date</th><th>Challan / goods receipt no.</th><th>Order no.</th><th>Party</th><th>Party challan no.</th>
                    <th class="text-right">Quantity<x-metric-help text="For sent: quantity sent in this challan. For received: good (accepted) quantity in this receipt." /></th>
                    <th class="text-right">Rejected quantity</th><th class="text-right">Value<x-metric-help text="Item total × (quantity in this challan/receipt ÷ ordered quantity)." /></th>
                </tr></thead>
                <tbody>
                @forelse ($register['rows'] as $row)
                    <tr><td class="font-medium">{{ $row['kind'] }}</td><td>{{ $row['date'] }}</td><td class="font-medium">{{ $row['doc_number'] }}</td><td>{{ $row['order_number'] }}</td><td>{{ $row['partner'] }}</td><td>{{ $row['challan'] }}</td>
                    <td class="text-right tabular-nums">{{ $qty($row['quantity']) }}</td><td class="text-right tabular-nums">{{ isset($row['rejected_quantity']) ? $qty($row['rejected_quantity']) : '—' }}</td><td class="text-right tabular-nums">{{ $money($row['value']) }}</td></tr>
                @empty
                    <tr><td colspan="9" class="report-cell-empty">No challan or goods receipt recorded yet.</td></tr>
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
                    tabs.forEach((t) => { const s = t.dataset.drTab === name; t.setAttribute('aria-selected', String(s)); t.tabIndex = s ? 0 : -1; t.classList.toggle('is-active', s); });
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
