@php
    $display = fn (mixed $value) => filled($value) ? $value : '—';
    $money = fn (mixed $value) => number_format((float) $value, 2);
@endphp
<x-layouts.dashboard :page-title="$salesOrder->order_number" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="p-4 sm:p-6 lg:p-8">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-slate-500">{{ $salesOrder->customer_name }}</p>
                <h1 class="mt-1 text-2xl font-semibold text-slate-900 dark:text-white">{{ $salesOrder->order_number }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $salesOrder->order_date->format('d M Y') }} · {{ \Illuminate\Support\Str::headline($salesOrder->status) }}</p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <form method="POST" action="{{ route('tenant.sales-orders.convert-to-purchase-order', $salesOrder) }}" class="inline-flex">
                    @csrf
                    <button type="submit" class="rounded-lg border border-emerald-200 px-4 py-2.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Create purchase order</button>
                </form>
                <a href="{{ route('tenant.sales-orders.pdf', $salesOrder) }}" target="_blank" rel="noopener" title="View PDF" aria-label="View PDF" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-red-200 text-red-600 hover:bg-red-50">
                    <i data-lucide="file-text" class="h-5 w-5" aria-hidden="true"></i>
                </a>
                @if ($salesOrder->status === 'draft')
                    <a href="{{ route('tenant.sales-orders.edit', $salesOrder) }}" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Edit sales order</a>
                    <form method="POST" action="{{ route('tenant.sales-orders.destroy', $salesOrder) }}" onsubmit="return confirm('Delete this draft sales order?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50">Delete</button>
                    </form>
                @endif
            </div>
        </div>

        <dl class="mt-6 grid gap-x-8 gap-y-4 border-y border-slate-100 py-5 text-sm sm:grid-cols-2 lg:grid-cols-4 dark:border-slate-700">
            @foreach ([
                'Customer PO / reference' => $salesOrder->customer_po_number,
                'Project reference' => $salesOrder->project_reference,
                'Requested delivery' => $salesOrder->requested_delivery_date?->format('d M Y'),
                'Line count' => $salesOrder->items->count(),
            ] as $label => $value)
                <div>
                    <dt class="text-slate-500">{{ $label }}</dt>
                    <dd class="mt-1 font-medium text-slate-900 dark:text-white">{{ $display($value) }}</dd>
                </div>
            @endforeach
        </dl>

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
            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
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
                                    <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Str::headline($item->fulfilment_type) }} · Delivery {{ $item->delivery_date?->format('d M Y') ?? 'not specified' }}</p>
                                </td>
                                <td class="px-3 py-3 text-right">{{ $item->quantity }} {{ $item->unit }}</td>
                                <td class="px-3 py-3 text-right">{{ $money($item->unit_price) }}</td>
                                <td class="px-3 py-3 text-right">{{ $item->discount_percentage }}%</td>
                                <td class="px-3 py-3 text-right">{{ $item->tax_percentage }}%</td>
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
                <div class="flex justify-between"><dt class="text-slate-500">Tax</dt><dd>{{ $money($salesOrder->tax_total) }}</dd></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 font-semibold dark:border-slate-700"><dt>Total</dt><dd>{{ $money($salesOrder->grand_total) }}</dd></div>
            </dl>
        </div>
    </div>
</x-layouts.dashboard>
