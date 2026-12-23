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
        <select id="state_code" name="state_code" class="tom-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" data-searchable="true">
            <option value="">Select state</option>
            @foreach ($states as $state)
                <option value="{{ $state->code }}" @selected((string) old('state_code', $customer->state_code ?? '') === (string) $state->code)>{{ $state->displayLabel() }}</option>
            @endforeach
        </select>
        <p id="stateAutoDerivedHint" class="mt-1 hidden text-xs font-medium text-blue-700" role="status">Auto-filled from GSTIN. You can change it.</p>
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
        <select id="is_active" name="is_active" class="tom-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
            const hint = document.getElementById('stateAutoDerivedHint');
            if (!gstinInput || !stateSelect) return;

            let stateAutoDerived = false;
            let settingStateProgrammatically = false;

            const setState = (code) => {
                settingStateProgrammatically = true;

                if (stateSelect.tomselect) {
                    if (code) {
                        stateSelect.tomselect.setValue(code, true);
                    } else {
                        stateSelect.tomselect.clear(true);
                    }
                } else {
                    stateSelect.value = code;
                }

                settingStateProgrammatically = false;
            };

            const showAutoDerivedHint = (visible) => {
                if (hint) {
                    hint.classList.toggle('hidden', !visible);
                }
            };

            const resetAutoState = () => {
                if (stateAutoDerived && stateSelect.value !== '') {
                    setState('');
                    stateAutoDerived = false;
                }
                showAutoDerivedHint(false);
            };

            const deriveState = () => {
                const value = gstinInput.value.trim().toUpperCase();
                const isValidPattern = /^([0-9]{2})[A-Z0-9]{13}$/.test(value);

                if (!isValidPattern) {
                    if (stateAutoDerived) resetAutoState();
                    return;
                }

                const match = value.match(/^([0-9]{2})[A-Z0-9]{13}$/);
                if (match && stateSelect.querySelector(`option[value="${match[1]}"]`)) {
                    if (stateSelect.value === '' || stateAutoDerived) {
                        setState(match[1]);
                        stateAutoDerived = true;
                        showAutoDerivedHint(true);
                    }
                }
            };

            gstinInput.addEventListener('input', () => {
                gstinInput.value = gstinInput.value.trim().toUpperCase();
                deriveState();
            });

            const handleStateChange = () => {
                if (!settingStateProgrammatically) {
                    stateAutoDerived = false;
                    showAutoDerivedHint(false);
                }
            };

            stateSelect.addEventListener('change', handleStateChange);

            if (stateSelect.tomselect) {
                stateSelect.tomselect.on('change', handleStateChange);
            }

            const gstinPrefix = gstinInput.value.trim().toUpperCase().match(/^([0-9]{2})[A-Z0-9]{13}$/)?.[1];
            if (gstinPrefix && stateSelect.value === gstinPrefix) {
                stateAutoDerived = true;
                showAutoDerivedHint(true);
            } else {
                deriveState();
            }
        });
    </script>
@endpush
