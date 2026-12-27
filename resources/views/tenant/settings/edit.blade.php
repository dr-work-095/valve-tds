<x-layouts.dashboard :page-title="'Company settings'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        @if (session('status'))
            <div role="status" class="alert alert-success mb-4">{{ session('status') }}</div>
        @endif

        <form class="panel panel-body" method="POST" action="{{ route('tenant.settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="form-grid form-grid--2">
                <div class="sm-col-span-2">
                    <label for="company_name" class="form-label">Company name</label>
                    <input id="company_name" name="company_name" value="{{ old('company_name', $settings->company_name ?? '') }}" required maxlength="255" class="form-control">
                    @error('company_name') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="address" class="form-label">Address</label>
                    <textarea id="address" name="address" rows="3" maxlength="5000" class="form-control">{{ old('address', $settings->address ?? '') }}</textarea>
                </div>
                <div>
                    <label for="tax_id_gst" class="form-label">GSTIN / Tax ID</label>
                    <input id="tax_id_gst" name="tax_id_gst" value="{{ old('tax_id_gst', $settings->tax_id_gst ?? '') }}" maxlength="50" class="form-control form-control--upper">
                    @error('tax_id_gst') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="state_code" class="form-label">State / Place of supply</label>
                    <select id="state_code" name="state_code" class="tom-select form-control" data-searchable="true">
                        <option value="">Select state</option>
                        @foreach ($states as $state)
                            <option value="{{ $state->code }}" @selected((string) old('state_code', $settings->state_code ?? '') === (string) $state->code)>{{ $state->displayLabel() }}</option>
                        @endforeach
                    </select>
                    @error('state_code') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="header_text" class="form-label">Header text</label>
                    <input id="header_text" name="header_text" value="{{ old('header_text', $settings->header_text ?? '') }}" maxlength="255" class="form-control">
                </div>
                <div>
                    <label for="footer_text" class="form-label">Footer text</label>
                    <input id="footer_text" name="footer_text" value="{{ old('footer_text', $settings->footer_text ?? '') }}" maxlength="255" class="form-control">
                </div>
                <div class="sm-col-span-2">
                    <label for="logo" class="form-label">Company logo</label>
                    @if (! empty($settings->logo_path))
                        <p class="text-xs text-muted mb-2">A logo is currently stored privately.</p>
                    @endif
                    <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="form-file-input">
                    @error('logo') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="form-card mt-6">
                <h2 class="section-heading">Delivery &amp; receiving limit</h2>
                <p class="text-xs text-muted mt-1">Allow sending or receiving a little extra quantity, for example when packing is in full lots. Keep this off if extra quantity must never be allowed.</p>
                <div class="mt-3">
                    <label for="allow_over_delivery" class="form-checkbox-label">
                        <input id="allow_over_delivery" name="allow_over_delivery" type="checkbox" value="1" @checked(old('allow_over_delivery', $settings->allow_over_delivery ?? false))>
                        <span>Allow extra quantity beyond ordered quantity</span>
                    </label>
                </div>
                <div class="mt-3 form-field-sm">
                    <label for="over_delivery_limit_percent" class="form-label">Extra quantity limit (%)</label>
                    <input id="over_delivery_limit_percent" name="over_delivery_limit_percent" type="number" min="0" max="100" step="0.01" value="{{ old('over_delivery_limit_percent', $settings->over_delivery_limit_percent ?? 0) }}" class="form-control">
                    <p class="form-hint">Example: 10 means up to 10% extra is allowed. 0 means no extra quantity.</p>
                    @error('over_delivery_limit_percent') <p class="form-error mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-primary--solid mt-5">Save settings</button>
        </form>
    </div>
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const gstInput = document.getElementById('tax_id_gst');
                const stateSelect = document.getElementById('state_code');
                if (!gstInput || !stateSelect) return;
                gstInput.addEventListener('input', () => {
                    if (stateSelect.value !== '') return;
                    const match = gstInput.value.trim().toUpperCase().match(/^([0-9]{2})[A-Z0-9]{13}$/);
                    if (match && stateSelect.querySelector(`option[value="${match[1]}"]`)) {
                        stateSelect.value = match[1];
                    }
                });
            });
        </script>
    @endpush
</x-layouts.dashboard>
