@props([
    'modalId',
    'targetSelectId',
    'title',
    'states' => collect(),
])

<dialog id="{{ $modalId }}"
    style="position: fixed !important; left: 50% !important; top: 50% !important; transform: translate(-50%, -50%) !important; margin: 0 !important;"
    class="max-h-[calc(100vh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-visible rounded-xl border border-slate-200 p-0 shadow-xl backdrop:bg-slate-900/40">
    <form id="{{ $modalId }}-form" method="POST" action="{{ route('tenant.contacts.store') }}" class="p-5">
        @csrf
        <input type="hidden" name="is_active" value="1">

        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-900">{{ $title }}</h2>
            <button type="button" data-close-modal="{{ $modalId }}" class="text-xl leading-none text-slate-500 hover:text-slate-800" aria-label="Close">&times;</button>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="{{ $modalId }}-name" class="mb-1 block text-sm font-medium text-slate-700">Contact / company name</label>
                <input id="{{ $modalId }}-name" name="name" required maxlength="255" autofocus class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="{{ $modalId }}-gstin" class="mb-1 block text-sm font-medium text-slate-700">GSTIN</label>
                <input id="{{ $modalId }}-gstin" name="gstin" maxlength="50" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label for="{{ $modalId }}-state" class="mb-1 block text-sm font-medium text-slate-700">State</label>
                <select id="{{ $modalId }}-state" name="state_code" class="tom-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" data-searchable="true">
                    <option value="">Select state</option>
                    @foreach ($states as $state)
                        <option value="{{ $state->code }}">{{ $state->displayLabel() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p class="{{ $modalId }}-error mt-3 hidden text-sm text-red-700" role="alert"></p>

        <div class="mt-5 flex items-center justify-end gap-2">
            <button type="button" data-close-modal="{{ $modalId }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
            <button type="submit" class="{{ $modalId }}-submit rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Create and select</button>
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
