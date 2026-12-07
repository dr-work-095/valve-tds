@php
    $editing = isset($purchaseOrder) && $purchaseOrder !== null;
    $initialItems = old('items');
    if (! is_array($initialItems)) {
        $initialItems = $editing ? $purchaseOrder->items->map(fn ($item): array => [
            'item_selection' => $item->item_type === 'valve'
                ? 'valve:'.$item->valve_model_id.':'.$item->valve_dimension_id
                : ($item->item_type === 'material' ? 'material:'.$item->material_id : ''),
            'description' => $item->description,
            'quantity' => $item->quantity,
            'unit' => $item->unit,
            'unit_price' => $item->unit_price,
            'discount_percentage' => $item->discount_percentage,
            'tax_percentage' => $item->tax_percentage,
            'delivery_date' => $item->delivery_date?->toDateString(),
            'supply_type' => $item->supply_type,
        ])->all() : [[]];
    }
@endphp
<x-layouts.dashboard :page-title="$editing ? 'Edit purchase order' : 'New purchase order'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="p-3 sm:p-4">
        <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-xl font-semibold text-slate-900 dark:text-white">{{ $editing ? 'Edit purchase order' : 'New purchase order' }}</h1>
            <div class="rounded-md bg-slate-100 px-2.5 py-1.5 text-xs text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                PO number: <span class="font-semibold text-slate-900 dark:text-white">{{ $editing ? $purchaseOrder->order_number : 'Auto-generated' }}</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form id="purchaseOrderForm" method="POST" action="{{ $editing ? route('tenant.purchase-orders.update', $purchaseOrder) : route('tenant.purchase-orders.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif
            <section>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-6">
                    <div class="sm:col-span-2 lg:col-span-2">
                        <label for="supplier_id" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Supplier</label>
                        <select id="supplier_id" name="supplier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                            <option value="">Select supplier / outsourcer</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier['id'] }}" @selected((string) old('supplier_id', $purchaseOrder->supplier_id ?? '') === (string) $supplier['id'])>{{ $supplier['name'] }}@if ($supplier['code']) — {{ $supplier['code'] }}@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="order_date" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Order date</label>
                        <input id="order_date" name="order_date" type="date" value="{{ old('order_date', $purchaseOrder?->order_date?->toDateString() ?? now()->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label for="expected_delivery_date" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Expected delivery</label>
                        <input id="expected_delivery_date" name="expected_delivery_date" type="date" value="{{ old('expected_delivery_date', $purchaseOrder?->expected_delivery_date?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                </div>
            </section>

            <section class="py-3">
                <h2 class="mb-2 text-sm font-semibold text-slate-900 dark:text-white">Purchase items</h2>
                <div id="lineItems" class="space-y-2"></div>
                <div class="mt-2">
                    <button id="addLineButton" type="button" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:bg-slate-900 dark:text-blue-300">
                        <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i>
                        Add more
                    </button>
                </div>
            </section>

            <section class="grid gap-3 border-t border-slate-200 py-3 lg:grid-cols-[1fr_300px] dark:border-slate-700">
                <div>
                    <label for="notes" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Order notes / requirements</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="4000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white" placeholder="Technical, inspection, packing, or commercial instructions">{{ old('notes', $purchaseOrder->notes ?? '') }}</textarea>
                </div>
                <dl class="space-y-1.5 rounded-lg bg-slate-50 p-2.5 text-xs dark:bg-slate-900/60">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd id="subtotal" class="font-medium">0.00</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd id="discountTotal" class="font-medium">0.00</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Tax</dt><dd id="taxTotal" class="font-medium">0.00</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 font-semibold dark:border-slate-700"><dt>Order total</dt><dd id="orderTotal">0.00</dd></div>
                </dl>
            </section>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-700">
                <a href="{{ route('dashboard') }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300">Cancel</a>
                <button type="submit" name="action" value="draft" class="rounded-lg bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-600">Save as draft</button>
                <button type="submit" name="action" value="approve" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Save and approve</button>
            </div>
        </form>
    </div>

    <template id="lineItemTemplate">
        <article class="line-item border-l-2 border-blue-200 p-2.5 dark:border-blue-800">
            <div class="mb-2 flex items-center justify-between">
                <h3 class="line-title text-xs font-semibold text-slate-700 dark:text-slate-200">Line 1</h3>
                <button type="button" class="remove-line inline-flex h-7 w-7 items-center justify-center rounded-md text-slate-400 hover:bg-red-50 hover:text-red-600 disabled:opacity-30" aria-label="Remove purchase item">
                    <i data-lucide="trash-2" class="h-4 w-4" aria-hidden="true"></i>
                </button>
            </div>
            <div class="grid gap-3 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
                <div class="space-y-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Item</label>
                        <select name="items[__INDEX__][item_selection]" class="item-selection w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                            <option value="">Select item from master or enter a custom description</option>
                            @foreach ($itemOptions as $option)
                                <option value="{{ $option['value'] }}" data-description="{{ $option['description'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Item / service description</label>
                        <textarea name="items[__INDEX__][description]" required maxlength="500" rows="2" class="description w-full resize-none rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white" placeholder="Material, component, processing, or service"></textarea>
                    </div>
                </div>
                <div class="grid content-start gap-2 sm:grid-cols-2 lg:grid-cols-6">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Qty</label>
                        <input name="items[__INDEX__][quantity]" type="number" min="0.001" step="0.001" value="1" required class="quantity w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Unit</label>
                        <select name="items[__INDEX__][unit]" class="unit w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900">
                            <option value="Nos">Nos</option><option value="Set">Set</option><option value="Kg">Kg</option><option value="Lot">Lot</option><option value="Hrs">Hrs</option>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-500">Unit rate</label>
                        <input name="items[__INDEX__][unit_price]" type="number" min="0" step="0.01" required class="unit-price w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm" placeholder="0.00">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-500">Line amount</label>
                        <input class="line-total w-full rounded-md border-0 bg-slate-100 px-2 py-1.5 text-right text-sm font-semibold" value="0.00" readonly>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Disc. %</label>
                        <input name="items[__INDEX__][discount_percentage]" type="number" min="0" max="100" step="0.01" value="0" class="discount-percentage w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Tax %</label>
                        <input name="items[__INDEX__][tax_percentage]" type="number" min="0" max="100" step="0.01" value="18" class="tax-percentage w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-500">Required date</label>
                        <input name="items[__INDEX__][delivery_date]" type="date" class="delivery-date w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-500">Supply type</label>
                        <select name="items[__INDEX__][supply_type]" class="w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900">
                            <option value="purchase">Purchase</option><option value="outsourcing">Outsourcing</option><option value="job_work">Job work</option><option value="service">Service</option>
                        </select>
                    </div>
                </div>
            </div>
        </article>
    </template>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const lines = document.getElementById('lineItems');
                const template = document.getElementById('lineItemTemplate');
                const addButton = document.getElementById('addLineButton');
                const money = new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const initialItems = @json($initialItems);
                let lineIndex = 0;
                const number = input => Number.isFinite(Number.parseFloat(input?.value)) ? Number.parseFloat(input.value) : 0;

                function calculateTotals() {
                    let subtotal = 0, discount = 0, tax = 0;
                    lines.querySelectorAll('.line-item').forEach(line => {
                        const gross = number(line.querySelector('.quantity')) * number(line.querySelector('.unit-price'));
                        const lineDiscount = gross * number(line.querySelector('.discount-percentage')) / 100;
                        const lineTax = (gross - lineDiscount) * number(line.querySelector('.tax-percentage')) / 100;
                        subtotal += gross; discount += lineDiscount; tax += lineTax;
                        line.querySelector('.line-total').value = money.format(gross - lineDiscount + lineTax);
                    });
                    document.getElementById('subtotal').textContent = money.format(subtotal);
                    document.getElementById('discountTotal').textContent = money.format(discount);
                    document.getElementById('taxTotal').textContent = money.format(tax);
                    document.getElementById('orderTotal').textContent = money.format(subtotal - discount + tax);
                }

                function refreshLines() {
                    const items = [...lines.querySelectorAll('.line-item')];
                    items.forEach((line, index) => {
                        line.querySelector('.line-title').textContent = `Line ${index + 1}`;
                        line.querySelector('.remove-line').disabled = items.length === 1;
                    });
                    calculateTotals();
                }

                function addLine(values = {}) {
                    const fragment = template.content.cloneNode(true);
                    const line = fragment.querySelector('.line-item');
                    const index = lineIndex++;
                    line.querySelectorAll('[name]').forEach(input => input.name = input.name.replace('__INDEX__', index));
                    lines.appendChild(fragment);
                    for (const [field, value] of Object.entries(values)) {
                        const input = line.querySelector(`[name$="[${field}]"]`);
                        if (input && value !== null && value !== undefined) input.value = value;
                    }
                    refreshLines();
                }

                addButton.addEventListener('click', addLine);
                lines.addEventListener('click', event => {
                    const button = event.target.closest('.remove-line');
                    if (button && !button.disabled) {
                        button.closest('.line-item').remove();
                        refreshLines();
                    }
                });
                lines.addEventListener('input', calculateTotals);
                lines.addEventListener('change', event => {
                    if (!event.target.classList.contains('item-selection')) return;
                    const option = event.target.selectedOptions[0];
                    const line = event.target.closest('.line-item');
                    line.querySelector('.description').value = option?.dataset.description || '';
                    calculateTotals();
                });
                initialItems.forEach(addLine);
            });
        </script>
    @endpush
</x-layouts.dashboard>
