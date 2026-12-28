@php
    $display = fn (mixed $value) => filled($value) ? $value : '—';
    $money = fn (mixed $value) => number_format((float) $value, 2);
    $statusEnum = $salesOrder->statusEnum();
    $allowedNextStatuses = $salesOrder->allowedNextStatuses();

    $deliveriesList = $deliveries ?? collect();
    $canRecordDelivery = ! in_array($salesOrder->status, ['draft', 'cancelled', 'delivered', 'on_hold'], true);
    $totalOrderedQty = (float) $salesOrder->items->sum(fn ($item) => (float) $item->quantity);
    $totalDeliveredQty = (float) $salesOrder->items->sum(fn ($item) => (float) ($item->delivered_quantity ?? 0));
    $deliveredLineCount = $salesOrder->items->filter(fn ($item) => in_array($item->fulfilment_status ?? 'pending', ['delivered', 'closed'], true))->count();
    $historyCount = $purchaseOrderReferences->count() + $statusActivities->count();

    $lifecycleSteps = [
        ['key' => 'draft', 'label' => 'Draft'],
        ['key' => 'approved', 'label' => 'Approved'],
        ['key' => 'in_production', 'label' => 'In production'],
        ['key' => 'production_completed', 'label' => 'Done'],
        ['key' => 'under_inspection', 'label' => 'Testing'],
        ['key' => 'ready_for_dispatch', 'label' => 'Ready'],
        ['key' => 'dispatched', 'label' => 'Dispatched'],
        ['key' => 'delivered', 'label' => 'Delivered'],
    ];
    $statusToStepIndex = [
        'draft' => 0,
        'approved' => 1,
        'in_production' => 2,
        'on_hold' => 2,
        'production_completed' => 3,
        'under_inspection' => 4,
        'ready_for_dispatch' => 5,
        'partially_dispatched' => 6,
        'dispatched' => 6,
        'delivered' => 7,
        'cancelled' => -1,
    ];
    $currentStepIndex = $statusToStepIndex[$salesOrder->status] ?? 0;
@endphp
<x-layouts.dashboard :page-title="$salesOrder->order_number" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <ul class="alert-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <header class="page-header">
            <div>
                <div class="page-title-row">
                    <h1 class="page-title">{{ $salesOrder->order_number }}</h1>
                    <span class="{{ $statusEnum->badgeClasses() }}">
                        {{ $statusEnum->label() }}
                    </span>
                </div>
                <p class="page-subtitle">{{ $salesOrder->customer_name }} · {{ $salesOrder->order_date->format('d M Y') }}</p>
            </div>
            <div class="so-header-actions">
                @if ($salesOrder->status === 'draft')
                    <a href="{{ route('tenant.sales-orders.edit', $salesOrder) }}" class="btn btn-outline-neutral">Edit order</a>
                @else
                    <a href="{{ route('tenant.sales-orders.pdf', $salesOrder) }}" target="_blank" rel="noopener" class="btn btn-outline-neutral">View PDF</a>
                @endif
                <details id="salesOrderActions" class="action-menu">
                    <summary class="action-menu-trigger">
                        Actions
                        <svg class="nav-icon" style="width:1rem;height:1rem" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="action-menu-panel">
                        <a href="{{ route('tenant.sales-orders.pdf', $salesOrder) }}" target="_blank" rel="noopener" class="action-menu-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
                            <span>View PDF</span>
                        </a>
                        @if ($salesOrder->status === 'draft')
                            <a href="{{ route('tenant.sales-orders.edit', $salesOrder) }}" class="action-menu-item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18.5 3.5 2 2L8 18l-4 1 1-4z"/><path d="m13.5 6.5 4 4"/></svg>
                                <span>Edit sales order</span>
                            </a>
                            <form method="POST" action="{{ route('tenant.sales-orders.destroy', $salesOrder) }}" onsubmit="return confirm('Delete this draft sales order?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action-menu-item action-menu-item--danger">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg>
                                    <span>Delete</span>
                                </button>
                            </form>
                        @elseif ($salesOrder->canCreatePurchaseOrder())
                            <form method="POST" action="{{ route('tenant.sales-orders.convert-to-purchase-order', $salesOrder) }}">
                                @csrf
                                <button type="submit" class="action-menu-item">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                                    <span>Create purchase order</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </details>
            </div>
        </header>

        {{-- Order lifecycle stepper --}}
        <div class="order-stepper-card" aria-label="Order progress">
            <div class="order-stepper">
                @foreach ($lifecycleSteps as $index => $step)
                    @php
                        $isDone = $currentStepIndex > $index && $salesOrder->status !== 'cancelled';
                        $isCurrent = $currentStepIndex === $index && ! in_array($salesOrder->status, ['cancelled', 'on_hold'], true);
                    @endphp
                    <div @class(['order-step', 'is-done' => $isDone, 'is-current' => $isCurrent])>
                        <span class="order-step-node">
                            <span class="order-step-dot" aria-hidden="true">{{ $isDone ? '✓' : $index + 1 }}</span>
                            <span class="order-step-label">{{ $step['label'] }}</span>
                        </span>
                        @if (! $loop->last)
                            <span class="order-step-line" aria-hidden="true"></span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Tabs --}}
        <div class="tabs-bar mt-4">
            <nav class="tabs-list" role="tablist" aria-label="Sales order sections">
                <button id="so-details-tab" type="button" role="tab" aria-selected="true" aria-controls="so-details-panel" data-so-tab="details" class="tab-btn is-active">
                    <span>Order details</span>
                </button>
                <button id="so-deliveries-tab" type="button" role="tab" aria-selected="false" aria-controls="so-deliveries-panel" data-so-tab="deliveries" tabindex="-1" class="tab-btn">
                    <span>Delivery challans</span>
                    <span class="tab-count">{{ $deliveriesList->count() }}</span>
                </button>
                <button id="so-history-tab" type="button" role="tab" aria-selected="false" aria-controls="so-history-panel" data-so-tab="history" tabindex="-1" class="tab-btn">
                    <span>POs &amp; history</span>
                    <span class="tab-count">{{ $historyCount }}</span>
                </button>
            </nav>
        </div>

        {{-- Tab 1: Order details --}}
        <div id="so-details-panel" role="tabpanel" aria-labelledby="so-details-tab" data-so-panel="details" tabindex="0" class="tab-panel order-section-stack">
            <dl class="report-kpi-grid report-kpi-grid--4" aria-label="Order summary">
                <div>
                    <p class="kpi-label">Order total</p>
                    <p class="kpi-value">{{ $money($salesOrder->grand_total) }}</p>
                    <p class="kpi-sub">{{ $salesOrder->items->count() }} {{ \Illuminate\Support\Str::plural('item', $salesOrder->items->count()) }}</p>
                </div>
                <div>
                    <p class="kpi-label">Delivery</p>
                    <p class="kpi-value">{{ $deliveredLineCount }} / {{ $salesOrder->items->count() }}</p>
                    <p class="kpi-sub">{{ $totalDeliveredQty }} of {{ $totalOrderedQty }} qty sent</p>
                </div>
                <div>
                    <p class="kpi-label">Delivery date</p>
                    <p class="kpi-value" style="font-size: 1.0625rem;">{{ $display($salesOrder->requested_delivery_date?->format('d M Y')) }}</p>
                    <p class="kpi-sub">{{ \App\Support\GstTaxCalculator::supplyTypeLabel($salesOrder->tax_supply_type) }}@if (filled($salesOrder->place_of_supply)) · {{ $salesOrder->place_of_supply }}@endif</p>
                </div>
                <div>
                    <p class="kpi-label">Customer PO no.</p>
                    <p class="kpi-value" style="font-size: 1.0625rem;">{{ $display($salesOrder->customer_po_number) }}</p>
                    <p class="kpi-sub">Project: {{ $display($salesOrder->project_reference) }}</p>
                </div>
            </dl>

            @if ($allowedNextStatuses !== [])
                <section class="panel panel-body--sm">
                    <div class="status-bar">
                        <div>
                            <h2 class="section-heading--sm">Change status</h2>
                            <p class="mt-1 text-xs text-muted">Update where this order is right now.</p>
                        </div>
                        <form method="POST" action="{{ route('tenant.sales-orders.status.update', $salesOrder) }}" class="status-bar-form">
                            @csrf
                            @method('PATCH')
                            <div class="status-field-select">
                                <label for="salesOrderNextStatus" class="form-label form-label--sm">New status</label>
                                <select id="salesOrderNextStatus" name="status" required class="tom-select form-control">
                                    @foreach ($allowedNextStatuses as $nextStatus)
                                        <option value="{{ $nextStatus->value }}" @selected(old('status') === $nextStatus->value)>{{ $nextStatus->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="status-field-note">
                                <label for="salesOrderStatusNote" class="form-label form-label--sm">Note (optional)</label>
                                <input id="salesOrderStatusNote" name="status_note" type="text" maxlength="500" value="{{ old('status_note') }}" placeholder="e.g. Work started, or waiting for material" class="form-control">
                            </div>
                            <button type="submit" class="btn btn-primary">Save status</button>
                        </form>
                    </div>
                </section>
            @endif

            <section class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">Order items</h2>
                    <span class="text-xs text-muted">{{ $salesOrder->items->count() }} {{ \Illuminate\Support\Str::plural('item', $salesOrder->items->count()) }}</span>
                </div>
                <div class="table-scroll">
                    <table class="data-table order-lines-table">
                        <thead>
                            <tr>
                                <th style="width: 3rem;">#</th>
                                <th>Item</th>
                                <th class="text-right" style="width: 6.5rem;">Qty</th>
                                <th class="text-right" style="width: 6.5rem;">Sent</th>
                                <th class="text-right" style="width: 7rem;">Rate</th>
                                <th class="text-right" style="width: 5rem;">Disc.</th>
                                <th class="text-right" style="width: 8rem;">GST</th>
                                <th class="text-right" style="width: 7.5rem;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($salesOrder->items as $item)
                                @php
                                    $itemQty = (float) $item->quantity;
                                    $itemSent = (float) ($item->delivered_quantity ?? 0);
                                    $fulfilmentEnum = \App\Enums\SalesLineFulfilmentStatus::fromValue($item->fulfilment_status ?? 'pending');
                                    $dotModifier = match (true) {
                                        in_array($fulfilmentEnum->value, ['delivered', 'closed'], true) || ($itemQty > 0 && $itemSent >= $itemQty) => 'status-circle--done',
                                        $itemSent > 0 => 'status-circle--partial',
                                        default => 'status-circle--pending',
                                    };
                                @endphp
                                <tr>
                                    <td class="text-muted tabular-nums">{{ $item->line_number }}</td>
                                    <td>
                                        <p class="order-line-desc">
                                            <span>{{ $item->description }}</span>
                                            <span class="status-circle {{ $dotModifier }}" title="{{ $fulfilmentEnum->label() }}" aria-label="{{ $fulfilmentEnum->label() }}"></span>
                                        </p>
                                        <p class="order-line-meta">
                                            @if ($item->hsn_code)
                                                HSN/SAC: <span class="font-mono">{{ $item->hsn_code }}</span> ·
                                            @endif
                                            {{ \Illuminate\Support\Str::headline($item->fulfilment_type) }} · {{ $item->delivery_date ? 'Delivery '.$item->delivery_date->format('d M Y') : 'No delivery date' }}
                                        </p>
                                    </td>
                                    <td class="text-right tabular-nums"><span class="order-qty-main">{{ $item->quantity }} {{ $item->unit }}</span></td>
                                    <td class="text-right tabular-nums">{{ $itemSent }} {{ $item->unit }}</td>
                                    <td class="text-right tabular-nums">{{ $money($item->unit_price) }}</td>
                                    <td class="text-right tabular-nums">{{ $item->discount_percentage }}%</td>
                                    <td class="text-right">
                                        @if ($item->taxes->isNotEmpty())
                                            <p class="font-medium tabular-nums">{{ $money($item->tax_amount) }}</p>
                                            <p class="order-line-meta">
                                                {{ $item->taxes->map(fn ($t) => $t->component_name.' '.number_format((float) $t->rate, 2).'%')->implode(' + ') }}
                                            </p>
                                        @else
                                            {{ $item->tax_percentage }}%
                                        @endif
                                    </td>
                                    <td class="text-right font-semibold tabular-nums">{{ $money($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="order-summary-footer">
                    <div class="split-summary">
                        <section>
                            <h2 class="section-heading--sm">Remarks</h2>
                            <p class="mt-2 whitespace-pre-line text-sm text-muted">{{ $display($salesOrder->notes) }}</p>
                        </section>
                        <dl class="summary-box">
                            <div class="summary-row"><dt>Subtotal</dt><dd class="tabular-nums">{{ $money($salesOrder->subtotal) }}</dd></div>
                            <div class="summary-row"><dt>Discount</dt><dd class="tabular-nums">{{ $money($salesOrder->discount_total) }}</dd></div>
                            <div class="summary-row"><dt>Before tax</dt><dd class="tabular-nums">{{ $money($salesOrder->taxable_total ?: ((float) $salesOrder->subtotal - (float) $salesOrder->discount_total)) }}</dd></div>
                            @if (is_array($salesOrder->tax_summary) && $salesOrder->tax_summary !== [])
                                @foreach ($salesOrder->tax_summary as $taxRow)
                                    <div class="summary-row summary-row--sub">
                                        <dt>{{ $taxRow['name'] }} ({{ number_format((float) $taxRow['rate'], 2) }}%)</dt>
                                        <dd class="tabular-nums">{{ $money($taxRow['tax_amount']) }}</dd>
                                    </div>
                                @endforeach
                            @endif
                            <div class="summary-row"><dt>Total GST</dt><dd class="tabular-nums">{{ $money($salesOrder->tax_total) }}</dd></div>
                            <div class="summary-row summary-row--total"><dt>Final total</dt><dd class="tabular-nums">{{ $money($salesOrder->grand_total) }}</dd></div>
                        </dl>
                    </div>
                </div>
            </section>
        </div>

        {{-- Tab 2: Deliveries / Challans --}}
        <div id="so-deliveries-panel" role="tabpanel" aria-labelledby="so-deliveries-tab" data-so-panel="deliveries" tabindex="0" class="tab-panel order-section-stack hidden" hidden>
            @if ($canRecordDelivery)
                <section class="panel">
                    <div class="panel-header">
                        <div>
                            <h2 class="panel-title">Add delivery challan</h2>
                            <p class="panel-subtitle">Enter qty sent now. Leave blank or 0 for items not in this challan. @if(($deliverySettings['allow_over_delivery'] ?? false)) Extra qty up to {{ $deliverySettings['over_delivery_limit_percent'] }}% allowed.@else Extra qty above order is not allowed.@endif</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('tenant.sales-orders.deliveries.store', $salesOrder) }}" class="panel-body">
                        @csrf
                        <div class="form-grid form-grid--4">
                            <div>
                                <label for="delivery_date" class="form-label form-label--sm">Challan date *</label>
                                <input id="delivery_date" name="delivery_date" type="date" required value="{{ old('delivery_date', now()->toDateString()) }}" class="form-control">
                            </div>
                            <div>
                                <label for="challan_number" class="form-label form-label--sm">Challan no. (optional)</label>
                                <input id="challan_number" name="challan_number" type="text" maxlength="100" value="{{ old('challan_number') }}" class="form-control">
                            </div>
                            <div>
                                <label for="transporter" class="form-label form-label--sm">Transport / vehicle (optional)</label>
                                <input id="transporter" name="transporter" type="text" maxlength="150" value="{{ old('transporter') }}" class="form-control">
                            </div>
                            <div>
                                <label for="delivery_notes" class="form-label form-label--sm">Remark (optional)</label>
                                <input id="delivery_notes" name="notes" type="text" maxlength="2000" value="{{ old('notes') }}" class="form-control">
                            </div>
                        </div>
                        <div class="challan-table-wrap">
                            <table class="data-table challan-table">
                                <thead>
                                    <tr>
                                        <th style="width: 3rem;">#</th>
                                        <th>Item</th>
                                        <th class="text-right" style="width: 9rem;">Balance qty</th>
                                        <th class="text-right" style="width: 11rem;">Qty sent now</th>
                                        <th class="text-right" style="width: 13rem;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($salesOrder->items as $i => $item)
                                        @php
                                            $isClosedOrDelivered = in_array($item->fulfilment_status ?? '', ['closed', 'delivered'], true);
                                            $still = ($item->fulfilment_status ?? '') === 'closed' ? 0 : max(0, (float) $item->quantity - (float) ($item->delivered_quantity ?? 0));
                                        @endphp
                                        <tr>
                                            <td class="text-muted tabular-nums">{{ $item->line_number }}</td>
                                            <td class="font-medium">{{ $item->description }}</td>
                                            <td class="text-right tabular-nums text-muted">{{ $still }} {{ $item->unit }}</td>
                                            <td class="text-right">
                                                <input type="hidden" name="lines[{{ $i }}][item_id]" value="{{ $item->id }}">
                                                <input type="number" name="lines[{{ $i }}][quantity]" min="0" step="0.001" placeholder="0" value="{{ old('lines.'.$i.'.quantity') }}" class="form-control form-control--compact challan-qty-input" @disabled(($item->fulfilment_status ?? '') === 'closed')>
                                            </td>
                                            <td class="text-right">
                                                @if (! $isClosedOrDelivered)
                                                    <button type="submit" form="closeItem{{ $item->id }}" class="link-btn">Close balance</button>
                                                @else
                                                    <span class="badge badge-emerald">{{ \App\Enums\SalesLineFulfilmentStatus::fromValue($item->fulfilment_status)->label() }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @error('lines') <p class="form-error mt-2">{{ $message }}</p> @enderror
                        <div class="challan-form-footer">
                            <button type="submit" class="btn btn-primary">Save challan</button>
                        </div>
                    </form>
                    @foreach ($salesOrder->items as $item)
                        @if (($item->fulfilment_status ?? '') !== 'closed' && ($item->fulfilment_status ?? '') !== 'delivered')
                            <form id="closeItem{{ $item->id }}" method="POST" action="{{ route('tenant.sales-orders.items.close', [$salesOrder, $item]) }}" onsubmit="return confirm('Close balance qty for item {{ $item->line_number }}? It will not show as pending.');">@csrf</form>
                        @endif
                    @endforeach
                </section>
            @endif

            <section class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">Past challans</h2>
                    <span class="text-xs text-muted">{{ $deliveriesList->count() }} {{ \Illuminate\Support\Str::plural('challan', $deliveriesList->count()) }}</span>
                </div>
                @if ($deliveriesList->isNotEmpty())
                    <div class="record-list">
                        @foreach ($deliveriesList as $d)
                            <div class="record-list-row">
                                <div>
                                    <p class="record-list-title">{{ $d->delivery_number }}@if($d->challan_number) <span class="text-muted font-medium">· Challan {{ $d->challan_number }}</span>@endif</p>
                                    <p class="record-list-sub">{{ $d->delivery_date?->format('d M Y') }}@if($d->transporter) · {{ $d->transporter }}@endif</p>
                                </div>
                                <div class="record-list-chips">
                                    @foreach ($d->items as $di)
                                        <span class="badge badge-slate tabular-nums">Item {{ $di->salesOrderItem?->line_number ?? '—' }}: {{ $di->quantity }} {{ $di->salesOrderItem?->unit ?? '' }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="panel-body">
                        <p class="text-sm text-muted" style="margin: 0;">No challans added yet.</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Tab 3: POs & history --}}
        <div id="so-history-panel" role="tabpanel" aria-labelledby="so-history-tab" data-so-panel="history" tabindex="0" class="tab-panel order-section-stack hidden" hidden>
            @if ($purchaseOrderReferences->isNotEmpty())
                <section class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Linked purchase orders</h2>
                        <span class="text-xs text-muted">{{ $purchaseOrderReferences->count() }} linked</span>
                    </div>
                    <div class="record-list">
                        @foreach ($purchaseOrderReferences as $reference)
                            <div class="record-list-row">
                                <div>
                                    @if ($reference->purchaseOrder)
                                        <a href="{{ route('tenant.purchase-orders.show', $reference->purchaseOrder) }}" class="text-link font-semibold">{{ $reference->purchaseOrder->order_number }}</a>
                                    @else
                                        <span class="font-medium text-muted">Deleted purchase order</span>
                                    @endif
                                    <p class="record-list-sub">Created {{ $reference->created_at->format('d M Y, h:i A') }}</p>
                                </div>
                                @if ($reference->purchaseOrder)
                                    <span class="badge badge-slate">{{ \Illuminate\Support\Str::headline($reference->purchaseOrder->status) }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">Order history</h2>
                    <span class="text-xs text-muted">{{ $statusActivities->count() }} {{ \Illuminate\Support\Str::plural('entry', $statusActivities->count()) }}</span>
                </div>
                @if ($statusActivities->isNotEmpty())
                    <div class="activity-timeline">
                        @foreach ($statusActivities as $activity)
                            <div class="activity-item">
                                <p class="activity-message">{{ $activity->message }}</p>
                                <p class="activity-meta">
                                    {{ $actorNames[$activity->user_id] ?? 'User #'.$activity->user_id }} · {{ $activity->created_at?->format('d M Y, h:i A') }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="panel-body">
                        <p class="text-sm text-muted" style="margin: 0;">No updates yet.</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
    @push('scripts')
        <script>
            const salesOrderActions = document.getElementById('salesOrderActions');

            document.addEventListener('click', (event) => {
                if (salesOrderActions && !salesOrderActions.contains(event.target)) {
                    salesOrderActions.open = false;
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && salesOrderActions?.open) {
                    salesOrderActions.open = false;
                    salesOrderActions.querySelector('summary').focus();
                }
            });

            (() => {
                const tabs = [...document.querySelectorAll('[data-so-tab]')];
                const panels = [...document.querySelectorAll('[data-so-panel]')];
                if (tabs.length === 0) return;
                const storageKey = `so-show-tab-{{ $salesOrder->id }}`;
                const validKeys = tabs.map((t) => t.dataset.soTab);

                const activate = (key, updateHash = false) => {
                    const targetKey = validKeys.includes(key) ? key : validKeys[0];
                    tabs.forEach((tab) => {
                        const active = tab.dataset.soTab === targetKey;
                        tab.classList.toggle('is-active', active);
                        tab.setAttribute('aria-selected', String(active));
                        tab.setAttribute('tabindex', active ? '0' : '-1');
                    });
                    panels.forEach((panel) => {
                        const active = panel.dataset.soPanel === targetKey;
                        panel.classList.toggle('hidden', !active);
                        panel.hidden = !active;
                    });
                    try {
                        sessionStorage.setItem(storageKey, targetKey);
                    } catch (e) { /* ignore */ }
                    if (updateHash) {
                        history.replaceState(null, '', `#${targetKey}`);
                    }
                };

                const hashKey = location.hash.replace('#', '');
                let initial = validKeys.includes(hashKey) ? hashKey : null;
                if (!initial) {
                    try {
                        const saved = sessionStorage.getItem(storageKey);
                        if (validKeys.includes(saved)) initial = saved;
                    } catch (e) { /* ignore */ }
                }
                activate(initial || validKeys[0]);

                tabs.forEach((tab, idx) => {
                    tab.addEventListener('click', () => activate(tab.dataset.soTab, true));
                    tab.addEventListener('keydown', (e) => {
                        let nextIdx = null;
                        if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
                        if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
                        if (e.key === 'Home') nextIdx = 0;
                        if (e.key === 'End') nextIdx = tabs.length - 1;
                        if (nextIdx !== null) {
                            e.preventDefault();
                            activate(tabs[nextIdx].dataset.soTab, true);
                            tabs[nextIdx].focus();
                        }
                    });
                });
            })();
        </script>
    @endpush
</x-layouts.dashboard>
