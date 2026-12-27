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
    <div class="page-container--compact">
        <div class="page-header page-header--stack">
            <div>
                <h1 class="page-title page-title--sm">{{ $editing ? 'Edit sales order' : 'New sales order' }}</h1>
            </div>
            <div class="meta-pill">
                SO number: <strong>{{ $editing ? $salesOrder->order_number : 'Auto-generated' }}</strong>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <ul class="alert-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="salesOrderForm" class="panel panel-body" method="POST" action="{{ $editing ? route('tenant.sales-orders.update', $salesOrder) : route('tenant.sales-orders.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <section>
                <div class="form-grid form-grid--tight form-grid--6">
                    <div class="sm-col-span-2 lg-col-span-2">
                        <label for="customer_id" class="form-label">Customer</label>
                        <div class="input-row">
                            <select id="customer_id" name="customer_id" required class="tom-select form-control" data-searchable="true" data-load-url="{{ route('tenant.contacts.lookup') }}" data-load-min-length="0">
                                <option value="">Select customer</option>
                                @php
                                    $selectedCustomerId = (string) old('customer_id', $salesOrder->customer_id ?? '');
                                    $selectedCustomer = $customers->first(fn ($customer) => (string) $customer->id === $selectedCustomerId);
                                @endphp
                                @if ($selectedCustomer)
                                    <option value="{{ $selectedCustomer->id }}"
                                        data-state-code="{{ $selectedCustomer->state_code ?? '' }}"
                                        data-state-name="{{ $selectedCustomer->state_name ?? '' }}"
                                        selected>{{ $selectedCustomer->name }}@if ($selectedCustomer->code) — {{ $selectedCustomer->code }}@endif</option>
                                @endif
                            </select>
                            <button type="button" data-open-modal="customer-quick-create-modal" class="btn-square-add" aria-label="Create customer" title="Create customer">+</button>
                        </div>
                    </div>
                    <div>
                        <label for="customer_po_number" class="form-label">Customer PO / reference</label>
                        <input id="customer_po_number" name="customer_po_number" maxlength="100" value="{{ old('customer_po_number', $salesOrder->customer_po_number ?? '') }}" class="form-control">
                    </div>
                    <div>
                        <label for="project_reference" class="form-label">Project reference</label>
                        <input id="project_reference" name="project_reference" maxlength="150" value="{{ old('project_reference', $salesOrder->project_reference ?? '') }}" class="form-control">
                    </div>
                    <div>
                        <label for="order_date" class="form-label">Order date</label>
                        <input id="order_date" name="order_date" type="date" value="{{ old('order_date', $salesOrder?->order_date?->toDateString() ?? now()->toDateString()) }}" required class="form-control">
                    </div>
                    <div>
                        <label for="requested_delivery_date" class="form-label">Requested delivery date</label>
                        <input id="requested_delivery_date" name="requested_delivery_date" type="date" value="{{ old('requested_delivery_date', $salesOrder?->requested_delivery_date?->toDateString()) }}" class="form-control">
                    </div>
                    <input id="tax_supply_type" type="hidden" value="{{ $editing ? $salesOrder->tax_supply_type : 'intra_state' }}">
                </div>
            </section>

            <section class="py-3">
                <h2 class="section-heading--sm mb-2">Order lines</h2>
                <div id="lineItems" class="line-items-stack"></div>
                <div class="mt-2">
                    <button id="addLineButton" type="button" class="btn btn-outline-primary">
                        <i data-lucide="plus" style="width:1rem;height:1rem" aria-hidden="true"></i>
                        Add more
                    </button>
                </div>
            </section>

            <section class="split-summary split-summary--compact">
                <div>
                    <label for="notes" class="form-label">Order notes</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="4000" class="form-control" placeholder="Terms, dispatch instructions, or requirements">{{ old('notes', $salesOrder->notes ?? '') }}</textarea>
                </div>
                <dl class="summary-box summary-box--compact">
                    <div class="summary-row">
                        <dt>Subtotal</dt>
                        <dd id="subtotal" class="font-medium tabular-nums">0.00</dd>
                    </div>
                    <div class="summary-row">
                        <dt>Discount</dt>
                        <dd id="discountTotal" class="font-medium tabular-nums">0.00</dd>
                    </div>
                    <div class="summary-row">
                        <dt>Taxable value</dt>
                        <dd id="taxableTotal" class="font-medium tabular-nums">0.00</dd>
                    </div>
                    <div id="taxSummaryBreakdown" class="line-items-stack"></div>
                    <div class="summary-row">
                        <dt>Total tax</dt>
                        <dd id="taxTotal" class="font-medium tabular-nums">0.00</dd>
                    </div>
                    <div class="summary-row summary-row--total">
                        <dt>Order total</dt>
                        <dd id="orderTotal" class="summary-total-value tabular-nums">0.00</dd>
                    </div>
                </dl>
            </section>

            <div class="sticky-save-bar">
                <a href="{{ route('tenant.sales-orders.index') }}" class="btn btn-ghost btn-lg">Cancel</a>
                <button type="submit" name="action" value="draft" class="btn btn-warning btn-lg">
                    Save as draft
                </button>
                <button type="submit" name="action" value="approve" class="btn btn-success btn-lg">
                    Save and approve
                </button>
            </div>
        </form>
        @include('tenant.contacts.quick-create-modal', [
            'modalId' => 'customer-quick-create-modal',
            'targetSelectId' => 'customer_id',
            'title' => 'Create customer',
            'states' => $states,
        ])
    </div>

    <template id="lineItemTemplate">
        <article class="line-item">
            <div class="line-item-header">
                <h3 class="line-title">Line 1</h3>
                <button type="button" class="remove-line btn-icon btn-icon--sm btn-icon--red" aria-label="Remove line item">
                    <i data-lucide="trash-2" aria-hidden="true"></i>
                </button>
            </div>
            <div class="line-item-layout">
                <div class="line-item-col">
                    <div>
                        <label class="form-label form-label--sm">Valve / item selection</label>
                        <select name="items[__INDEX__][valve_selection]" class="tom-select valve-selection form-control form-control--compact" data-searchable="true">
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
                        <label class="form-label form-label--sm">Description</label>
                        <textarea name="items[__INDEX__][description]" required maxlength="500" rows="2" class="description form-control form-control--compact form-control--resize-none" placeholder="Valve, spare, traded item, or service"></textarea>
                    </div>
                </div>
                <div class="form-grid form-grid--tight form-grid--6" style="align-content:start">
                    <div>
                        <label class="form-label form-label--sm">Qty</label>
                        <input name="items[__INDEX__][quantity]" type="number" min="0.001" step="0.001" value="1" required class="quantity form-control form-control--compact">
                    </div>
                    <div>
                        <label class="form-label form-label--sm">Unit</label>
                        <select name="items[__INDEX__][unit]" class="tom-select form-control form-control--compact">
                            <option value="Nos">Nos</option>
                            <option value="Set">Set</option>
                            <option value="Kg">Kg</option>
                            <option value="Lot">Lot</option>
                        </select>
                    </div>
                    <div class="lg-col-span-2">
                        <label class="form-label form-label--sm">Unit price</label>
                        <input name="items[__INDEX__][unit_price]" type="number" min="0" step="0.01" required class="unit-price form-control form-control--compact" placeholder="0.00">
                    </div>
                    <div class="lg-col-span-2">
                        <label class="form-label form-label--sm">Line amount</label>
                        <input class="line-total form-control form-control--compact form-control--readonly tabular-nums" value="0.00" readonly>
                    </div>
                    <div>
                        <label class="form-label form-label--sm">Disc. %</label>
                        <input name="items[__INDEX__][discount_percentage]" type="number" min="0" max="100" step="0.01" value="0" class="discount-percentage form-control form-control--compact">
                    </div>
                    <div>
                        <label class="form-label form-label--sm">HSN / SAC</label>
                        <input name="items[__INDEX__][hsn_code]" type="text" maxlength="20" placeholder="8481" class="hsn-code form-control form-control--compact form-control--upper">
                    </div>
                    <div class="lg-col-span-2">
                        <label class="form-label form-label--sm">Tax slab</label>
                        <select name="items[__INDEX__][tax_group_id]" class="tom-select tax-group-id form-control form-control--compact" data-searchable="true">
                            <option value="">No Tax (0%)</option>
                            @foreach ($taxGroups as $group)
                                <option value="{{ $group->id }}">{{ $group->name }} ({{ number_format((float) $group->total_rate, 2) }}%)</option>
                            @endforeach
                        </select>
                        <p class="line-tax-breakdown form-hint"></p>
                    </div>
                    <div>
                        <label class="form-label form-label--sm">Delivery date</label>
                        <input name="items[__INDEX__][delivery_date]" type="date" class="form-control form-control--compact">
                    </div>
                    <div>
                        <label class="form-label form-label--sm">Fulfilment</label>
                        <select name="items[__INDEX__][fulfilment_type]" class="tom-select form-control form-control--compact">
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
                const taxSummaryEl = document.getElementById('taxSummaryBreakdown');
                const money = new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const initialItems = @json($initialItems);
                const taxGroups = @json($taxGroupsPayload);
                const taxGroupMap = new Map(taxGroups.map((g) => [String(g.id), g]));
                const defaultTaxGroupId = @json($defaultTaxGroupId);
                const companyStateCode = @json($companyStateCode ?? '');
                let lineIndex = 0;

                const round2 = (val) => Math.round((val + Number.EPSILON) * 100) / 100;

                function deriveTaxContext() {
                    const selectedValue = customerSelect?.tomselect?.getValue() || customerSelect?.value || '';
                    const tomSelectOption = selectedValue ? customerSelect?.tomselect?.options[selectedValue] : null;
                    const nativeOption = customerSelect?.selectedOptions[0];
                    const partyStateCode = tomSelectOption?.state_code || nativeOption?.dataset.stateCode || '';
                    const partyStateName = tomSelectOption?.state_name || nativeOption?.dataset.stateName || '';
                    let supplyType = 'intra_state';

                    if (partyStateCode === '96') {
                        supplyType = 'export';
                    } else if (companyStateCode && partyStateCode && companyStateCode !== partyStateCode) {
                        supplyType = 'inter_state';
                    }

                    if (supplyTypeSelect) {
                        supplyTypeSelect.value = supplyType;
                    }
                }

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
                            row.className = 'summary-row summary-row--sub';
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

                function setSelectValue(select, value) {
                    if (!select) return;

                    if (select.tomselect) {
                        select.tomselect.setValue(value === null || value === undefined ? '' : String(value), true);
                        return;
                    }

                    select.value = value === null || value === undefined ? '' : String(value);
                }

                function addLine(values = {}) {
                    const fragment = template.content.cloneNode(true);
                    const line = fragment.querySelector('.line-item');
                    line.querySelectorAll('[name]').forEach((input) => {
                        input.name = input.name.replace('__INDEX__', lineIndex);
                    });
                    lineIndex++;
                    lines.appendChild(fragment);
                    window.initializeTomSelectElements?.(line);

                    const effectiveValues = {
                        tax_group_id: defaultTaxGroupId ?? '',
                        ...values,
                    };

                    for (const [field, value] of Object.entries(effectiveValues)) {
                        const input = line.querySelector(`[name$="[${field}]"]`);
                        if (input && value !== null && value !== undefined) {
                            if (input.classList.contains('tom-select')) {
                                setSelectValue(input, value);
                            } else {
                                input.value = value;
                            }
                        }
                    }
                    refreshLines();
                    window.lucide?.createIcons();
                }

                customerSelect?.addEventListener('change', () => {
                    deriveTaxContext();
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
                            setSelectValue(taxSelect, itemTaxGroupId);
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
                deriveTaxContext();
                initialItems.forEach(addLine);
            });
        </script>
    @endpush
</x-layouts.dashboard>
