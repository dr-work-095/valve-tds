@php
    $display = fn ($value) => filled($value) ? $value : '—';
    $money = fn ($value) => number_format((float) $value, 2);
@endphp
<x-layouts.dashboard :page-title="$purchaseOrder->order_number" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        <div class="page-header">
            <div>
                <p class="page-eyebrow">{{ $purchaseOrder->supplier_name }}</p>
                <h1 class="page-title mt-1">{{ $purchaseOrder->order_number }}</h1>
                <p class="page-subtitle">{{ $purchaseOrder->order_date->format('d M Y') }} · {{ \Illuminate\Support\Str::headline($purchaseOrder->status) }}</p>
            </div>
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

        <div class="panel panel-body mt-4">
        <dl class="section-band section-band--both meta-grid meta-grid--5" style="margin-top: 0; border-top: 0; padding-top: 0;">
            <div><dt class="meta-label">Expected delivery</dt><dd class="meta-value">{{ $display($purchaseOrder->expected_delivery_date?->format('d M Y')) }}</dd></div>
            <div><dt class="meta-label">Supplier code</dt><dd class="meta-value">{{ $display($purchaseOrder->supplier_code) }}</dd></div>
            <div><dt class="meta-label">GST supply type</dt><dd class="meta-value">{{ \App\Support\GstTaxCalculator::supplyTypeLabel($purchaseOrder->tax_supply_type) }}</dd></div>
            <div><dt class="meta-label">Place of supply</dt><dd class="meta-value">{{ $display($purchaseOrder->place_of_supply) }}</dd></div>
            <div><dt class="meta-label">Line count</dt><dd class="meta-value">{{ $purchaseOrder->items->count() }}</dd></div>
        </dl>

        @if ($salesOrderReferences->isNotEmpty())
            <section class="mt-6">
                <h2 class="section-heading">Sales order history</h2>
                <div class="divider-card">
                    @foreach ($salesOrderReferences as $reference)
                        <div class="divider-row">
                            <div>
                                @if ($reference->salesOrder)
                                    <a href="{{ route('tenant.sales-orders.show', $reference->salesOrder) }}" class="text-link">{{ $reference->salesOrder->order_number }}</a>
                                @else
                                    <span class="font-medium text-muted">Deleted sales order</span>
                                @endif
                                <p class="mt-1 text-xs text-muted">Created {{ $reference->created_at->format('d M Y, h:i A') }}</p>
                            </div>
                            @if ($reference->salesOrder)
                                <span class="badge badge-slate">{{ \Illuminate\Support\Str::headline($reference->salesOrder->status) }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-6">
            <h2 class="section-heading">Purchase items</h2>
            <div class="mt-3 table-scroll">
                <table class="data-table data-table--fixed">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Item / description</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Unit rate</th>
                            <th class="text-right">Discount</th>
                            <th class="text-right">Tax</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchaseOrder->items as $item)
                            <tr>
                                <td>{{ $item->line_number }}</td>
                                <td>
                                    <p class="font-medium">{{ $item->description }}</p>
                                    <p class="mt-1 text-xs text-muted">
                                        @if ($item->hsn_code)
                                            HSN/SAC: <span class="font-mono">{{ $item->hsn_code }}</span> ·
                                        @endif
                                        {{ \Illuminate\Support\Str::headline($item->supply_type) }} · Required {{ $item->delivery_date?->format('d M Y') ?? 'not specified' }}
                                    </p>
                                </td>
                                <td class="text-right">{{ $item->quantity }} {{ $item->unit }}</td>
                                <td class="text-right tabular-nums">{{ $money($item->unit_price) }}</td>
                                <td class="text-right tabular-nums">{{ $item->discount_percentage }}%</td>
                                <td class="text-right">
                                    @if ($item->taxes->isNotEmpty())
                                        <p class="font-medium tabular-nums">{{ $money($item->tax_amount) }}</p>
                                        <p class="text-xs text-muted">{{ $item->taxes->map(fn ($t) => $t->component_name.' '.number_format((float) $t->rate, 2).'%')->implode(' + ') }}</p>
                                    @else
                                        {{ $item->tax_percentage }}%
                                    @endif
                                </td>
                                <td class="text-right font-medium tabular-nums">{{ $money($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if ($purchaseOrder->status === 'approved')
            <section class="mt-6 section-band">
                <h2 class="section-heading">Record goods received (goods receipt)</h2>
                <p class="mt-1 text-xs text-muted">Enter good (accepted) quantity and rejected quantity separately. Rejected quantity will not reduce “still to receive”. @if(($deliverySettings['allow_over_delivery'] ?? false)) Extra accepted quantity up to {{ $deliverySettings['over_delivery_limit_percent'] }}% is allowed.@else Extra accepted quantity beyond ordered quantity is not allowed.@endif</p>
                <form method="POST" action="{{ route('tenant.purchase-orders.receipts.store', $purchaseOrder) }}" class="form-card">
                    @csrf
                    <div class="form-grid form-grid--3">
                        <div>
                            <label for="received_date" class="form-label form-label--sm">Received date *</label>
                            <input id="received_date" name="received_date" type="date" required value="{{ old('received_date', now()->toDateString()) }}" class="form-control">
                        </div>
                        <div>
                            <label for="supplier_challan_number" class="form-label form-label--sm">Supplier challan no. (optional)</label>
                            <input id="supplier_challan_number" name="supplier_challan_number" type="text" maxlength="100" value="{{ old('supplier_challan_number') }}" class="form-control">
                        </div>
                        <div>
                            <label for="receipt_notes" class="form-label form-label--sm">Note (optional)</label>
                            <input id="receipt_notes" name="notes" type="text" maxlength="2000" value="{{ old('notes') }}" class="form-control">
                        </div>
                    </div>
                    <div class="mt-4 line-items-stack">
                        @foreach ($purchaseOrder->items as $i => $item)
                            @php $still = ($item->receiving_status ?? '') === 'closed' ? 0 : max(0, (float)$item->quantity - (float)($item->received_quantity ?? 0)); @endphp
                            <div class="challan-row">
                                <span class="challan-row-label challan-row-label--wide"><strong>Item {{ $item->line_number }}:</strong> {{ $item->description }} <span class="text-muted">(still to receive: {{ $still }} {{ $item->unit }} · {{ \App\Enums\PurchaseLineReceivingStatus::fromValue($item->receiving_status ?? 'pending')->label() }})</span></span>
                                <input type="hidden" name="lines[{{ $i }}][item_id]" value="{{ $item->id }}">
                                <label class="text-xs text-muted">Good quantity <input type="number" name="lines[{{ $i }}][accepted]" min="0" step="0.001" placeholder="Good quantity" value="{{ old('lines.'.$i.'.accepted') }}" class="form-control challan-qty-input--sm" @disabled(($item->receiving_status ?? '') === 'closed')></label>
                                <label class="text-xs text-muted">Rejected quantity <input type="number" name="lines[{{ $i }}][rejected]" min="0" step="0.001" placeholder="Rejected quantity" value="{{ old('lines.'.$i.'.rejected') }}" class="form-control challan-qty-input--sm" @disabled(($item->receiving_status ?? '') === 'closed')></label>
                                @if (($item->receiving_status ?? '') !== 'closed' && ($item->receiving_status ?? '') !== 'received')
                                    <button type="submit" form="closePoItem{{ $item->id }}" class="link-btn">Close remaining (will not receive)</button>
                                @endif
                            </div>
                        @endforeach
                        @error('lines') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary mt-4">Save goods receipt</button>
                </form>
                @foreach ($purchaseOrder->items as $item)
                    @if (($item->receiving_status ?? '') !== 'closed' && ($item->receiving_status ?? '') !== 'received')
                        <form id="closePoItem{{ $item->id }}" method="POST" action="{{ route('tenant.purchase-orders.items.close', [$purchaseOrder, $item]) }}" onsubmit="return confirm('Close remaining quantity for item {{ $item->line_number }}? It will not be shown as still to receive.');">@csrf</form>
                    @endif
                @endforeach
                @if (($receipts ?? collect())->isNotEmpty())
                    <h3 class="mt-5 section-heading--sm">Past goods receipts</h3>
                    <div class="divider-card">
                        @foreach ($receipts as $r)
                            <div class="divider-row">
                                <div>
                                    <p class="font-medium">{{ $r->receipt_number }} · {{ $r->received_date?->format('d M Y') }} @if($r->supplier_challan_number) · Supplier challan {{ $r->supplier_challan_number }} @endif</p>
                                    <p class="mt-1 text-muted">@foreach ($r->items as $ri) Item {{ $ri->purchaseOrderItem?->line_number ?? '—' }}: good {{ $ri->accepted_quantity }}, rejected {{ $ri->rejected_quantity }} @if(!$loop->last) · @endif @endforeach</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        <div class="split-summary">
            <section>
                <h2 class="section-heading">Notes</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-muted">{{ $display($purchaseOrder->notes) }}</p>
            </section>
            <dl class="summary-box">
                <div class="summary-row"><dt>Subtotal</dt><dd class="tabular-nums">{{ $money($purchaseOrder->subtotal) }}</dd></div>
                <div class="summary-row"><dt>Discount</dt><dd class="tabular-nums">{{ $money($purchaseOrder->discount_total) }}</dd></div>
                <div class="summary-row"><dt>Taxable value</dt><dd class="tabular-nums">{{ $money($purchaseOrder->taxable_total ?: ((float) $purchaseOrder->subtotal - (float) $purchaseOrder->discount_total)) }}</dd></div>
                @if (is_array($purchaseOrder->tax_summary) && $purchaseOrder->tax_summary !== [])
                    @foreach ($purchaseOrder->tax_summary as $taxRow)
                        <div class="summary-row summary-row--sub"><dt>{{ $taxRow['name'] }} ({{ number_format((float) $taxRow['rate'], 2) }}%)</dt><dd class="tabular-nums">{{ $money($taxRow['tax_amount']) }}</dd></div>
                    @endforeach
                @endif
                <div class="summary-row"><dt>Total tax</dt><dd class="tabular-nums">{{ $money($purchaseOrder->tax_total) }}</dd></div>
                <div class="summary-row summary-row--total"><dt>Total</dt><dd class="tabular-nums">{{ $money($purchaseOrder->grand_total) }}</dd></div>
            </dl>
        </div>
        </div>
    </div>
    @push('scripts')
        <script>
            const purchaseOrderActions = document.getElementById('purchaseOrderActions');

            document.addEventListener('click', (event) => {
                if (!purchaseOrderActions.contains(event.target)) {
                    purchaseOrderActions.open = false;
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && purchaseOrderActions.open) {
                    purchaseOrderActions.open = false;
                    purchaseOrderActions.querySelector('summary').focus();
                }
            });
        </script>
    @endpush
</x-layouts.dashboard>
