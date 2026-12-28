@php
    $display = fn ($value) => filled($value) ? $value : '—';
    $money = fn ($value) => number_format((float) $value, 2);

    $receiptsList = $receipts ?? collect();
    $totalOrderedQty = (float) $purchaseOrder->items->sum(fn ($item) => (float) $item->quantity);
    $totalReceivedQty = (float) $purchaseOrder->items->sum(fn ($item) => (float) ($item->received_quantity ?? 0));
    $receivedLineCount = $purchaseOrder->items->filter(fn ($item) => in_array($item->receiving_status ?? 'pending', ['received', 'closed'], true))->count();
    $statusBadgeClass = $purchaseOrder->status === 'approved' ? 'badge badge-emerald' : 'badge badge-slate';
@endphp
<x-layouts.dashboard :page-title="$purchaseOrder->order_number" :admin-mode="false" :tenant="$tenant" :user="$user">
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
                    <h1 class="page-title">{{ $purchaseOrder->order_number }}</h1>
                    <span class="{{ $statusBadgeClass }}">
                        {{ \Illuminate\Support\Str::headline($purchaseOrder->status) }}
                    </span>
                </div>
                <p class="page-subtitle">{{ $purchaseOrder->supplier_name }} · {{ $purchaseOrder->order_date->format('d M Y') }}</p>
            </div>
            <div class="so-header-actions">
                @if ($purchaseOrder->status === 'draft')
                    <a href="{{ route('tenant.purchase-orders.edit', $purchaseOrder) }}" class="btn btn-outline-neutral">Edit order</a>
                @else
                    <a href="{{ route('tenant.purchase-orders.pdf', $purchaseOrder) }}" target="_blank" rel="noopener" class="btn btn-outline-neutral">View PDF</a>
                @endif
                <details id="purchaseOrderActions" class="action-menu">
                    <summary class="action-menu-trigger">
                        Actions
                        <svg class="nav-icon" style="width:1rem;height:1rem" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="action-menu-panel">
                        <a href="{{ route('tenant.purchase-orders.pdf', $purchaseOrder) }}" target="_blank" rel="noopener" class="action-menu-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
                            <span>View PDF</span>
                        </a>
                        @if ($purchaseOrder->status === 'draft')
                            <a href="{{ route('tenant.purchase-orders.edit', $purchaseOrder) }}" class="action-menu-item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18.5 3.5 2 2L8 18l-4 1 1-4z"/><path d="m13.5 6.5 4 4"/></svg>
                                <span>Edit purchase order</span>
                            </a>
                            <form method="POST" action="{{ route('tenant.purchase-orders.destroy', $purchaseOrder) }}" onsubmit="return confirm('Delete this draft purchase order?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action-menu-item action-menu-item--danger">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg>
                                    <span>Delete</span>
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('tenant.purchase-orders.convert-to-sales-order', $purchaseOrder) }}">
                            @csrf
                            <button type="submit" class="action-menu-item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M12 12v6M9 15h6"/></svg>
                                <span>Create sales order</span>
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        {{-- Tabs --}}
        <div class="tabs-bar mt-4">
            <nav class="tabs-list" role="tablist" aria-label="Purchase order sections">
                <button id="po-details-tab" type="button" role="tab" aria-selected="true" aria-controls="po-details-panel" data-po-tab="details" class="tab-btn is-active">
                    <span>Order details</span>
                </button>
                <button id="po-receipts-tab" type="button" role="tab" aria-selected="false" aria-controls="po-receipts-panel" data-po-tab="receipts" tabindex="-1" class="tab-btn">
                    <span>Goods receipts</span>
                    <span class="tab-count">{{ $receiptsList->count() }}</span>
                </button>
                <button id="po-history-tab" type="button" role="tab" aria-selected="false" aria-controls="po-history-panel" data-po-tab="history" tabindex="-1" class="tab-btn">
                    <span>Linked SOs</span>
                    <span class="tab-count">{{ $salesOrderReferences->count() }}</span>
                </button>
            </nav>
        </div>

        {{-- Tab 1: Order details --}}
        <div id="po-details-panel" role="tabpanel" aria-labelledby="po-details-tab" data-po-panel="details" tabindex="0" class="tab-panel order-section-stack">
            <dl class="report-kpi-grid report-kpi-grid--4" aria-label="Order summary">
                <div>
                    <p class="kpi-label">Order total</p>
                    <p class="kpi-value">{{ $money($purchaseOrder->grand_total) }}</p>
                    <p class="kpi-sub">{{ $purchaseOrder->items->count() }} {{ \Illuminate\Support\Str::plural('item', $purchaseOrder->items->count()) }}</p>
                </div>
                <div>
                    <p class="kpi-label">Received</p>
                    <p class="kpi-value">{{ $receivedLineCount }} / {{ $purchaseOrder->items->count() }}</p>
                    <p class="kpi-sub">{{ $totalReceivedQty }} of {{ $totalOrderedQty }} qty received</p>
                </div>
                <div>
                    <p class="kpi-label">Delivery date</p>
                    <p class="kpi-value" style="font-size: 1.0625rem;">{{ $display($purchaseOrder->expected_delivery_date?->format('d M Y')) }}</p>
                    <p class="kpi-sub">{{ \App\Support\GstTaxCalculator::supplyTypeLabel($purchaseOrder->tax_supply_type) }}@if (filled($purchaseOrder->place_of_supply)) · {{ $purchaseOrder->place_of_supply }}@endif</p>
                </div>
                <div>
                    <p class="kpi-label">Supplier code</p>
                    <p class="kpi-value" style="font-size: 1.0625rem;">{{ $display($purchaseOrder->supplier_code) }}</p>
                    <p class="kpi-sub">{{ $purchaseOrder->supplier_name }}</p>
                </div>
            </dl>

            <section class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">Order items</h2>
                    <span class="text-xs text-muted">{{ $purchaseOrder->items->count() }} {{ \Illuminate\Support\Str::plural('item', $purchaseOrder->items->count()) }}</span>
                </div>
                <div class="table-scroll">
                    <table class="data-table order-lines-table">
                        <thead>
                            <tr>
                                <th style="width: 3rem;">#</th>
                                <th>Item</th>
                                <th class="text-right" style="width: 6.5rem;">Qty</th>
                                <th class="text-right" style="width: 6.5rem;">Received</th>
                                <th class="text-right" style="width: 7rem;">Rate</th>
                                <th class="text-right" style="width: 5rem;">Disc.</th>
                                <th class="text-right" style="width: 8rem;">GST</th>
                                <th class="text-right" style="width: 7.5rem;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($purchaseOrder->items as $item)
                                @php
                                    $itemQty = (float) $item->quantity;
                                    $itemReceived = (float) ($item->received_quantity ?? 0);
                                    $receivingEnum = \App\Enums\PurchaseLineReceivingStatus::fromValue($item->receiving_status ?? 'pending');
                                    $dotModifier = match (true) {
                                        in_array($receivingEnum->value, ['received', 'closed'], true) || ($itemQty > 0 && $itemReceived >= $itemQty) => 'status-circle--done',
                                        $itemReceived > 0 => 'status-circle--partial',
                                        default => 'status-circle--pending',
                                    };
                                @endphp
                                <tr>
                                    <td class="text-muted tabular-nums">{{ $item->line_number }}</td>
                                    <td>
                                        <p class="order-line-desc">
                                            <span>{{ $item->description }}</span>
                                            <span class="status-circle {{ $dotModifier }}" title="{{ $receivingEnum->label() }}" aria-label="{{ $receivingEnum->label() }}"></span>
                                        </p>
                                        <p class="order-line-meta">
                                            @if ($item->hsn_code)
                                                HSN/SAC: <span class="font-mono">{{ $item->hsn_code }}</span> ·
                                            @endif
                                            {{ \Illuminate\Support\Str::headline($item->supply_type) }} · {{ $item->delivery_date ? 'Need by '.$item->delivery_date->format('d M Y') : 'No delivery date' }}
                                        </p>
                                    </td>
                                    <td class="text-right tabular-nums"><span class="order-qty-main">{{ $item->quantity }} {{ $item->unit }}</span></td>
                                    <td class="text-right tabular-nums">{{ $itemReceived }} {{ $item->unit }}</td>
                                    <td class="text-right tabular-nums">{{ $money($item->unit_price) }}</td>
                                    <td class="text-right tabular-nums">{{ $item->discount_percentage }}%</td>
                                    <td class="text-right">
                                        @if ($item->taxes->isNotEmpty())
                                            <p class="font-medium tabular-nums">{{ $money($item->tax_amount) }}</p>
                                            <p class="order-line-meta">{{ $item->taxes->map(fn ($t) => $t->component_name.' '.number_format((float) $t->rate, 2).'%')->implode(' + ') }}</p>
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
                            <p class="mt-2 whitespace-pre-line text-sm text-muted">{{ $display($purchaseOrder->notes) }}</p>
                        </section>
                        <dl class="summary-box">
                            <div class="summary-row"><dt>Subtotal</dt><dd class="tabular-nums">{{ $money($purchaseOrder->subtotal) }}</dd></div>
                            <div class="summary-row"><dt>Discount</dt><dd class="tabular-nums">{{ $money($purchaseOrder->discount_total) }}</dd></div>
                            <div class="summary-row"><dt>Before tax</dt><dd class="tabular-nums">{{ $money($purchaseOrder->taxable_total ?: ((float) $purchaseOrder->subtotal - (float) $purchaseOrder->discount_total)) }}</dd></div>
                            @if (is_array($purchaseOrder->tax_summary) && $purchaseOrder->tax_summary !== [])
                                @foreach ($purchaseOrder->tax_summary as $taxRow)
                                    <div class="summary-row summary-row--sub"><dt>{{ $taxRow['name'] }} ({{ number_format((float) $taxRow['rate'], 2) }}%)</dt><dd class="tabular-nums">{{ $money($taxRow['tax_amount']) }}</dd></div>
                                @endforeach
                            @endif
                            <div class="summary-row"><dt>Total GST</dt><dd class="tabular-nums">{{ $money($purchaseOrder->tax_total) }}</dd></div>
                            <div class="summary-row summary-row--total"><dt>Final total</dt><dd class="tabular-nums">{{ $money($purchaseOrder->grand_total) }}</dd></div>
                        </dl>
                    </div>
                </div>
            </section>
        </div>

        {{-- Tab 2: Goods receipts --}}
        <div id="po-receipts-panel" role="tabpanel" aria-labelledby="po-receipts-tab" data-po-panel="receipts" tabindex="0" class="tab-panel order-section-stack hidden" hidden>
            @if ($purchaseOrder->status === 'approved')
                <section class="panel">
                    <div class="panel-header">
                        <div>
                            <h2 class="panel-title">Add goods receipt</h2>
                            <p class="panel-subtitle">Enter good and rejected qty separately. Rejected qty does not reduce balance qty. @if(($deliverySettings['allow_over_delivery'] ?? false)) Extra good qty up to {{ $deliverySettings['over_delivery_limit_percent'] }}% allowed.@else Extra good qty above order is not allowed.@endif</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('tenant.purchase-orders.receipts.store', $purchaseOrder) }}" class="panel-body">
                        @csrf
                        <div class="form-grid form-grid--3">
                            <div>
                                <label for="received_date" class="form-label form-label--sm">Receipt date *</label>
                                <input id="received_date" name="received_date" type="date" required value="{{ old('received_date', now()->toDateString()) }}" class="form-control">
                            </div>
                            <div>
                                <label for="supplier_challan_number" class="form-label form-label--sm">Supplier challan no. (optional)</label>
                                <input id="supplier_challan_number" name="supplier_challan_number" type="text" maxlength="100" value="{{ old('supplier_challan_number') }}" class="form-control">
                            </div>
                            <div>
                                <label for="receipt_notes" class="form-label form-label--sm">Remark (optional)</label>
                                <input id="receipt_notes" name="notes" type="text" maxlength="2000" value="{{ old('notes') }}" class="form-control">
                            </div>
                        </div>
                        <div class="challan-table-wrap">
                            <table class="data-table challan-table">
                                <thead>
                                    <tr>
                                        <th style="width: 3rem;">#</th>
                                        <th>Item</th>
                                        <th class="text-right" style="width: 9rem;">Balance qty</th>
                                        <th class="text-right" style="width: 10rem;">Good qty</th>
                                        <th class="text-right" style="width: 10rem;">Rejected qty</th>
                                        <th class="text-right" style="width: 11rem;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($purchaseOrder->items as $i => $item)
                                        @php
                                            $isClosedOrReceived = in_array($item->receiving_status ?? '', ['closed', 'received'], true);
                                            $still = ($item->receiving_status ?? '') === 'closed' ? 0 : max(0, (float) $item->quantity - (float) ($item->received_quantity ?? 0));
                                        @endphp
                                        <tr>
                                            <td class="text-muted tabular-nums">{{ $item->line_number }}</td>
                                            <td class="font-medium">{{ $item->description }}</td>
                                            <td class="text-right tabular-nums text-muted">{{ $still }} {{ $item->unit }}</td>
                                            <td class="text-right">
                                                <input type="hidden" name="lines[{{ $i }}][item_id]" value="{{ $item->id }}">
                                                <input type="number" name="lines[{{ $i }}][accepted]" min="0" step="0.001" placeholder="0" value="{{ old('lines.'.$i.'.accepted') }}" class="form-control form-control--compact challan-qty-input" @disabled(($item->receiving_status ?? '') === 'closed')>
                                            </td>
                                            <td class="text-right">
                                                <input type="number" name="lines[{{ $i }}][rejected]" min="0" step="0.001" placeholder="0" value="{{ old('lines.'.$i.'.rejected') }}" class="form-control form-control--compact challan-qty-input" @disabled(($item->receiving_status ?? '') === 'closed')>
                                            </td>
                                            <td class="text-right">
                                                @if (! $isClosedOrReceived)
                                                    <button type="submit" form="closePoItem{{ $item->id }}" class="link-btn">Close balance</button>
                                                @else
                                                    <span class="badge badge-emerald">{{ \App\Enums\PurchaseLineReceivingStatus::fromValue($item->receiving_status)->label() }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @error('lines') <p class="form-error mt-2">{{ $message }}</p> @enderror
                        <div class="challan-form-footer">
                            <button type="submit" class="btn btn-primary">Save receipt</button>
                        </div>
                    </form>
                    @foreach ($purchaseOrder->items as $item)
                        @if (($item->receiving_status ?? '') !== 'closed' && ($item->receiving_status ?? '') !== 'received')
                            <form id="closePoItem{{ $item->id }}" method="POST" action="{{ route('tenant.purchase-orders.items.close', [$purchaseOrder, $item]) }}" onsubmit="return confirm('Close balance qty for item {{ $item->line_number }}? It will not show as pending.');">@csrf</form>
                        @endif
                    @endforeach
                </section>
            @endif

            <section class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">Past receipts</h2>
                    <span class="text-xs text-muted">{{ $receiptsList->count() }} {{ \Illuminate\Support\Str::plural('receipt', $receiptsList->count()) }}</span>
                </div>
                @if ($receiptsList->isNotEmpty())
                    <div class="record-list">
                        @foreach ($receiptsList as $r)
                            <div class="record-list-row">
                                <div>
                                    <p class="record-list-title">{{ $r->receipt_number }} @if ($r->supplier_challan_number)<span class="text-muted font-medium">· Challan {{ $r->supplier_challan_number }}</span>@endif</p>
                                    <p class="record-list-sub">{{ $r->received_date?->format('d M Y') }}</p>
                                </div>
                                <div class="record-list-chips">
                                    @foreach ($r->items as $ri)
                                        <span class="badge badge-slate tabular-nums">Item {{ $ri->purchaseOrderItem?->line_number ?? '—' }}: {{ $ri->accepted_quantity }} good{{ (float) $ri->rejected_quantity > 0 ? ', '.$ri->rejected_quantity.' rej.' : '' }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="panel-body">
                        <p class="text-sm text-muted" style="margin: 0;">No receipts added yet.</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Tab 3: Linked SOs --}}
        <div id="po-history-panel" role="tabpanel" aria-labelledby="po-history-tab" data-po-panel="history" tabindex="0" class="tab-panel order-section-stack hidden" hidden>
            <section class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">Linked sales orders</h2>
                    <span class="text-xs text-muted">{{ $salesOrderReferences->count() }} linked</span>
                </div>
                @if ($salesOrderReferences->isNotEmpty())
                    <div class="record-list">
                        @foreach ($salesOrderReferences as $reference)
                            <div class="record-list-row">
                                <div>
                                    @if ($reference->salesOrder)
                                        <a href="{{ route('tenant.sales-orders.show', $reference->salesOrder) }}" class="text-link font-semibold">{{ $reference->salesOrder->order_number }}</a>
                                    @else
                                        <span class="font-medium text-muted">Deleted sales order</span>
                                    @endif
                                    <p class="record-list-sub">Created {{ $reference->created_at->format('d M Y, h:i A') }}</p>
                                </div>
                                @if ($reference->salesOrder)
                                    <span class="badge badge-slate">{{ \Illuminate\Support\Str::headline($reference->salesOrder->status) }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="panel-body">
                        <p class="text-sm text-muted" style="margin: 0;">No linked sales orders yet.</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
    @push('scripts')
        <script>
            const purchaseOrderActions = document.getElementById('purchaseOrderActions');

            document.addEventListener('click', (event) => {
                if (purchaseOrderActions && !purchaseOrderActions.contains(event.target)) {
                    purchaseOrderActions.open = false;
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && purchaseOrderActions?.open) {
                    purchaseOrderActions.open = false;
                    purchaseOrderActions.querySelector('summary').focus();
                }
            });

            (() => {
                const tabs = [...document.querySelectorAll('[data-po-tab]')];
                const panels = [...document.querySelectorAll('[data-po-panel]')];
                if (tabs.length === 0) return;
                const storageKey = `po-show-tab-{{ $purchaseOrder->id }}`;
                const validKeys = tabs.map((t) => t.dataset.poTab);

                const activate = (key, updateHash = false) => {
                    const targetKey = validKeys.includes(key) ? key : validKeys[0];
                    tabs.forEach((tab) => {
                        const active = tab.dataset.poTab === targetKey;
                        tab.classList.toggle('is-active', active);
                        tab.setAttribute('aria-selected', String(active));
                        tab.setAttribute('tabindex', active ? '0' : '-1');
                    });
                    panels.forEach((panel) => {
                        const active = panel.dataset.poPanel === targetKey;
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
                    tab.addEventListener('click', () => activate(tab.dataset.poTab, true));
                    tab.addEventListener('keydown', (e) => {
                        let nextIdx = null;
                        if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
                        if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
                        if (e.key === 'Home') nextIdx = 0;
                        if (e.key === 'End') nextIdx = tabs.length - 1;
                        if (nextIdx !== null) {
                            e.preventDefault();
                            activate(tabs[nextIdx].dataset.poTab, true);
                            tabs[nextIdx].focus();
                        }
                    });
                });
            })();
        </script>
    @endpush
</x-layouts.dashboard>
