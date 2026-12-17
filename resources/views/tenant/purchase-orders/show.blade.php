@php
    $display = fn ($value) => filled($value) ? $value : '—';
    $money = fn ($value) => number_format((float) $value, 2);
@endphp
<x-layouts.dashboard :page-title="$purchaseOrder->order_number" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="min-w-0 max-w-full overflow-x-clip p-4 sm:p-6 lg:p-8">
        @if (session('status'))<div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
        <div class="flex items-start justify-between gap-4">
            <div><p class="text-sm text-slate-500">{{ $purchaseOrder->supplier_name }}</p><h1 class="mt-1 text-2xl font-semibold text-slate-900">{{ $purchaseOrder->order_number }}</h1><p class="mt-1 text-sm text-slate-500">{{ $purchaseOrder->order_date->format('d M Y') }} · {{ \Illuminate\Support\Str::headline($purchaseOrder->status) }}</p></div>
            <details id="purchaseOrderActions" class="relative shrink-0">
                <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-lg border border-slate-300 bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700 [&::-webkit-details-marker]:hidden">
                    Actions
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="absolute right-0 z-10 mt-2 w-52 rounded-lg border border-slate-200 bg-white py-1 shadow-lg dark:border-slate-700 dark:bg-slate-800">
                    <a href="{{ route('tenant.purchase-orders.pdf', $purchaseOrder) }}" target="_blank" rel="noopener" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-100 dark:hover:bg-slate-700">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
                        <span>View PDF</span>
                    </a>
                    @if ($purchaseOrder->status === 'draft')
                        <a href="{{ route('tenant.purchase-orders.edit', $purchaseOrder) }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-100 dark:hover:bg-slate-700">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18.5 3.5 2 2L8 18l-4 1 1-4z"/><path d="m13.5 6.5 4 4"/></svg>
                            <span>Edit purchase order</span>
                        </a>
                        <form method="POST" action="{{ route('tenant.purchase-orders.destroy', $purchaseOrder) }}" onsubmit="return confirm('Delete this draft purchase order?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-slate-700">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg>
                                <span>Delete</span>
                            </button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('tenant.purchase-orders.convert-to-sales-order', $purchaseOrder) }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-100 dark:hover:bg-slate-700">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M12 12v6M9 15h6"/></svg>
                            <span>Create sales order</span>
                        </button>
                    </form>
                </div>
            </details>
        </div>
        <dl class="mt-6 grid gap-x-8 gap-y-4 border-y border-slate-100 py-5 text-sm sm:grid-cols-2 lg:grid-cols-5">
            <div><dt class="text-slate-500">Expected delivery</dt><dd class="mt-1 font-medium">{{ $display($purchaseOrder->expected_delivery_date?->format('d M Y')) }}</dd></div>
            <div><dt class="text-slate-500">Supplier code</dt><dd class="mt-1 font-medium">{{ $display($purchaseOrder->supplier_code) }}</dd></div>
            <div><dt class="text-slate-500">GST supply type</dt><dd class="mt-1 font-medium">{{ \App\Support\GstTaxCalculator::supplyTypeLabel($purchaseOrder->tax_supply_type) }}</dd></div>
            <div><dt class="text-slate-500">Place of supply</dt><dd class="mt-1 font-medium">{{ $display($purchaseOrder->place_of_supply) }}</dd></div>
            <div><dt class="text-slate-500">Line count</dt><dd class="mt-1 font-medium">{{ $purchaseOrder->items->count() }}</dd></div>
        </dl>
        @if ($salesOrderReferences->isNotEmpty())
            <section class="mt-6">
                <h2 class="text-base font-semibold text-slate-900">Sales order history</h2>
                <div class="mt-3 divide-y divide-slate-100 rounded-lg border border-slate-200">
                    @foreach ($salesOrderReferences as $reference)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                            <div>
                                @if ($reference->salesOrder)
                                    <a href="{{ route('tenant.sales-orders.show', $reference->salesOrder) }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $reference->salesOrder->order_number }}</a>
                                @else
                                    <span class="font-medium text-slate-500">Deleted sales order</span>
                                @endif
                                <p class="mt-1 text-xs text-slate-500">Created {{ $reference->created_at->format('d M Y, h:i A') }}</p>
                            </div>
                            @if ($reference->salesOrder)
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ \Illuminate\Support\Str::headline($reference->salesOrder->status) }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
        <section class="mt-6">
            <h2 class="text-base font-semibold text-slate-900">Purchase items</h2>
            <div class="mt-3 max-w-full overflow-x-auto"><table class="w-full table-fixed wrap-anywhere text-left text-sm"><thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-2.5">#</th><th class="px-3 py-2.5">Item / description</th><th class="px-3 py-2.5 text-right">Qty</th><th class="px-3 py-2.5 text-right">Unit rate</th><th class="px-3 py-2.5 text-right">Discount</th><th class="px-3 py-2.5 text-right">Tax</th><th class="px-3 py-2.5 text-right">Amount</th></tr></thead><tbody class="divide-y divide-slate-100">
                @foreach ($purchaseOrder->items as $item)
                    <tr>
                        <td class="px-3 py-3">{{ $item->line_number }}</td>
                        <td class="px-3 py-3">
                            <p class="font-medium">{{ $item->description }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                @if ($item->hsn_code)
                                    HSN/SAC: <span class="font-mono">{{ $item->hsn_code }}</span> ·
                                @endif
                                {{ \Illuminate\Support\Str::headline($item->supply_type) }} · Required {{ $item->delivery_date?->format('d M Y') ?? 'not specified' }}
                            </p>
                        </td>
                        <td class="px-3 py-3 text-right">{{ $item->quantity }} {{ $item->unit }}</td>
                        <td class="px-3 py-3 text-right">{{ $money($item->unit_price) }}</td>
                        <td class="px-3 py-3 text-right">{{ $item->discount_percentage }}%</td>
                        <td class="px-3 py-3 text-right">
                            @if ($item->taxes->isNotEmpty())
                                <p class="font-medium">{{ $money($item->tax_amount) }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $item->taxes->map(fn ($t) => $t->component_name.' '.number_format((float) $t->rate, 2).'%')->implode(' + ') }}</p>
                            @else
                                {{ $item->tax_percentage }}%
                            @endif
                        </td>
                        <td class="px-3 py-3 text-right font-medium">{{ $money($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody></table></div>
        </section>
        @if ($purchaseOrder->status === 'approved')
            <section class="mt-6 border-t border-slate-100 pt-6">
                <h2 class="text-base font-semibold">Record goods received (goods receipt)</h2>
                <p class="mt-1 text-xs text-slate-500">Enter good (accepted) quantity and rejected quantity separately. Rejected quantity will not reduce “still to receive”. @if(($deliverySettings['allow_over_delivery'] ?? false)) Extra accepted quantity up to {{ $deliverySettings['over_delivery_limit_percent'] }}% is allowed.@else Extra accepted quantity beyond ordered quantity is not allowed.@endif</p>
                <form method="POST" action="{{ route('tenant.purchase-orders.receipts.store', $purchaseOrder) }}" class="mt-3 rounded-lg border border-slate-200 p-4">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div><label for="received_date" class="block text-xs font-medium text-slate-600">Received date *</label><input id="received_date" name="received_date" type="date" required value="{{ old('received_date', now()->toDateString()) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                        <div><label for="supplier_challan_number" class="block text-xs font-medium text-slate-600">Supplier challan no. (optional)</label><input id="supplier_challan_number" name="supplier_challan_number" type="text" maxlength="100" value="{{ old('supplier_challan_number') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                        <div><label for="receipt_notes" class="block text-xs font-medium text-slate-600">Note (optional)</label><input id="receipt_notes" name="notes" type="text" maxlength="2000" value="{{ old('notes') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                    </div>
                    <div class="mt-4 space-y-3">
                        @foreach ($purchaseOrder->items as $i => $item)
                            @php $still = ($item->receiving_status ?? '') === 'closed' ? 0 : max(0, (float)$item->quantity - (float)($item->received_quantity ?? 0)); @endphp
                            <div class="flex flex-wrap items-center gap-3 text-sm">
                                <span class="w-72 max-w-full shrink-0 wrap-anywhere"><strong>Item {{ $item->line_number }}:</strong> {{ $item->description }} <span class="text-slate-500">(still to receive: {{ $still }} {{ $item->unit }} · {{ \App\Enums\PurchaseLineReceivingStatus::fromValue($item->receiving_status ?? 'pending')->label() }})</span></span>
                                <input type="hidden" name="lines[{{ $i }}][item_id]" value="{{ $item->id }}">
                                <label class="text-xs text-slate-500">Good quantity <input type="number" name="lines[{{ $i }}][accepted]" min="0" step="0.001" placeholder="Good quantity" value="{{ old('lines.'.$i.'.accepted') }}" class="ml-1 w-36 rounded-lg border border-slate-300 px-3 py-2 text-sm" @disabled(($item->receiving_status ?? '') === 'closed')></label>
                                <label class="text-xs text-slate-500">Rejected quantity <input type="number" name="lines[{{ $i }}][rejected]" min="0" step="0.001" placeholder="Rejected quantity" value="{{ old('lines.'.$i.'.rejected') }}" class="ml-1 w-36 rounded-lg border border-slate-300 px-3 py-2 text-sm" @disabled(($item->receiving_status ?? '') === 'closed')></label>
                                @if (($item->receiving_status ?? '') !== 'closed' && ($item->receiving_status ?? '') !== 'received')
                                    <button type="submit" form="closePoItem{{ $item->id }}" class="text-xs font-semibold text-amber-700 hover:underline">Close remaining (will not receive)</button>
                                @endif
                            </div>
                        @endforeach
                        @error('lines') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="mt-4 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save goods receipt</button>
                </form>
                @foreach ($purchaseOrder->items as $item)
                    @if (($item->receiving_status ?? '') !== 'closed' && ($item->receiving_status ?? '') !== 'received')
                        <form id="closePoItem{{ $item->id }}" method="POST" action="{{ route('tenant.purchase-orders.items.close', [$purchaseOrder, $item]) }}" onsubmit="return confirm('Close remaining quantity for item {{ $item->line_number }}? It will not be shown as still to receive.');">@csrf</form>
                    @endif
                @endforeach
                @if (($receipts ?? collect())->isNotEmpty())
                    <h3 class="mt-5 text-sm font-semibold">Past goods receipts</h3>
                    <div class="mt-2 divide-y divide-slate-100 rounded-lg border border-slate-200">
                        @foreach ($receipts as $r)
                            <div class="px-4 py-3 text-sm"><p class="font-medium">{{ $r->receipt_number }} · {{ $r->received_date?->format('d M Y') }} @if($r->supplier_challan_number) · Supplier challan {{ $r->supplier_challan_number }} @endif</p>
                            <p class="mt-1 text-slate-500">@foreach ($r->items as $ri) Item {{ $ri->purchaseOrderItem?->line_number ?? '—' }}: good {{ $ri->accepted_quantity }}, rejected {{ $ri->rejected_quantity }} @if(!$loop->last) · @endif @endforeach</p></div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
        <div class="mt-5 grid gap-6 lg:grid-cols-[1fr_300px]">
            <section>
                <h2 class="text-base font-semibold">Notes</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $display($purchaseOrder->notes) }}</p>
            </section>
            <dl class="space-y-2 bg-slate-50 p-4 text-sm">
                <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ $money($purchaseOrder->subtotal) }}</dd></div>
                <div class="flex justify-between"><dt>Discount</dt><dd>{{ $money($purchaseOrder->discount_total) }}</dd></div>
                <div class="flex justify-between"><dt>Taxable value</dt><dd>{{ $money($purchaseOrder->taxable_total ?: ((float) $purchaseOrder->subtotal - (float) $purchaseOrder->discount_total)) }}</dd></div>
                @if (is_array($purchaseOrder->tax_summary) && $purchaseOrder->tax_summary !== [])
                    @foreach ($purchaseOrder->tax_summary as $taxRow)
                        <div class="flex justify-between text-xs text-slate-600"><dt>{{ $taxRow['name'] }} ({{ number_format((float) $taxRow['rate'], 2) }}%)</dt><dd>{{ $money($taxRow['tax_amount']) }}</dd></div>
                    @endforeach
                @endif
                <div class="flex justify-between"><dt>Total tax</dt><dd>{{ $money($purchaseOrder->tax_total) }}</dd></div>
                <div class="flex justify-between border-t pt-2 font-semibold"><dt>Total</dt><dd>{{ $money($purchaseOrder->grand_total) }}</dd></div>
            </dl>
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
