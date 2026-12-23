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
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="sm:col-span-2">
        <label for="name" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Tax group name</label>
        <input id="name" name="name" value="{{ old('name', $taxGroup->name ?? '') }}" required maxlength="100" placeholder="e.g. GST 18%" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
        @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="code" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Code <span class="font-normal text-slate-400">(optional)</span></label>
        <input id="code" name="code" value="{{ old('code', $taxGroup->code ?? '') }}" maxlength="50" placeholder="e.g. GST_18" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
        @error('code') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="sort_order" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Sort order</label>
        <input id="sort_order" name="sort_order" type="number" min="0" max="65535" value="{{ old('sort_order', $taxGroup->sort_order ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
    </div>
    <div class="sm:col-span-2">
        <label for="description" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Description <span class="font-normal text-slate-400">(optional)</span></label>
        <input id="description" name="description" value="{{ old('description', $taxGroup->description ?? '') }}" maxlength="255" placeholder="e.g. Standard 18% GST slab" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
    </div>
    <div>
        <label for="is_active" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Status</label>
        <select id="is_active" name="is_active" class="tom-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
            <option value="1" @selected((string) old('is_active', $taxGroup->is_active ?? 1) === '1')>Active</option>
            <option value="0" @selected((string) old('is_active', $taxGroup->is_active ?? 1) === '0')>Inactive</option>
        </select>
    </div>
    <div class="flex items-end pb-2">
        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
            <input type="checkbox" name="is_default" value="1" @checked((bool) old('is_default', $taxGroup->is_default ?? false)) class="h-4 w-4 rounded border-slate-300">
            <span>Set as default tax group</span>
        </label>
    </div>
</div>

<section class="mt-6 border-t border-slate-200 pt-5 dark:border-slate-700">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Tax components</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                Add components for Intra-state (e.g. CGST 9% + SGST 9%) and Inter-state (e.g. IGST 18%), or "All supplies" for levies like Cess.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="rounded-md bg-slate-100 px-2.5 py-1 font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Intra-state: <strong id="intraRateTotal">0.00%</strong>
            </span>
            <span class="rounded-md bg-slate-100 px-2.5 py-1 font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Inter-state: <strong id="interRateTotal">0.00%</strong>
            </span>
        </div>
    </div>

    <datalist id="taxComponentSuggestions">
        <option value="CGST">
        <option value="SGST">
        <option value="IGST">
        <option value="UTGST">
        <option value="Cess">
    </datalist>

    <div id="taxComponentsList" class="space-y-2"></div>

    <div class="mt-3">
        <button id="addComponentButton" type="button" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:bg-slate-900 dark:text-blue-300">
            <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i>
            Add component
        </button>
    </div>
</section>

<template id="taxComponentTemplate">
    <div class="component-row grid gap-2 rounded-lg border border-slate-200 p-3 sm:grid-cols-12 dark:border-slate-700">
        <div class="sm:col-span-3">
            <label class="mb-1 block text-xs font-medium text-slate-500">Component name</label>
            <input name="components[__INDEX__][name]" list="taxComponentSuggestions" required maxlength="50" placeholder="e.g. CGST" class="component-name w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
        </div>
        <div class="sm:col-span-2">
            <label class="mb-1 block text-xs font-medium text-slate-500">Code</label>
            <input name="components[__INDEX__][code]" maxlength="30" placeholder="CGST" class="component-code w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-sm uppercase dark:border-slate-600 dark:bg-slate-900 dark:text-white">
        </div>
        <div class="sm:col-span-2">
            <label class="mb-1 block text-xs font-medium text-slate-500">Rate %</label>
            <input name="components[__INDEX__][rate]" type="number" min="0" max="100" step="0.01" required class="component-rate w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
        </div>
        <div class="sm:col-span-3">
            <label class="mb-1 block text-xs font-medium text-slate-500">Applies to</label>
            <select name="components[__INDEX__][scope]" class="tom-select component-scope w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                @foreach ($scopes as $scope)
                    <option value="{{ $scope->value }}">{{ $scope->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-1">
            <label class="mb-1 block text-xs font-medium text-slate-500">Order</label>
            <input name="components[__INDEX__][sort_order]" type="number" min="0" max="65535" value="1" class="component-order w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-white">
        </div>
        <div class="flex items-end justify-end sm:col-span-1">
            <button type="button" class="remove-component inline-flex h-8 w-8 items-center justify-center rounded-md text-slate-400 transition hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-30" aria-label="Remove component">
                <i data-lucide="trash-2" class="h-4 w-4" aria-hidden="true"></i>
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
