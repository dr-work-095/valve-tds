<x-layouts.dashboard :page-title="'New datasheet'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <div class="page-container--narrow">
            <div class="mb-4">
                <p class="page-eyebrow">Step 1 of 2</p>
                <h1 class="page-title mt-1">New datasheet</h1>
                <p class="page-subtitle">Enter project details and choose the valve configuration.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-error mb-4" role="alert">
                    <ul class="report-error-list">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="panel panel-body" method="POST" action="{{ route('tenant.datasheets.prepare') }}">
                @csrf
                <div class="form-grid form-grid--2">
                    <div class="sm-col-span-2">
                        <label for="customer_id" class="form-label">Client name</label>
                        @php
                            $selectedCustomerId = (string) old('customer_id');
                            $selectedClientName = (string) old('client_name');
                            $selectedCustomer = $customers->first(fn ($customer) => (string) $customer->id === $selectedCustomerId);
                        @endphp
                        <div class="input-row">
                            <select id="customer_id" name="customer_id" class="tom-select form-control" data-searchable="true" data-load-url="{{ route('tenant.contacts.lookup') }}" data-load-min-length="0">
                                <option value="">Select client</option>
                                @if ($selectedCustomer)
                                    <option value="{{ $selectedCustomer->id }}"
                                        data-name="{{ $selectedCustomer->name }}"
                                        data-gstin="{{ $selectedCustomer->gstin ?? '' }}"
                                        data-state-code="{{ $selectedCustomer->state_code ?? '' }}"
                                        data-state-name="{{ $selectedCustomer->state_name ?? '' }}"
                                        data-billing-address="{{ $selectedCustomer->billing_address ?? '' }}"
                                        data-shipping-address="{{ $selectedCustomer->shipping_address ?? '' }}"
                                        selected>{{ $selectedCustomer->name }}@if ($selectedCustomer->code) — {{ $selectedCustomer->code }}@endif</option>
                                @elseif ($selectedClientName !== '')
                                    <option value="" selected>{{ $selectedClientName }}</option>
                                @endif
                            </select>
                            <button type="button" data-open-modal="datasheet-client-quick-create-modal" class="btn-square-add" aria-label="Add new contact" title="Add new contact">+</button>
                        </div>
                        <input id="client_name" name="client_name" type="hidden" value="{{ $selectedClientName }}">
                        @error('client_name')<p class="form-error mt-1">{{ $message }}</p>@enderror
                        @error('customer_id')<p class="form-error mt-1">{{ $message }}</p>@enderror

                        <div id="selected-client-details" class="form-card hidden">
                            <dl class="meta-grid meta-grid--2 text-xs">
                                <div>
                                    <dt class="text-muted font-medium">GSTIN</dt>
                                    <dd id="selected-client-gstin" class="font-medium mt-1">—</dd>
                                </div>
                                <div>
                                    <dt class="text-muted font-medium">State</dt>
                                    <dd id="selected-client-state" class="font-medium mt-1">—</dd>
                                </div>
                                <div class="sm-col-span-2">
                                    <dt class="text-muted font-medium">Address</dt>
                                    <dd id="selected-client-address" class="whitespace-pre-line font-medium mt-1">—</dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <div>
                        <label for="project_reference" class="form-label">Project reference</label>
                        <input id="project_reference" name="project_reference" maxlength="255" value="{{ old('project_reference') }}" class="form-control">
                        @error('project_reference')<p class="form-error mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="document_number" class="form-label">Document number</label>
                        <input id="document_number" name="document_number" maxlength="100" value="{{ old('document_number') }}" placeholder="Auto-generated if blank" class="form-control">
                        @error('document_number')<p class="form-error mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="valve_model_id" class="form-label">Valve model</label>
                        <select id="valve_model_id" name="valve_model_id" required class="tom-select form-control" data-searchable="true">
                            <option value="">Select a ready model</option>
                            @foreach ($models as $model)
                                <option value="{{ $model['id'] }}" @selected((string) old('valve_model_id') === (string) $model['id'])>{{ $model['name'] }} — {{ $model['valve_category'] }} — {{ $model['valve_type'] }}</option>
                            @endforeach
                        </select>
                        @error('valve_model_id')<p class="form-error mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="dimension_id" class="form-label">Dimension</label>
                        <select id="dimension_id" name="dimension_id" required disabled class="tom-select form-control" data-searchable="true">
                            <option value="">Select a valve model first</option>
                        </select>
                        <p id="dimension-error" class="form-error hidden mt-1" role="alert"></p>
                        @error('dimension_id')<p class="form-error mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="form-actions mt-6">
                    <button id="next-step" type="submit" disabled class="btn btn-primary btn-primary--solid">
                        Next
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </form>
        </div>
        @include('tenant.contacts.quick-create-modal', [
            'modalId' => 'datasheet-client-quick-create-modal',
            'targetSelectId' => 'customer_id',
            'title' => 'Create client',
            'states' => $states,
        ])
    </div>

    @push('scripts')
        <script>
            const modelSelect = document.getElementById('valve_model_id');
            const dimensionSelect = document.getElementById('dimension_id');
            const dimensionError = document.getElementById('dimension-error');
            const nextButton = document.getElementById('next-step');
            const customerSelect = document.getElementById('customer_id');
            const clientNameInput = document.getElementById('client_name');
            const selectedClientDetails = document.getElementById('selected-client-details');
            const selectedClientGstin = document.getElementById('selected-client-gstin');
            const selectedClientState = document.getElementById('selected-client-state');
            const selectedClientAddress = document.getElementById('selected-client-address');
            const lookupUrl = @json(route('tenant.datasheets.lookups.model', '__MODEL__'));
            const oldDimensionId = @json((string) old('dimension_id', ''));

            function updateNextButton() {
                const hasClient = clientNameInput.value.trim() !== '';
                nextButton.disabled = dimensionSelect.disabled || !dimensionSelect.value || !hasClient;
            }

            function updateSelectedClient() {
                const selectedValue = customerSelect?.tomselect?.getValue() || customerSelect?.value || '';
                const tomSelectOption = selectedValue ? customerSelect?.tomselect?.options[selectedValue] : null;
                const nativeOption = customerSelect?.selectedOptions[0];
                const name = tomSelectOption?.name || nativeOption?.dataset.name || '';
                const gstin = tomSelectOption?.gstin || nativeOption?.dataset.gstin || '';
                const stateCode = tomSelectOption?.state_code || nativeOption?.dataset.stateCode || '';
                const stateName = tomSelectOption?.state_name || nativeOption?.dataset.stateName || '';
                const billingAddress = tomSelectOption?.billing_address || nativeOption?.dataset.billingAddress || '';
                const shippingAddress = tomSelectOption?.shipping_address || nativeOption?.dataset.shippingAddress || '';
                const address = billingAddress || shippingAddress || '';

                if (selectedValue) {
                    clientNameInput.value = name;
                    selectedClientGstin.textContent = gstin || '—';
                    selectedClientState.textContent = stateName
                        ? (stateCode ? `${stateCode} - ${stateName}` : stateName)
                        : (stateCode || '—');
                    selectedClientAddress.textContent = address || '—';
                    selectedClientDetails.classList.remove('hidden');
                } else {
                    clientNameInput.value = '';
                    selectedClientDetails.classList.add('hidden');
                    selectedClientGstin.textContent = '—';
                    selectedClientState.textContent = '—';
                    selectedClientAddress.textContent = '—';
                }

                updateNextButton();
            }

            customerSelect?.addEventListener('change', updateSelectedClient);
            if (customerSelect?.tomselect) {
                customerSelect.tomselect.on('change', updateSelectedClient);
            }
            if (customerSelect?.value) {
                updateSelectedClient();
            }

            function syncDimensionTomSelect(placeholderText, options = [], selectedValue = '', isDisabled = true) {
                const ts = dimensionSelect.tomselect;
                if (ts) {
                    ts.clear(true);
                    ts.clearOptions();
                    ts.settings.placeholder = placeholderText;
                    if (ts.input && ts.input.hasAttribute('placeholder')) {
                        ts.input.setAttribute('placeholder', placeholderText);
                    }
                    const placeholderEl = ts.control?.querySelector('.items-placeholder');
                    if (placeholderEl) {
                        placeholderEl.textContent = placeholderText;
                    }
                    options.forEach((opt) => {
                        ts.addOption({ value: String(opt.value), text: opt.text });
                    });
                    ts.refreshOptions(false);
                    if (selectedValue && options.some((opt) => String(opt.value) === String(selectedValue))) {
                        ts.setValue(String(selectedValue), true);
                    }
                    if (isDisabled) {
                        ts.disable();
                    } else {
                        ts.enable();
                    }
                    return;
                }

                dimensionSelect.replaceChildren(new Option(placeholderText, ''));
                options.forEach((opt) => {
                    dimensionSelect.add(new Option(
                        opt.text,
                        opt.value,
                        false,
                        String(opt.value) === String(selectedValue),
                    ));
                });
                dimensionSelect.disabled = isDisabled;
            }

            async function loadDimensions() {
                syncDimensionTomSelect('Loading dimensions…', [], '', true);
                updateNextButton();
                dimensionError.classList.add('hidden');

                const modelValue = modelSelect?.tomselect?.getValue() || modelSelect.value;
                if (!modelValue) {
                    syncDimensionTomSelect('Select a valve model first', [], '', true);
                    updateNextButton();
                    return;
                }

                try {
                    const response = await fetch(lookupUrl.replace('__MODEL__', encodeURIComponent(modelValue)));
                    if (!response.ok) {
                        throw new Error('The valve dimensions could not be loaded.');
                    }

                    const data = await response.json();
                    const options = data.dimensions.map((dimension) => ({
                        value: dimension.id,
                        text: [
                            dimension.size_dn,
                            dimension.size_inch,
                            dimension.pressure_class,
                            dimension.end_connection,
                        ].filter(Boolean).join(' / '),
                    }));
                    const placeholder = options.length ? 'Select a dimension' : 'No dimensions available';
                    syncDimensionTomSelect(placeholder, options, oldDimensionId, options.length === 0);
                    updateNextButton();
                } catch (error) {
                    console.error(error);
                    syncDimensionTomSelect('Unable to load dimensions', [], '', true);
                    dimensionError.textContent = 'Unable to load dimensions. Please try selecting the model again.';
                    dimensionError.classList.remove('hidden');
                    updateNextButton();
                }
            }

            if (modelSelect?.tomselect) {
                modelSelect.tomselect.on('change', loadDimensions);
            } else {
                modelSelect.addEventListener('change', loadDimensions);
            }
            if (dimensionSelect?.tomselect) {
                dimensionSelect.tomselect.on('change', updateNextButton);
            } else {
                dimensionSelect.addEventListener('change', updateNextButton);
            }
            if (modelSelect?.tomselect?.getValue() || modelSelect.value) {
                loadDimensions();
            }
        </script>
    @endpush
</x-layouts.dashboard>
