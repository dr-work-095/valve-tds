@props([
    'modalId',
    'targetSelectId',
    'title',
    'states' => collect(),
])

<dialog id="{{ $modalId }}" class="app-dialog">
    <form id="{{ $modalId }}-form" method="POST" action="{{ route('tenant.contacts.store') }}" class="app-dialog-body">
        @csrf
        <input type="hidden" name="is_active" value="1">

        <div class="app-dialog-header">
            <h2 class="app-dialog-title">{{ $title }}</h2>
            <button type="button" data-close-modal="{{ $modalId }}" class="app-dialog-close" aria-label="Close">&times;</button>
        </div>

        <div class="form-grid form-grid--2">
            <div class="sm-col-span-2">
                <label for="{{ $modalId }}-name" class="form-label">Contact / company name</label>
                <input id="{{ $modalId }}-name" name="name" required maxlength="255" autofocus class="form-control">
            </div>
            <div>
                <label for="{{ $modalId }}-gstin" class="form-label">GSTIN</label>
                <input id="{{ $modalId }}-gstin" name="gstin" maxlength="50" class="form-control form-control--upper">
            </div>
            <div>
                <label for="{{ $modalId }}-state" class="form-label">State</label>
                <select id="{{ $modalId }}-state" name="state_code" class="tom-select form-control" data-searchable="true">
                    <option value="">Select state</option>
                    @foreach ($states as $state)
                        <option value="{{ $state->code }}">{{ $state->displayLabel() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p class="{{ $modalId }}-error form-error mt-3 hidden" role="alert"></p>

        <div class="app-dialog-actions">
            <button type="button" data-close-modal="{{ $modalId }}" class="btn btn-secondary">Cancel</button>
            <button type="submit" class="{{ $modalId }}-submit btn btn-primary btn-primary--solid">Create and select</button>
        </div>
    </form>
</dialog>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById(@json($modalId));
            const form = document.getElementById(@json($modalId.'-form'));
            if (!modal || !form) return;

            const targetSelect = document.getElementById(@json($targetSelectId));
            const gstinInput = document.getElementById(@json($modalId.'-gstin'));
            const stateSelect = document.getElementById(@json($modalId.'-state'));
            const errorEl = form.querySelector('.{{ $modalId }}-error');
            const submitButton = form.querySelector('.{{ $modalId }}-submit');

            document.querySelectorAll(`[data-open-modal="${@json($modalId)}"]`).forEach((button) => {
                button.addEventListener('click', () => modal.showModal());
            });
            document.querySelectorAll(`[data-close-modal="${@json($modalId)}"]`).forEach((button) => {
                button.addEventListener('click', () => modal.close());
            });

            const setState = (code) => {
                if (stateSelect?.tomselect) {
                    if (code) {
                        stateSelect.tomselect.setValue(code, true);
                    } else {
                        stateSelect.tomselect.clear(true);
                    }
                } else if (stateSelect) {
                    stateSelect.value = code;
                }
            };

            gstinInput?.addEventListener('input', () => {
                gstinInput.value = gstinInput.value.trim().toUpperCase();
                const prefix = gstinInput.value.match(/^([0-9]{2})[A-Z0-9]{13}$/)?.[1];
                if (prefix && stateSelect?.querySelector(`option[value="${prefix}"]`)) {
                    setState(prefix);
                }
            });

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (errorEl) {
                    errorEl.textContent = '';
                    errorEl.classList.add('hidden');
                }
                if (submitButton) submitButton.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': form.querySelector('[name="_token"]')?.value || '',
                        },
                        body: new URLSearchParams(new FormData(form)),
                        credentials: 'same-origin',
                    });
                    const payload = await response.json();

                    if (!response.ok) {
                        const message = payload.errors
                            ? Object.values(payload.errors).flat().join(' ')
                            : (payload.message || 'Unable to create contact.');
                        throw new Error(message);
                    }

                    const contact = payload.contact;
                    const label = contact.code ? `${contact.name} — ${contact.code}` : contact.name;
                    if (targetSelect?.tomselect) {
                        targetSelect.tomselect.addOption({
                            value: String(contact.id),
                            text: label,
                            name: contact.name || '',
                            state_code: contact.state_code || '',
                            state_name: contact.state_name || '',
                            gstin: contact.gstin || '',
                            billing_address: contact.billing_address || '',
                            shipping_address: contact.shipping_address || '',
                        });
                        targetSelect.tomselect.addItem(String(contact.id), true);
                        targetSelect.tomselect.refreshOptions(false);
                        targetSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    } else if (targetSelect) {
                        let option = Array.from(targetSelect.options).find((item) => item.value === String(contact.id));
                        if (!option) {
                            option = new Option(label, String(contact.id));
                            option.dataset.stateCode = contact.state_code || '';
                            option.dataset.stateName = contact.state_name || '';
                            option.dataset.gstin = contact.gstin || '';
                            option.dataset.billingAddress = contact.billing_address || '';
                            option.dataset.shippingAddress = contact.shipping_address || '';
                            targetSelect.add(option);
                        }
                        targetSelect.value = String(contact.id);
                        targetSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    form.reset();
                    setState('');
                    modal.close();
                } catch (error) {
                    if (errorEl) {
                        errorEl.textContent = error.message || 'Unable to create contact.';
                        errorEl.classList.remove('hidden');
                    }
                } finally {
                    if (submitButton) submitButton.disabled = false;
                }
            });
        });
    </script>
@endpush
