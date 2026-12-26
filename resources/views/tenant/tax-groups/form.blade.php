@props(['taxGroup' => null, 'scopes' => []])
@php
    $initialComponents = old('components');
    if (! is_array($initialComponents)) {
        $initialComponents = $taxGroup?->components?->map(fn ($component): array => [
            'name' => $component->name,
            'code' => $component->code,
            'rate' => (float) $component->rate,
            'scope' => $component->scope instanceof \App\Enums\TaxComponentScope
                ? $component->scope->value
                : (string) $component->scope,
            'sort_order' => $component->sort_order,
        ])->all();

        if (empty($initialComponents)) {
            $initialComponents = [
                ['name' => 'CGST', 'code' => 'CGST', 'rate' => 9, 'scope' => 'intra_state', 'sort_order' => 1],
                ['name' => 'SGST', 'code' => 'SGST', 'rate' => 9, 'scope' => 'intra_state', 'sort_order' => 2],
                ['name' => 'IGST', 'code' => 'IGST', 'rate' => 18, 'scope' => 'inter_state', 'sort_order' => 3],
            ];
        }
    }
@endphp

@csrf
@if ($errors->any())
    <div class="alert alert-error mb-4" role="alert">
        <ul class="report-error-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="form-grid form-grid--4">
    <div class="sm-col-span-2">
        <label for="name" class="form-label">Tax group name</label>
        <input id="name" name="name" value="{{ old('name', $taxGroup->name ?? '') }}" required maxlength="100" placeholder="e.g. GST 18%" class="form-control">
        @error('name') <p class="form-error mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="code" class="form-label">Code <span class="text-muted">(optional)</span></label>
        <input id="code" name="code" value="{{ old('code', $taxGroup->code ?? '') }}" maxlength="50" placeholder="e.g. GST_18" class="form-control">
        @error('code') <p class="form-error mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="sort_order" class="form-label">Sort order</label>
        <input id="sort_order" name="sort_order" type="number" min="0" max="65535" value="{{ old('sort_order', $taxGroup->sort_order ?? 0) }}" class="form-control">
    </div>
    <div class="sm-col-span-2">
        <label for="description" class="form-label">Description <span class="text-muted">(optional)</span></label>
        <input id="description" name="description" value="{{ old('description', $taxGroup->description ?? '') }}" maxlength="255" placeholder="e.g. Standard 18% GST slab" class="form-control">
    </div>
    <div>
        <label for="is_active" class="form-label">Status</label>
        <select id="is_active" name="is_active" class="tom-select form-control">
            <option value="1" @selected((string) old('is_active', $taxGroup->is_active ?? 1) === '1')>Active</option>
            <option value="0" @selected((string) old('is_active', $taxGroup->is_active ?? 1) === '0')>Inactive</option>
        </select>
    </div>
    <div class="form-checkbox-wrap">
        <label class="form-checkbox-label">
            <input type="checkbox" name="is_default" value="1" @checked((bool) old('is_default', $taxGroup->is_default ?? false))>
            <span>Set as default tax group</span>
        </label>
    </div>
</div>

<section class="section-band mt-6">
    <div class="report-head-row">
        <div>
            <h2 class="section-heading">Tax components</h2>
            <p class="text-xs text-muted mt-1">
                Add components for Intra-state (e.g. CGST 9% + SGST 9%) and Inter-state (e.g. IGST 18%), or "All supplies" for levies like Cess.
            </p>
        </div>
        <div class="inline-row text-xs">
            <span class="meta-pill">Intra-state: <strong id="intraRateTotal">0.00%</strong></span>
            <span class="meta-pill">Inter-state: <strong id="interRateTotal">0.00%</strong></span>
        </div>
    </div>

    <datalist id="taxComponentSuggestions">
        <option value="CGST">
        <option value="SGST">
        <option value="IGST">
        <option value="UTGST">
        <option value="Cess">
    </datalist>

    <div id="taxComponentsList" class="line-items-stack"></div>

    <div class="mt-3">
        <button id="addComponentButton" type="button" class="btn btn-outline-primary btn-sm">
            <i data-lucide="plus" class="btn-icon" aria-hidden="true"></i>
            Add component
        </button>
    </div>
</section>

<template id="taxComponentTemplate">
    <div class="component-row form-card tax-component-grid">
        <div>
            <label class="form-label form-label--sm">Component name</label>
            <input name="components[__INDEX__][name]" list="taxComponentSuggestions" required maxlength="50" placeholder="e.g. CGST" class="component-name form-control">
        </div>
        <div>
            <label class="form-label form-label--sm">Code</label>
            <input name="components[__INDEX__][code]" maxlength="30" placeholder="CGST" class="component-code form-control form-control--upper">
        </div>
        <div>
            <label class="form-label form-label--sm">Rate %</label>
            <input name="components[__INDEX__][rate]" type="number" min="0" max="100" step="0.01" required class="component-rate form-control">
        </div>
        <div>
            <label class="form-label form-label--sm">Applies to</label>
            <select name="components[__INDEX__][scope]" class="tom-select component-scope form-control">
                @foreach ($scopes as $scope)
                    <option value="{{ $scope->value }}">{{ $scope->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label form-label--sm">Order</label>
            <input name="components[__INDEX__][sort_order]" type="number" min="0" max="65535" value="1" class="component-order form-control">
        </div>
        <div class="tax-component-remove">
            <button type="button" class="remove-component btn-icon btn-icon--red" aria-label="Remove component">
                <i data-lucide="trash-2" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</template>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const list = document.getElementById('taxComponentsList');
            const template = document.getElementById('taxComponentTemplate');
            const addButton = document.getElementById('addComponentButton');
            const intraTotalEl = document.getElementById('intraRateTotal');
            const interTotalEl = document.getElementById('interRateTotal');
            const initialComponents = @json($initialComponents);
            let componentIndex = 0;

            function recalculateTotals() {
                let intra = 0;
                let inter = 0;

                list.querySelectorAll('.component-row').forEach((row) => {
                    const rate = Number.parseFloat(row.querySelector('.component-rate')?.value ?? '');
                    const validRate = Number.isFinite(rate) ? rate : 0;
                    const scope = row.querySelector('.component-scope')?.value ?? 'all';

                    if (scope === 'intra_state') {
                        intra += validRate;
                    } else if (scope === 'inter_state') {
                        inter += validRate;
                    } else {
                        intra += validRate;
                        inter += validRate;
                    }
                });

                intraTotalEl.textContent = `${intra.toFixed(2)}%`;
                interTotalEl.textContent = `${inter.toFixed(2)}%`;
            }

            function refreshRows() {
                const rows = [...list.querySelectorAll('.component-row')];
                rows.forEach((row) => {
                    row.querySelector('.remove-component').disabled = rows.length === 1;
                });
                recalculateTotals();
            }

            function addComponentRow(values = {}) {
                const fragment = template.content.cloneNode(true);
                const row = fragment.querySelector('.component-row');
                const idx = componentIndex++;

                row.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replace('__INDEX__', idx);
                });

                list.appendChild(fragment);

                const defaults = {
                    sort_order: idx + 1,
                    scope: 'intra_state',
                    ...values,
                };

                for (const [field, value] of Object.entries(defaults)) {
                    const input = row.querySelector(`[name$="[${field}]"]`);
                    if (input && value !== null && value !== undefined) {
                        input.value = value;
                    }
                }

                refreshRows();
                window.lucide?.createIcons();
            }

            addButton.addEventListener('click', () => addComponentRow());

            list.addEventListener('click', (event) => {
                const button = event.target.closest('.remove-component');
                if (!button || button.disabled) {
                    return;
                }
                button.closest('.component-row').remove();
                refreshRows();
            });

            list.addEventListener('input', (event) => {
                if (event.target.classList.contains('component-name')) {
                    const row = event.target.closest('.component-row');
                    const codeInput = row.querySelector('.component-code');
                    if (codeInput && (codeInput.value === '' || codeInput.dataset.autoFilled === 'true')) {
                        const raw = event.target.value.trim().toUpperCase().replace(/\s+/g, '_');
                        codeInput.value = raw;
                        codeInput.dataset.autoFilled = raw !== '' ? 'true' : 'false';
                    }
                }
                if (event.target.classList.contains('component-code')) {
                    event.target.dataset.autoFilled = 'false';
                }
                recalculateTotals();
            });

            list.addEventListener('change', recalculateTotals);

            initialComponents.forEach(addComponentRow);
        });
    </script>
@endpush
