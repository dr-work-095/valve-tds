@props(['customer' => null, 'states' => collect()])
@csrf

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Contact / company name</label>
        <input id="name" name="name" value="{{ old('name', $customer->name ?? '') }}" required maxlength="255" autofocus class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error('name')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="code" class="mb-1 block text-sm font-medium text-slate-700">Contact code</label>
        <input id="code" name="code" value="{{ old('code', $customer->code ?? '') }}" maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error('code')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="gstin" class="mb-1 block text-sm font-medium text-slate-700">GSTIN</label>
        <input id="gstin" name="gstin" value="{{ old('gstin', $customer->gstin ?? '') }}" maxlength="50" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
        @error('gstin')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="state_code" class="mb-1 block text-sm font-medium text-slate-700">State</label>
        <select id="state_code" name="state_code" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Select state</option>
            @foreach ($states as $state)
                <option value="{{ $state->code }}" @selected((string) old('state_code', $customer->state_code ?? '') === (string) $state->code)>{{ $state->displayLabel() }}</option>
            @endforeach
        </select>
        @error('state_code')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="contact_name" class="mb-1 block text-sm font-medium text-slate-700">Primary person</label>
        <input id="contact_name" name="contact_name" value="{{ old('contact_name', $customer->contact_name ?? '') }}" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $customer->email ?? '') }}" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="phone" class="mb-1 block text-sm font-medium text-slate-700">Phone</label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone', $customer->phone ?? '') }}" maxlength="50" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="alternate_phone" class="mb-1 block text-sm font-medium text-slate-700">Alternate phone</label>
        <input id="alternate_phone" name="alternate_phone" type="tel" value="{{ old('alternate_phone', $customer->alternate_phone ?? '') }}" maxlength="50" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="website" class="mb-1 block text-sm font-medium text-slate-700">Website</label>
        <input id="website" name="website" type="url" value="{{ old('website', $customer->website ?? '') }}" maxlength="255" placeholder="https://" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error('website')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="is_active" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
        <select id="is_active" name="is_active" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="1" @selected((string) old('is_active', $customer->is_active ?? 1) === '1')>Active</option>
            <option value="0" @selected((string) old('is_active', $customer->is_active ?? 1) === '0')>Inactive</option>
        </select>
    </div>
    <div>
        <label for="billing_address" class="mb-1 block text-sm font-medium text-slate-700">Billing address</label>
        <textarea id="billing_address" name="billing_address" rows="4" maxlength="4000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('billing_address', $customer->billing_address ?? '') }}</textarea>
    </div>
    <div>
        <label for="shipping_address" class="mb-1 block text-sm font-medium text-slate-700">Shipping / delivery address</label>
        <textarea id="shipping_address" name="shipping_address" rows="4" maxlength="4000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('shipping_address', $customer->shipping_address ?? '') }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label for="notes" class="mb-1 block text-sm font-medium text-slate-700">Notes</label>
        <textarea id="notes" name="notes" rows="3" maxlength="4000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes', $customer->notes ?? '') }}</textarea>
    </div>
</div>
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const gstinInput = document.getElementById('gstin');
            const stateSelect = document.getElementById('state_code');
            if (!gstinInput || !stateSelect) return;

            // Track whether the currently selected state was auto-derived from GSTIN,
            // so we do not override a manual selection and can reset if GSTIN is cleared.
            let stateAutoDerived = false;

            const resetAutoState = () => {
                if (stateAutoDerived && stateSelect.value !== '') {
                    stateSelect.value = '';
                    stateAutoDerived = false;
                }
            };

            gstinInput.addEventListener('input', () => {
                const value = gstinInput.value.trim().toUpperCase();
                const isValidPattern = /^([0-9]{2})[A-Z0-9]{13}$/.test(value);

                // Clear auto-derived state when GSTIN is removed or becomes invalid
                if (!isValidPattern) {
                    if (stateAutoDerived) resetAutoState();
                    return;
                }

                // Never override an already-selected state (manual entry wins)
                if (stateSelect.value !== '') return;

                const match = value.match(/^([0-9]{2})[A-Z0-9]{13}$/);
                if (match && stateSelect.querySelector(`option[value="${match[1]}"]`)) {
                    stateSelect.value = match[1];
                    stateAutoDerived = true;
                }
            });

            // User manually picked a state: stop treating it as auto-derived
            stateSelect.addEventListener('change', () => {
                if (stateSelect.value !== '') {
                    stateAutoDerived = false;
                }
            });
        });
    </script>
@endpush
