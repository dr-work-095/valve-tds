@php
    $display = fn (mixed $value) => filled($value) ? $value : '—';
    $money = fn (mixed $value) => number_format((float) $value, 2);
    $statusEnum = $salesOrder->statusEnum();
    $allowedNextStatuses = $salesOrder->allowedNextStatuses();
@endphp
<x-layouts.dashboard :page-title="$salesOrder->order_number" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="min-w-0 max-w-full overflow-x-clip p-4 sm:p-6 lg:p-8">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-slate-500">{{ $salesOrder->customer_name }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">{{ $salesOrder->order_number }}</h1>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusEnum->badgeClasses() }}">
                        {{ $statusEnum->label() }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ $salesOrder->order_date->format('d M Y') }} · {{ $statusEnum->label() }}</p>
            </div>
            <details id="salesOrderActions" class="relative shrink-0">
                <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-lg border border-slate-300 bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700 [&::-webkit-details-marker]:hidden">
                    Actions
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="absolute right-0 z-10 mt-2 w-52 rounded-lg border border-slate-200 bg-white py-1 shadow-lg dark:border-slate-700 dark:bg-slate-800">
                    <a href="{{ route('tenant.sales-orders.pdf', $salesOrder) }}" target="_blank" rel="noopener" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-100 dark:hover:bg-slate-700">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
                        <span>View PDF</span>
                    </a>
                    @if ($salesOrder->status === 'draft')
                        <a href="{{ route('tenant.sales-orders.edit', $salesOrder) }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-100 dark:hover:bg-slate-700">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18.5 3.5 2 2L8 18l-4 1 1-4z"/><path d="m13.5 6.5 4 4"/></svg>
                            <span>Edit sales order</span>
                        </a>
                        <form method="POST" action="{{ route('tenant.sales-orders.destroy', $salesOrder) }}" onsubmit="return confirm('Delete this draft sales order?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-slate-700">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg>
                                <span>Delete</span>
                            </button>
                        </form>
                    @elseif ($salesOrder->canCreatePurchaseOrder())
                        <form method="POST" action="{{ route('tenant.sales-orders.convert-to-purchase-order', $salesOrder) }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-100 dark:hover:bg-slate-700">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                                <span>Create purchase order</span>
                            </button>
                        </form>
                    @endif
                </div>
            </details>
        </div>

        <dl class="mt-6 grid gap-x-8 gap-y-4 border-y border-slate-100 py-5 text-sm sm:grid-cols-2 lg:grid-cols-6 dark:border-slate-700">
            @foreach ([
                'Customer PO / reference' => $salesOrder->customer_po_number,
                'Project reference' => $salesOrder->project_reference,
                'Requested delivery' => $salesOrder->requested_delivery_date?->format('d M Y'),
                'GST supply type' => \App\Support\GstTaxCalculator::supplyTypeLabel($salesOrder->tax_supply_type),
                'Place of supply' => $salesOrder->place_of_supply,
                'Line count' => $salesOrder->items->count(),
            ] as $label => $value)
                <div>
                    <dt class="text-slate-500">{{ $label }}</dt>
                    <dd class="mt-1 font-medium text-slate-900 dark:text-white">{{ $display($value) }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($allowedNextStatuses !== [])
            <section class="border-b border-slate-100 py-5 dark:border-slate-700">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Update order status</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Move this order through production, testing, dispatch, or hold states.</p>
                    </div>
                    <form method="POST" action="{{ route('tenant.sales-orders.status.update', $salesOrder) }}" class="flex flex-1 flex-wrap items-end justify-end gap-3">
                        @csrf
                        @method('PATCH')
                        <div class="w-full sm:w-56">
                            <label for="salesOrderNextStatus" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Next status</label>
                            <select id="salesOrderNextStatus" name="status" required class="tom-select mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                @foreach ($allowedNextStatuses as $nextStatus)
                                    <option value="{{ $nextStatus->value }}" @selected(old('status') === $nextStatus->value)>{{ $nextStatus->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="w-full sm:max-w-xs sm:flex-1">
                            <label for="salesOrderStatusNote" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Status note (optional)</label>
                            <input id="salesOrderStatusNote" name="status_note" type="text" maxlength="500" value="{{ old('status_note') }}" placeholder="e.g., Job started on bay 2, or material hold" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <button type="submit" class="inline-flex shrink-0 items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            Update status
                        </button>
                    </form>
                </div>
            </section>
        @endif

        @if ($purchaseOrderReferences->isNotEmpty())
            <section class="mt-6">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Purchase order history</h2>
                <div class="mt-3 divide-y divide-slate-100 rounded-lg border border-slate-200 dark:divide-slate-700 dark:border-slate-700">
                    @foreach ($purchaseOrderReferences as $reference)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                            <div>
                                @if ($reference->purchaseOrder)
                                    <a href="{{ route('tenant.purchase-orders.show', $reference->purchaseOrder) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $reference->purchaseOrder->order_number }}</a>
                                @else
                                    <span class="font-medium text-slate-500">Deleted purchase order</span>
                                @endif
                                <p class="mt-1 text-xs text-slate-500">Created {{ $reference->created_at->format('d M Y, h:i A') }}</p>
                            </div>
                            @if ($reference->purchaseOrder)
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ \Illuminate\Support\Str::headline($reference->purchaseOrder->status) }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-6">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Order lines</h2>
            <div class="mt-3 max-w-full overflow-x-auto">
                <table class="w-full table-fixed wrap-anywhere text-left text-sm">
                    <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-900/40">
                        <tr>
                            <th class="px-3 py-2.5">#</th>
                            <th class="px-3 py-2.5">Item / description</th>
                            <th class="px-3 py-2.5 text-right">Qty</th>
                            <th class="px-3 py-2.5 text-right">Unit price</th>
                            <th class="px-3 py-2.5 text-right">Discount</th>
                            <th class="px-3 py-2.5 text-right">Tax</th>
                            <th class="px-3 py-2.5 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @foreach ($salesOrder->items as $item)
                            <tr>
                                <td class="px-3 py-3">{{ $item->line_number }}</td>
                                <td class="px-3 py-3">
                                    <p class="font-medium text-slate-900 dark:text-white">{{ $item->description }}</p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        @if ($item->hsn_code)
                                            HSN/SAC: <span class="font-mono">{{ $item->hsn_code }}</span> ·
                                        @endif
                                        {{ \Illuminate\Support\Str::headline($item->fulfilment_type) }} · Delivery {{ $item->delivery_date?->format('d M Y') ?? 'not specified' }}
                                    </p>
                                </td>
                                <td class="px-3 py-3 text-right">{{ $item->quantity }} {{ $item->unit }}<p class="text-xs font-normal text-slate-500">Sent so far: {{ $item->delivered_quantity ?? 0 }} · {{ \App\Enums\SalesLineFulfilmentStatus::fromValue($item->fulfilment_status ?? 'pending')->label() }}</p></td>
                                <td class="px-3 py-3 text-right">{{ $money($item->unit_price) }}</td>
                                <td class="px-3 py-3 text-right">{{ $item->discount_percentage }}%</td>
                                <td class="px-3 py-3 text-right">
                                    @if ($item->taxes->isNotEmpty())
                                        <p class="font-medium text-slate-900 dark:text-white">{{ $money($item->tax_amount) }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            {{ $item->taxes->map(fn ($t) => $t->component_name.' '.number_format((float) $t->rate, 2).'%')->implode(' + ') }}
                                        </p>
                                    @else
                                        {{ $item->tax_percentage }}%
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right font-medium">{{ $money($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="mt-5 grid gap-6 lg:grid-cols-[1fr_300px]">
            <section>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Notes</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-slate-600 dark:text-slate-300">{{ $display($salesOrder->notes) }}</p>
            </section>
            <dl class="space-y-2 bg-slate-50 p-4 text-sm dark:bg-slate-900/50">
                <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ $money($salesOrder->subtotal) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd>{{ $money($salesOrder->discount_total) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Taxable value</dt><dd>{{ $money($salesOrder->taxable_total ?: ((float) $salesOrder->subtotal - (float) $salesOrder->discount_total)) }}</dd></div>
                @if (is_array($salesOrder->tax_summary) && $salesOrder->tax_summary !== [])
                    @foreach ($salesOrder->tax_summary as $taxRow)
                        <div class="flex justify-between text-xs text-slate-600 dark:text-slate-300">
                            <dt>{{ $taxRow['name'] }} ({{ number_format((float) $taxRow['rate'], 2) }}%)</dt>
                            <dd>{{ $money($taxRow['tax_amount']) }}</dd>
                        </div>
                    @endforeach
                @endif
                <div class="flex justify-between"><dt class="text-slate-500">Total tax</dt><dd>{{ $money($salesOrder->tax_total) }}</dd></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 font-semibold dark:border-slate-700"><dt>Total</dt><dd>{{ $money($salesOrder->grand_total) }}</dd></div>
            </dl>
        </div>

        @if (!in_array($salesOrder->status, ['draft', 'cancelled', 'delivered', 'on_hold'], true))
            <section class="mt-6 border-t border-slate-100 pt-6 dark:border-slate-700">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Record material sent (delivery challan)</h2>
                <p class="mt-1 text-xs text-slate-500">Enter quantity sent now. Leave quantity blank / zero for items not sent in this challan. @if(($deliverySettings['allow_over_delivery'] ?? false)) Extra quantity up to {{ $deliverySettings['over_delivery_limit_percent'] }}% is allowed.@else Extra quantity beyond ordered quantity is not allowed.@endif</p>
                <form method="POST" action="{{ route('tenant.sales-orders.deliveries.store', $salesOrder) }}" class="mt-3 rounded-lg border border-slate-200 p-4 dark:border-slate-700">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div><label for="delivery_date" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Sent date *</label><input id="delivery_date" name="delivery_date" type="date" required value="{{ old('delivery_date', now()->toDateString()) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800"></div>
                        <div><label for="challan_number" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Customer challan no. (optional)</label><input id="challan_number" name="challan_number" type="text" maxlength="100" value="{{ old('challan_number') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800"></div>
                        <div><label for="transporter" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Transporter / vehicle (optional)</label><input id="transporter" name="transporter" type="text" maxlength="150" value="{{ old('transporter') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800"></div>
                        <div><label for="delivery_notes" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Note (optional)</label><input id="delivery_notes" name="notes" type="text" maxlength="2000" value="{{ old('notes') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800"></div>
                    </div>
                    <div class="mt-4 space-y-2">
                        @foreach ($salesOrder->items as $i => $item)
                            @php $still = ($item->fulfilment_status ?? '') === 'closed' ? 0 : max(0, (float)$item->quantity - (float)($item->delivered_quantity ?? 0)); @endphp
                            <div class="flex flex-wrap items-center gap-3 text-sm">
                                <span class="w-64 max-w-full shrink-0 wrap-anywhere"><strong>Item {{ $item->line_number }}:</strong> {{ $item->description }} <span class="text-slate-500">(still to send: {{ $still }} {{ $item->unit }})</span></span>
                                <input type="hidden" name="lines[{{ $i }}][item_id]" value="{{ $item->id }}">
                                <input type="number" name="lines[{{ $i }}][quantity]" min="0" step="0.001" placeholder="Quantity sent now" value="{{ old('lines.'.$i.'.quantity') }}" class="w-44 rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800" @disabled(($item->fulfilment_status ?? '') === 'closed')>
                                @if (($item->fulfilment_status ?? '') !== 'closed' && ($item->fulfilment_status ?? '') !== 'delivered')
                                    <button type="submit" form="closeItem{{ $item->id }}" class="text-xs font-semibold text-amber-700 hover:underline">Close remaining (will not send)</button>
                                @endif
                            </div>
                        @endforeach
                        @error('lines') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="mt-4 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save challan</button>
                </form>
                @foreach ($salesOrder->items as $item)
                    @if (($item->fulfilment_status ?? '') !== 'closed' && ($item->fulfilment_status ?? '') !== 'delivered')
                        <form id="closeItem{{ $item->id }}" method="POST" action="{{ route('tenant.sales-orders.items.close', [$salesOrder, $item]) }}" onsubmit="return confirm('Close remaining quantity for item {{ $item->line_number }}? It will not be shown as still to send.');">@csrf</form>
                    @endif
                @endforeach
                @if (($deliveries ?? collect())->isNotEmpty())
                    <h3 class="mt-5 text-sm font-semibold text-slate-900 dark:text-white">Past challans</h3>
                    <div class="mt-2 divide-y divide-slate-100 rounded-lg border border-slate-200 dark:divide-slate-700">
                        @foreach ($deliveries as $d)
                            <div class="px-4 py-3 text-sm"><p class="font-medium">{{ $d->delivery_number }} · {{ $d->delivery_date?->format('d M Y') }} @if($d->challan_number) · Challan {{ $d->challan_number }} @endif</p>
                            <p class="mt-1 text-slate-500">@foreach ($d->items as $di) Item {{ $di->salesOrderItem?->line_number ?? '—' }}: {{ $di->quantity }} {{ $di->salesOrderItem?->unit ?? '' }} @if(!$loop->last) · @endif @endforeach</p></div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        @if ($statusActivities->isNotEmpty())
            <section class="mt-6 border-t border-slate-100 pt-6 dark:border-slate-700">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Activity &amp; status history</h2>
                <div class="mt-3 divide-y divide-slate-100 border-y border-slate-200 dark:divide-slate-700 dark:border-slate-700">
                    @foreach ($statusActivities as $activity)
                        <div class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
                            <p class="text-slate-700 dark:text-slate-200">{{ $activity->message }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $actorNames[$activity->user_id] ?? 'User #'.$activity->user_id }} · {{ $activity->created_at?->format('d M Y, h:i A') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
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
