@php
    $display = fn (mixed $value) => filled($value) ? $value : '—';
    $money = fn (mixed $value) => number_format((float) $value, 2);
    $statusEnum = $salesOrder->statusEnum();
    $allowedNextStatuses = $salesOrder->allowedNextStatuses();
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

        <div class="page-header">
            <div>
                <p class="page-eyebrow">{{ $salesOrder->customer_name }}</p>
                <div class="page-title-row">
                    <h1 class="page-title">{{ $salesOrder->order_number }}</h1>
                    <span class="{{ $statusEnum->badgeClasses() }}">
                        {{ $statusEnum->label() }}
                    </span>
                </div>
                <p class="page-subtitle">{{ $salesOrder->order_date->format('d M Y') }} · {{ $statusEnum->label() }}</p>
            </div>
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

        <div class="panel panel-body mt-4">
        <dl class="section-band section-band--both meta-grid meta-grid--6" style="margin-top: 0; border-top: 0; padding-top: 0;">
            @foreach ([
                'Customer PO / reference' => $salesOrder->customer_po_number,
                'Project reference' => $salesOrder->project_reference,
                'Requested delivery' => $salesOrder->requested_delivery_date?->format('d M Y'),
                'GST supply type' => \App\Support\GstTaxCalculator::supplyTypeLabel($salesOrder->tax_supply_type),
                'Place of supply' => $salesOrder->place_of_supply,
                'Line count' => $salesOrder->items->count(),
            ] as $label => $value)
                <div>
                    <dt class="meta-label">{{ $label }}</dt>
                    <dd class="meta-value">{{ $display($value) }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($allowedNextStatuses !== [])
            <section class="section-band--bottom">
                <div class="status-bar">
                    <div>
                        <h2 class="section-heading--sm">Update order status</h2>
                        <p class="mt-1 text-xs text-muted">Move this order through production, testing, dispatch, or hold states.</p>
                    </div>
                    <form method="POST" action="{{ route('tenant.sales-orders.status.update', $salesOrder) }}" class="status-bar-form">
                        @csrf
                        @method('PATCH')
                        <div class="status-field-select">
                            <label for="salesOrderNextStatus" class="form-label form-label--sm">Next status</label>
                            <select id="salesOrderNextStatus" name="status" required class="tom-select form-control">
                                @foreach ($allowedNextStatuses as $nextStatus)
                                    <option value="{{ $nextStatus->value }}" @selected(old('status') === $nextStatus->value)>{{ $nextStatus->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="status-field-note">
                            <label for="salesOrderStatusNote" class="form-label form-label--sm">Status note (optional)</label>
                            <input id="salesOrderStatusNote" name="status_note" type="text" maxlength="500" value="{{ old('status_note') }}" placeholder="e.g., Job started on bay 2, or material hold" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-primary">Update status</button>
                    </form>
                </div>
            </section>
        @endif

        @if ($purchaseOrderReferences->isNotEmpty())
            <section class="mt-6">
                <h2 class="section-heading">Purchase order history</h2>
                <div class="divider-card">
                    @foreach ($purchaseOrderReferences as $reference)
                        <div class="divider-row">
                            <div>
                                @if ($reference->purchaseOrder)
                                    <a href="{{ route('tenant.purchase-orders.show', $reference->purchaseOrder) }}" class="text-link">{{ $reference->purchaseOrder->order_number }}</a>
                                @else
                                    <span class="font-medium text-muted">Deleted purchase order</span>
                                @endif
                                <p class="mt-1 text-xs text-muted">Created {{ $reference->created_at->format('d M Y, h:i A') }}</p>
                            </div>
                            @if ($reference->purchaseOrder)
                                <span class="badge badge-slate">{{ \Illuminate\Support\Str::headline($reference->purchaseOrder->status) }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-6">
            <h2 class="section-heading">Order lines</h2>
            <div class="mt-3 table-scroll">
                <table class="data-table data-table--fixed">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Item / description</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Unit price</th>
                            <th class="text-right">Discount</th>
                            <th class="text-right">Tax</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($salesOrder->items as $item)
                            <tr>
                                <td>{{ $item->line_number }}</td>
                                <td>
                                    <p class="font-medium">{{ $item->description }}</p>
                                    <p class="mt-1 text-xs text-muted">
                                        @if ($item->hsn_code)
                                            HSN/SAC: <span class="font-mono">{{ $item->hsn_code }}</span> ·
                                        @endif
                                        {{ \Illuminate\Support\Str::headline($item->fulfilment_type) }} · Delivery {{ $item->delivery_date?->format('d M Y') ?? 'not specified' }}
                                    </p>
                                </td>
                                <td class="text-right">
                                    {{ $item->quantity }} {{ $item->unit }}
                                    <p class="text-xs text-muted">Sent so far: {{ $item->delivered_quantity ?? 0 }} · {{ \App\Enums\SalesLineFulfilmentStatus::fromValue($item->fulfilment_status ?? 'pending')->label() }}</p>
                                </td>
                                <td class="text-right tabular-nums">{{ $money($item->unit_price) }}</td>
                                <td class="text-right tabular-nums">{{ $item->discount_percentage }}%</td>
                                <td class="text-right">
                                    @if ($item->taxes->isNotEmpty())
                                        <p class="font-medium tabular-nums">{{ $money($item->tax_amount) }}</p>
                                        <p class="text-xs text-muted">
                                            {{ $item->taxes->map(fn ($t) => $t->component_name.' '.number_format((float) $t->rate, 2).'%')->implode(' + ') }}
                                        </p>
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

        <div class="split-summary">
            <section>
                <h2 class="section-heading">Notes</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-muted">{{ $display($salesOrder->notes) }}</p>
            </section>
            <dl class="summary-box">
                <div class="summary-row"><dt>Subtotal</dt><dd class="tabular-nums">{{ $money($salesOrder->subtotal) }}</dd></div>
                <div class="summary-row"><dt>Discount</dt><dd class="tabular-nums">{{ $money($salesOrder->discount_total) }}</dd></div>
                <div class="summary-row"><dt>Taxable value</dt><dd class="tabular-nums">{{ $money($salesOrder->taxable_total ?: ((float) $salesOrder->subtotal - (float) $salesOrder->discount_total)) }}</dd></div>
                @if (is_array($salesOrder->tax_summary) && $salesOrder->tax_summary !== [])
                    @foreach ($salesOrder->tax_summary as $taxRow)
                        <div class="summary-row summary-row--sub">
                            <dt>{{ $taxRow['name'] }} ({{ number_format((float) $taxRow['rate'], 2) }}%)</dt>
                            <dd class="tabular-nums">{{ $money($taxRow['tax_amount']) }}</dd>
                        </div>
                    @endforeach
                @endif
                <div class="summary-row"><dt>Total tax</dt><dd class="tabular-nums">{{ $money($salesOrder->tax_total) }}</dd></div>
                <div class="summary-row summary-row--total"><dt>Total</dt><dd class="tabular-nums">{{ $money($salesOrder->grand_total) }}</dd></div>
            </dl>
        </div>

        @if (!in_array($salesOrder->status, ['draft', 'cancelled', 'delivered', 'on_hold'], true))
            <section class="mt-6 section-band">
                <h2 class="section-heading">Record material sent (delivery challan)</h2>
                <p class="mt-1 text-xs text-muted">Enter quantity sent now. Leave quantity blank / zero for items not sent in this challan. @if(($deliverySettings['allow_over_delivery'] ?? false)) Extra quantity up to {{ $deliverySettings['over_delivery_limit_percent'] }}% is allowed.@else Extra quantity beyond ordered quantity is not allowed.@endif</p>
                <form method="POST" action="{{ route('tenant.sales-orders.deliveries.store', $salesOrder) }}" class="form-card">
                    @csrf
                    <div class="form-grid form-grid--4">
                        <div>
                            <label for="delivery_date" class="form-label form-label--sm">Sent date *</label>
                            <input id="delivery_date" name="delivery_date" type="date" required value="{{ old('delivery_date', now()->toDateString()) }}" class="form-control">
                        </div>
                        <div>
                            <label for="challan_number" class="form-label form-label--sm">Customer challan no. (optional)</label>
                            <input id="challan_number" name="challan_number" type="text" maxlength="100" value="{{ old('challan_number') }}" class="form-control">
                        </div>
                        <div>
                            <label for="transporter" class="form-label form-label--sm">Transporter / vehicle (optional)</label>
                            <input id="transporter" name="transporter" type="text" maxlength="150" value="{{ old('transporter') }}" class="form-control">
                        </div>
                        <div>
                            <label for="delivery_notes" class="form-label form-label--sm">Note (optional)</label>
                            <input id="delivery_notes" name="notes" type="text" maxlength="2000" value="{{ old('notes') }}" class="form-control">
                        </div>
                    </div>
                    <div class="mt-4 line-items-stack">
                        @foreach ($salesOrder->items as $i => $item)
                            @php $still = ($item->fulfilment_status ?? '') === 'closed' ? 0 : max(0, (float)$item->quantity - (float)($item->delivered_quantity ?? 0)); @endphp
                            <div class="challan-row">
                                <span class="challan-row-label"><strong>Item {{ $item->line_number }}:</strong> {{ $item->description }} <span class="text-muted">(still to send: {{ $still }} {{ $item->unit }})</span></span>
                                <input type="hidden" name="lines[{{ $i }}][item_id]" value="{{ $item->id }}">
                                <input type="number" name="lines[{{ $i }}][quantity]" min="0" step="0.001" placeholder="Quantity sent now" value="{{ old('lines.'.$i.'.quantity') }}" class="form-control challan-qty-input" @disabled(($item->fulfilment_status ?? '') === 'closed')>
                                @if (($item->fulfilment_status ?? '') !== 'closed' && ($item->fulfilment_status ?? '') !== 'delivered')
                                    <button type="submit" form="closeItem{{ $item->id }}" class="link-btn">Close remaining (will not send)</button>
                                @endif
                            </div>
                        @endforeach
                        @error('lines') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary mt-4">Save challan</button>
                </form>
                @foreach ($salesOrder->items as $item)
                    @if (($item->fulfilment_status ?? '') !== 'closed' && ($item->fulfilment_status ?? '') !== 'delivered')
                        <form id="closeItem{{ $item->id }}" method="POST" action="{{ route('tenant.sales-orders.items.close', [$salesOrder, $item]) }}" onsubmit="return confirm('Close remaining quantity for item {{ $item->line_number }}? It will not be shown as still to send.');">@csrf</form>
                    @endif
                @endforeach
                @if (($deliveries ?? collect())->isNotEmpty())
                    <h3 class="mt-5 section-heading--sm">Past challans</h3>
                    <div class="divider-card">
                        @foreach ($deliveries as $d)
                            <div class="divider-row">
                                <div>
                                    <p class="font-medium">{{ $d->delivery_number }} · {{ $d->delivery_date?->format('d M Y') }} @if($d->challan_number) · Challan {{ $d->challan_number }} @endif</p>
                                    <p class="mt-1 text-muted">@foreach ($d->items as $di) Item {{ $di->salesOrderItem?->line_number ?? '—' }}: {{ $di->quantity }} {{ $di->salesOrderItem?->unit ?? '' }} @if(!$loop->last) · @endif @endforeach</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        @if ($statusActivities->isNotEmpty())
            <section class="mt-6 section-band">
                <h2 class="section-heading">Activity &amp; status history</h2>
                <div class="divider-list">
                    @foreach ($statusActivities as $activity)
                        <div class="divider-list-row">
                            <p>{{ $activity->message }}</p>
                            <p class="text-xs text-muted">
                                {{ $actorNames[$activity->user_id] ?? 'User #'.$activity->user_id }} · {{ $activity->created_at?->format('d M Y, h:i A') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
        </div>
    </div>
    @push('scripts')
        <script>
            const salesOrderActions = document.getElementById('salesOrderActions');

            document.addEventListener('click', (event) => {
                if (!salesOrderActions.contains(event.target)) {
                    salesOrderActions.open = false;
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && salesOrderActions.open) {
                    salesOrderActions.open = false;
                    salesOrderActions.querySelector('summary').focus();
                }
            });
        </script>
    @endpush
</x-layouts.dashboard>
