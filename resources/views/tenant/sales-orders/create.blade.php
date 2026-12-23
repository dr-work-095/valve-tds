@php
    $editing = isset($salesOrder) && $salesOrder !== null;
    $initialItems = old('items');
    if (! is_array($initialItems)) {
        $initialItems = $editing
            ? $salesOrder->items->map(fn ($item): array => [
                'valve_selection' => $item->valve_model_id && $item->valve_dimension_id
                    ? $item->valve_model_id.':'.$item->valve_dimension_id
                    : '',
                'description' => $item->description,
                'hsn_code' => $item->hsn_code,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'unit_price' => $item->unit_price,
                'discount_percentage' => $item->discount_percentage,
                'tax_group_id' => $item->tax_group_id,
                'delivery_date' => $item->delivery_date?->toDateString(),
                'fulfilment_type' => $item->fulfilment_type,
            ])->all()
            : [[]];
    }
    $taxGroupsPayload = $taxGroups->map(fn ($group): array => [
        'id' => $group->id,
        'name' => $group->name,
        'total_rate' => (float) $group->total_rate,
        'components' => $group->components->map(fn ($c): array => [
            'name' => $c->name,
            'code' => $c->code ?: strtoupper((string) $c->name),
            'rate' => (float) $c->rate,
            'scope' => $c->scope instanceof \App\Enums\TaxComponentScope ? $c->scope->value : (string) $c->scope,
            'sort_order' => (int) $c->sort_order,
        ])->values()->all(),
    ])->values()->all();
@endphp
<x-layouts.dashboard :page-title="$editing ? 'Edit sales order' : 'New sales order'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="p-3 sm:p-4">
        <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-slate-900 dark:text-white">{{ $editing ? 'Edit sales order' : 'New sales order' }}</h1>
            </div>
            <div class="rounded-md bg-slate-100 px-2.5 py-1.5 text-xs text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                SO number: <span class="font-semibold text-slate-900 dark:text-white">{{ $editing ? $salesOrder->order_number : 'Auto-generated' }}</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="salesOrderForm" method="POST" action="{{ $editing ? route('tenant.sales-orders.update', $salesOrder) : route('tenant.sales-orders.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <section class="dark:border-slate-700">
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-6">
                    <div class="sm:col-span-2 lg:col-span-2">
                        <label for="customer_id" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Customer</label>
                        <select id="customer_id" name="customer_id" required class="tom-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white" data-searchable="true">
                            <option value="">Select customer</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}"
                                    data-state-code="{{ $customer->state_code ?? '' }}"
                                    data-state-name="{{ $customer->state_name ?? '' }}"
                                    @selected((string) old('customer_id', $salesOrder->customer_id ?? '') === (string) $customer->id)>{{ $customer->name }}@if ($customer->code) — {{ $customer->code }}@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="customer_po_number" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Customer PO / reference</label>
                        <input id="customer_po_number" name="customer_po_number" maxlength="100" value="{{ old('customer_po_number', $salesOrder->customer_po_number ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label for="project_reference" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Project reference</label>
                        <input id="project_reference" name="project_reference" maxlength="150" value="{{ old('project_reference', $salesOrder->project_reference ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label for="order_date" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Order date</label>
                        <input id="order_date" name="order_date" type="date" value="{{ old('order_date', $salesOrder?->order_date?->toDateString() ?? now()->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label for="requested_delivery_date" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Requested delivery date</label>
                        <input id="requested_delivery_date" name="requested_delivery_date" type="date" value="{{ old('requested_delivery_date', $salesOrder?->requested_delivery_date?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                    <div class="lg:col-span-2">
                        <label for="tax_supply_type" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">GST supply type</label>
                        <select id="tax_supply_type" name="tax_supply_type" class="tom-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                            <option value="intra_state" @selected(old('tax_supply_type', $salesOrder->tax_supply_type ?? 'intra_state') === 'intra_state')>Intra-state (CGST + SGST)</option>
                            <option value="inter_state" @selected(old('tax_supply_type', $salesOrder->tax_supply_type ?? 'intra_state') === 'inter_state')>Inter-state (IGST)</option>
                            <option value="export" @selected(old('tax_supply_type', $salesOrder->tax_supply_type ?? 'intra_state') === 'export')>Export / Zero-rated</option>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label for="place_of_supply" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Place of supply <span class="font-normal text-slate-400">(optional)</span></label>
                        <input id="place_of_supply" name="place_of_supply" list="indianStatesList" maxlength="100" value="{{ old('place_of_supply', $salesOrder->place_of_supply ?? '') }}" placeholder="e.g. 24 - Gujarat" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                        <datalist id="indianStatesList">
                            @foreach ($states as $state)
                                <option value="{{ $state->code }} - {{ $state->name }}">
                            @endforeach
                        </datalist>
                    </div>
                </div>
            </section>

            <section class="py-3">
                <h2 class="mb-2 text-sm font-semibold text-slate-900 dark:text-white">Order lines</h2>
                <div id="lineItems" class="space-y-2"></div>
                <div class="mt-2">
                    <button id="addLineButton" type="button" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:bg-slate-900 dark:text-blue-300 dark:hover:bg-blue-950">
                        <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i>
                        Add more
                    </button>
                </div>
            </section>

            <section class="grid gap-3 border-t border-slate-200 py-3 lg:grid-cols-[1fr_300px] dark:border-slate-700">
                <div>
                    <label for="notes" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Order notes</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="4000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white" placeholder="Terms, dispatch instructions, or requirements">{{ old('notes', $salesOrder->notes ?? '') }}</textarea>
                </div>
                <dl class="space-y-1.5 rounded-lg bg-slate-50 p-2.5 text-xs dark:bg-slate-900/60">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500 dark:text-slate-400">Subtotal</dt>
                        <dd id="subtotal" class="font-medium text-slate-900 dark:text-white">0.00</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500 dark:text-slate-400">Discount</dt>
                        <dd id="discountTotal" class="font-medium text-slate-900 dark:text-white">0.00</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500 dark:text-slate-400">Taxable value</dt>
                        <dd id="taxableTotal" class="font-medium text-slate-900 dark:text-white">0.00</dd>
                    </div>
                    <div id="taxSummaryBreakdown" class="space-y-1"></div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500 dark:text-slate-400">Total tax</dt>
                        <dd id="taxTotal" class="font-medium text-slate-900 dark:text-white">0.00</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-slate-200 pt-3 dark:border-slate-700">
                        <dt class="font-semibold text-slate-900 dark:text-white">Order total</dt>
                        <dd id="orderTotal" class="text-base font-semibold text-slate-900 dark:text-white">0.00</dd>
                    </div>
                </dl>
            </section>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-700">
                <a href="{{ route('tenant.sales-orders.index') }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700">Cancel</a>
                <button type="submit" name="action" value="draft" class="rounded-lg bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-600">
                    Save as draft
                </button>
                <button type="submit" name="action" value="approve" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                    Save and approve
                </button>
            </div>
        </form>
    </div>

    <template id="lineItemTemplate">
        <article class="line-item border-l-2 border-blue-200 p-2.5 dark:border-blue-800">
            <div class="mb-2 flex items-center justify-between gap-2">
                <h3 class="line-title text-xs font-semibold text-slate-700 dark:text-slate-200">Line 1</h3>
                <button type="button" class="remove-line inline-flex h-7 w-7 items-center justify-center rounded-md text-slate-400 transition hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-30" aria-label="Remove line item">
                    <i data-lucide="trash-2" class="h-4 w-4" aria-hidden="true"></i>
                </button>
            </div>
            <div class="grid gap-3 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
                <div class="space-y-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Valve / item selection</label>
                        <select name="items[__INDEX__][valve_selection]" class="tom-select valve-selection w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white" data-searchable="true">
                            <option value="">Select valve with dimension or enter a custom item below</option>
                            @foreach ($valveOptions as $option)
                                <option value="{{ $option['value'] }}"
                                    data-description="{{ $option['description'] }}"
                                    data-hsn="{{ $option['hsn_code'] ?? '' }}"
                                    data-tax-group-id="{{ $option['default_tax_group_id'] ?? '' }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Description</label>
                        <textarea name="items[__INDEX__][description]" required maxlength="500" rows="2" class="description w-full resize-none rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white" placeholder="Valve, spare, traded item, or service"></textarea>
                    </div>
                </div>
                <div class="grid content-start gap-2 sm:grid-cols-2 lg:grid-cols-6">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Qty</label>
                        <input name="items[__INDEX__][quantity]" type="number" min="0.001" step="0.001" value="1" required class="quantity w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Unit</label>
                        <select name="items[__INDEX__][unit]" class="tom-select w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                            <option value="Nos">Nos</option>
                            <option value="Set">Set</option>
                            <option value="Kg">Kg</option>
                            <option value="Lot">Lot</option>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Unit price</label>
                        <input name="items[__INDEX__][unit_price]" type="number" min="0" step="0.01" required class="unit-price w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white" placeholder="0.00">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Line amount</label>
                        <input class="line-total w-full rounded-md border-0 bg-slate-100 px-2 py-1.5 text-right text-sm font-semibold text-slate-900 dark:bg-slate-900 dark:text-white" value="0.00" readonly>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Disc. %</label>
                        <input name="items[__INDEX__][discount_percentage]" type="number" min="0" max="100" step="0.01" value="0" class="discount-percentage w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">HSN / SAC</label>
                        <input name="items[__INDEX__][hsn_code]" type="text" maxlength="20" placeholder="8481" class="hsn-code w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm uppercase dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Tax slab</label>
                        <select name="items[__INDEX__][tax_group_id]" class="tom-select tax-group-id w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white" data-searchable="true">
                            <option value="">No Tax (0%)</option>
                            @foreach ($taxGroups as $group)
                                <option value="{{ $group->id }}">{{ $group->name }} ({{ number_format((float) $group->total_rate, 2) }}%)</option>
                            @endforeach
                        </select>
                        <p class="line-tax-breakdown mt-1 text-[11px] text-slate-500 dark:text-slate-400"></p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Delivery date</label>
                        <input name="items[__INDEX__][delivery_date]" type="date" class="w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Fulfilment</label>
                        <select name="items[__INDEX__][fulfilment_type]" class="tom-select w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                            <option value="manufacturing">Manufacturing</option>
                            <option value="trading">Trading</option>
                            <option value="outsourcing">Outsourcing</option>
                            <option value="service">Service</option>
                        </select>
                    </div>
                </div>
            </div>
        </article>
    </template>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const form = document.getElementById('salesOrderForm');
                const lines = document.getElementById('lineItems');
                const template = document.getElementById('lineItemTemplate');
                const addButton = document.getElementById('addLineButton');
                const customerSelect = document.getElementById('customer_id');
                const supplyTypeSelect = document.getElementById('tax_supply_type');
                const placeOfSupplyInput = document.getElementById('place_of_supply');
                const taxSummaryEl = document.getElementById('taxSummaryBreakdown');
                const money = new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const initialItems = @json($initialItems);
                const taxGroups = @json($taxGroupsPayload);
                const taxGroupMap = new Map(taxGroups.map((g) => [String(g.id), g]));
                const defaultTaxGroupId = @json($defaultTaxGroupId);
                const companyStateCode = @json($companyStateCode ?? '');
                let supplyManuallyChanged = @json($editing);
                let lineIndex = 0;

                const round2 = (val) => Math.round((val + Number.EPSILON) * 100) / 100;

                function numberValue(element) {
                    const value = Number.parseFloat(element?.value ?? '');
                    return Number.isFinite(value) ? value : 0;
                }

                function calculateTotals() {
                    let subtotal = 0;
                    let discount = 0;
                    let taxableTotal = 0;
                    let tax = 0;
                    const supplyType = supplyTypeSelect?.value || 'intra_state';
                    const summaryBuckets = new Map();

                    lines.querySelectorAll('.line-item').forEach((line) => {
                        const gross = round2(numberValue(line.querySelector('.quantity')) * numberValue(line.querySelector('.unit-price')));
                        const lineDiscount = round2(gross * numberValue(line.querySelector('.discount-percentage')) / 100);
                        const taxable = round2(gross - lineDiscount);
                        const groupId = line.querySelector('.tax-group-id')?.value || '';
                        const group = taxGroupMap.get(String(groupId));
                        const breakdownEl = line.querySelector('.line-tax-breakdown');

                        let lineTax = 0;
                        const parts = [];

                        if (group && supplyType !== 'export') {
                            for (const comp of group.components) {
                                if (comp.scope !== 'all' && comp.scope !== supplyType) {
                                    continue;
                                }
                                const compTax = round2(taxable * comp.rate / 100);
                                lineTax = round2(lineTax + compTax);
                                parts.push(`${comp.name} ${comp.rate}%: ${money.format(compTax)}`);

                                const key = `${comp.code}|${comp.rate}`;
                                const prev = summaryBuckets.get(key) || { name: comp.name, rate: comp.rate, amount: 0 };
                                prev.amount = round2(prev.amount + compTax);
                                summaryBuckets.set(key, prev);
                            }
                        }

                        if (breakdownEl) {
                            breakdownEl.textContent = parts.join(' + ');
                        }

                        subtotal = round2(subtotal + gross);
                        discount = round2(discount + lineDiscount);
                        taxableTotal = round2(taxableTotal + taxable);
                        tax = round2(tax + lineTax);
                        line.querySelector('.line-total').value = money.format(round2(taxable + lineTax));
                    });

                    document.getElementById('subtotal').textContent = money.format(subtotal);
                    document.getElementById('discountTotal').textContent = money.format(discount);
                    document.getElementById('taxableTotal').textContent = money.format(taxableTotal);
                    document.getElementById('taxTotal').textContent = money.format(tax);
                    document.getElementById('orderTotal').textContent = money.format(round2(taxableTotal + tax));

                    if (taxSummaryEl) {
                        taxSummaryEl.replaceChildren();
                        for (const entry of summaryBuckets.values()) {
                            const row = document.createElement('div');
                            row.className = 'flex items-center justify-between gap-4 text-slate-600 dark:text-slate-300';
                            const dt = document.createElement('dt');
                            dt.textContent = `${entry.name} (${entry.rate}%)`;
                            const dd = document.createElement('dd');
                            dd.textContent = money.format(entry.amount);
                            row.appendChild(dt);
                            row.appendChild(dd);
                            taxSummaryEl.appendChild(row);
                        }
                    }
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
                    line.querySelectorAll('[name]').forEach((input) => {
                        input.name = input.name.replace('__INDEX__', lineIndex);
                    });
                    lineIndex++;
                    lines.appendChild(fragment);

                    const effectiveValues = {
                        tax_group_id: defaultTaxGroupId ?? '',
                        ...values,
                    };

                    for (const [field, value] of Object.entries(effectiveValues)) {
                        const input = line.querySelector(`[name$="[${field}]"]`);
                        if (input && value !== null && value !== undefined) {
                            input.value = value;
                        }
                    }
                    refreshLines();
                    window.lucide?.createIcons();
                }

                customerSelect?.addEventListener('change', () => {
                    const opt = customerSelect.selectedOptions[0];
                    const partyStateCode = opt?.dataset.stateCode || '';
                    const partyStateName = opt?.dataset.stateName || '';

                    if (placeOfSupplyInput && partyStateCode) {
                        placeOfSupplyInput.value = partyStateName ? `${partyStateCode} - ${partyStateName}` : partyStateCode;
                    }

                    if (!supplyManuallyChanged && supplyTypeSelect) {
                        if (partyStateCode === '96') {
                            supplyTypeSelect.value = 'export';
                        } else if (companyStateCode && partyStateCode && companyStateCode !== partyStateCode) {
                            supplyTypeSelect.value = 'inter_state';
                        } else {
                            supplyTypeSelect.value = 'intra_state';
                        }
                    }

                    calculateTotals();
                });

                supplyTypeSelect?.addEventListener('change', () => {
                    supplyManuallyChanged = true;
                    calculateTotals();
                });

                addButton.addEventListener('click', () => addLine());
                lines.addEventListener('click', (event) => {
                    const removeButton = event.target.closest('.remove-line');
                    if (!removeButton || removeButton.disabled) {
                        return;
                    }
                    removeButton.closest('.line-item').remove();
                    refreshLines();
                });
                lines.addEventListener('input', calculateTotals);
                lines.addEventListener('change', (event) => {
                    const line = event.target.closest('.line-item');
                    if (!line) return;

                    if (event.target.classList.contains('valve-selection')) {
                        const option = event.target.selectedOptions[0];
                        const description = option?.dataset.description || '';
                        const hsn = option?.dataset.hsn || '';
                        const itemTaxGroupId = option?.dataset.taxGroupId || (defaultTaxGroupId ? String(defaultTaxGroupId) : '');

                        const descriptionInput = line.querySelector('.description');
                        if (descriptionInput && (descriptionInput.value === '' || descriptionInput.dataset.autoFilled === 'true')) {
                            descriptionInput.value = description;
                            descriptionInput.dataset.autoFilled = description !== '' ? 'true' : 'false';
                        }

                        const hsnInput = line.querySelector('.hsn-code');
                        if (hsnInput && (hsnInput.value === '' || hsnInput.dataset.autoFilled === 'true')) {
                            hsnInput.value = hsn;
                            hsnInput.dataset.autoFilled = hsn !== '' ? 'true' : 'false';
                        }

                        const taxSelect = line.querySelector('.tax-group-id');
                        if (taxSelect && itemTaxGroupId && taxSelect.dataset.manual !== 'true') {
                            taxSelect.value = itemTaxGroupId;
                        }
                    } else if (event.target.classList.contains('tax-group-id')) {
                        event.target.dataset.manual = 'true';
                    }

                    calculateTotals();
                });
                lines.addEventListener('input', (event) => {
                    if (event.target.classList.contains('description') || event.target.classList.contains('hsn-code')) {
                        event.target.dataset.autoFilled = 'false';
                    }
                });
                initialItems.forEach(addLine);
            });
        </script>
    @endpush
</x-layouts.dashboard>
