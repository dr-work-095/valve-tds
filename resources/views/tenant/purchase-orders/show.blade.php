@php
    $display = fn ($value) => filled($value) ? $value : '—';
    $money = fn ($value) => number_format((float) $value, 2);
@endphp
<x-layouts.dashboard :page-title="$purchaseOrder->order_number" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="p-4 sm:p-6 lg:p-8">
        @if (session('status'))<div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
        <div class="flex items-start justify-between gap-4">
            <div><p class="text-sm text-slate-500">{{ $purchaseOrder->supplier_name }}</p><h1 class="mt-1 text-2xl font-semibold text-slate-900">{{ $purchaseOrder->order_number }}</h1><p class="mt-1 text-sm text-slate-500">{{ $purchaseOrder->order_date->format('d M Y') }} · {{ \Illuminate\Support\Str::headline($purchaseOrder->status) }}</p></div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <form method="POST" action="{{ route('tenant.purchase-orders.convert-to-sales-order', $purchaseOrder) }}" class="inline-flex">@csrf<button type="submit" class="rounded-lg border border-emerald-200 px-4 py-2.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Create sales order</button></form>
                <a href="{{ route('tenant.purchase-orders.pdf', $purchaseOrder) }}" target="_blank" rel="noopener" title="View PDF" aria-label="View PDF" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-red-200 text-red-600 hover:bg-red-50"><i data-lucide="file-text" class="h-5 w-5"></i></a>
                @if ($purchaseOrder->status === 'draft')
                    <a href="{{ route('tenant.purchase-orders.edit', $purchaseOrder) }}" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white">Edit purchase order</a>
                    <form method="POST" action="{{ route('tenant.purchase-orders.destroy', $purchaseOrder) }}" onsubmit="return confirm('Delete this draft purchase order?');">@csrf @method('DELETE')<button type="submit" class="rounded-lg border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700">Delete</button></form>
                @endif
            </div>
        </div>
        <dl class="mt-6 grid gap-x-8 gap-y-4 border-y border-slate-100 py-5 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="text-slate-500">Expected delivery</dt><dd class="mt-1 font-medium">{{ $display($purchaseOrder->expected_delivery_date?->format('d M Y')) }}</dd></div>
            <div><dt class="text-slate-500">Supplier code</dt><dd class="mt-1 font-medium">{{ $display($purchaseOrder->supplier_code) }}</dd></div>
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
            <div class="mt-3 overflow-x-auto"><table class="w-full min-w-[850px] text-left text-sm"><thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-2.5">#</th><th class="px-3 py-2.5">Item / description</th><th class="px-3 py-2.5 text-right">Qty</th><th class="px-3 py-2.5 text-right">Unit rate</th><th class="px-3 py-2.5 text-right">Discount</th><th class="px-3 py-2.5 text-right">Tax</th><th class="px-3 py-2.5 text-right">Amount</th></tr></thead><tbody class="divide-y divide-slate-100">
                @foreach ($purchaseOrder->items as $item)
                    <tr><td class="px-3 py-3">{{ $item->line_number }}</td><td class="px-3 py-3"><p class="font-medium">{{ $item->description }}</p><p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Str::headline($item->supply_type) }} · Required {{ $item->delivery_date?->format('d M Y') ?? 'not specified' }}</p></td><td class="px-3 py-3 text-right">{{ $item->quantity }} {{ $item->unit }}</td><td class="px-3 py-3 text-right">{{ $money($item->unit_price) }}</td><td class="px-3 py-3 text-right">{{ $item->discount_percentage }}%</td><td class="px-3 py-3 text-right">{{ $item->tax_percentage }}%</td><td class="px-3 py-3 text-right font-medium">{{ $money($item->line_total) }}</td></tr>
                @endforeach
            </tbody></table></div>
        </section>
        <div class="mt-5 grid gap-6 lg:grid-cols-[1fr_300px]"><section><h2 class="text-base font-semibold">Notes</h2><p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $display($purchaseOrder->notes) }}</p></section><dl class="space-y-2 bg-slate-50 p-4 text-sm"><div class="flex justify-between"><dt>Subtotal</dt><dd>{{ $money($purchaseOrder->subtotal) }}</dd></div><div class="flex justify-between"><dt>Discount</dt><dd>{{ $money($purchaseOrder->discount_total) }}</dd></div><div class="flex justify-between"><dt>Tax</dt><dd>{{ $money($purchaseOrder->tax_total) }}</dd></div><div class="flex justify-between border-t pt-2 font-semibold"><dt>Total</dt><dd>{{ $money($purchaseOrder->grand_total) }}</dd></div></dl></div>
    </div>
</x-layouts.dashboard>
