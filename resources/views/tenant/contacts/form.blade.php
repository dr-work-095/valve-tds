@props(['customer' => null, 'states' => collect()])
@csrf

<div class="form-stack">
    <section>
        <h2 class="section-heading--sm mb-3">Company &amp; tax</h2>
        <div class="form-grid form-grid--4">
            <div class="sm-col-span-2">
                <label for="name" class="form-label">Contact / company name</label>
                <input id="name" name="name" value="{{ old('name', $customer->name ?? '') }}" required maxlength="255" autofocus class="form-control">
                @error('name')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="code" class="form-label">Contact code</label>
                <input id="code" name="code" value="{{ old('code', $customer->code ?? '') }}" maxlength="100" class="form-control">
                @error('code')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="is_active" class="form-label">Status</label>
                <select id="is_active" name="is_active" class="tom-select form-control">
                    <option value="1" @selected((string) old('is_active', $customer->is_active ?? 1) === '1')>Active</option>
                    <option value="0" @selected((string) old('is_active', $customer->is_active ?? 1) === '0')>Inactive</option>
                </select>
            </div>
        </div>
        <div class="form-grid form-grid--3 mt-3">
            <div>
                <label for="gstin" class="form-label">GSTIN</label>
                <input id="gstin" name="gstin" value="{{ old('gstin', $customer->gstin ?? '') }}" maxlength="50" class="form-control form-control--upper">
                @error('gstin')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="state_code" class="form-label">State</label>
                <select id="state_code" name="state_code" class="tom-select form-control" data-searchable="true">
                    <option value="">Select state</option>
                    @foreach ($states as $state)
                        <option value="{{ $state->code }}" @selected((string) old('state_code', $customer->state_code ?? '') === (string) $state->code)>{{ $state->displayLabel() }}</option>
                    @endforeach
                </select>
                <p id="stateAutoDerivedHint" class="form-note-info hidden" role="status">Auto-filled from GSTIN. You can change it.</p>
                @error('state_code')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="website" class="form-label">Website</label>
                <input id="website" name="website" type="url" value="{{ old('website', $customer->website ?? '') }}" maxlength="255" placeholder="https://" class="form-control">
                @error('website')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <section class="section-band" style="padding-bottom: 0;">
        <h2 class="section-heading--sm mb-3">Contact person</h2>
        <div class="form-grid form-grid--4">
            <div>
                <label for="contact_name" class="form-label">Primary person</label>
                <input id="contact_name" name="contact_name" value="{{ old('contact_name', $customer->contact_name ?? '') }}" maxlength="255" class="form-control">
            </div>
            <div>
                <label for="email" class="form-label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $customer->email ?? '') }}" maxlength="255" class="form-control">
                @error('email')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone" class="form-label">Phone</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $customer->phone ?? '') }}" maxlength="50" class="form-control">
            </div>
            <div>
                <label for="alternate_phone" class="form-label">Alternate phone</label>
                <input id="alternate_phone" name="alternate_phone" type="tel" value="{{ old('alternate_phone', $customer->alternate_phone ?? '') }}" maxlength="50" class="form-control">
            </div>
        </div>
    </section>

    <section class="section-band" style="padding-bottom: 0;">
        <h2 class="section-heading--sm mb-3">Addresses &amp; notes</h2>
        <div class="form-grid form-grid--2">
            <div>
                <label for="billing_address" class="form-label">Billing address</label>
                <textarea id="billing_address" name="billing_address" rows="3" maxlength="4000" class="form-control">{{ old('billing_address', $customer->billing_address ?? '') }}</textarea>
            </div>
            <div>
                <label for="shipping_address" class="form-label">Shipping / delivery address</label>
                <textarea id="shipping_address" name="shipping_address" rows="3" maxlength="4000" class="form-control">{{ old('shipping_address', $customer->shipping_address ?? '') }}</textarea>
            </div>
            <div class="sm-col-span-2">
                <label for="notes" class="form-label">Notes</label>
                <textarea id="notes" name="notes" rows="2" maxlength="4000" class="form-control">{{ old('notes', $customer->notes ?? '') }}</textarea>
            </div>
        </div>
    </section>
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
