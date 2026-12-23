<?php

namespace App\Http\Requests\Tenant;

use App\Support\IndianGstHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $stateCode = trim((string) $this->input('state_code', ''));
        $gstin = trim((string) $this->input('gstin', ''));
        $inferred = $gstin !== '' ? IndianGstHelper::inferStateCodeFromGstin($gstin) : null;

        // If a GSTIN was submitted, the state code must match the one derived from it.
        if ($gstin !== '' && $stateCode !== '') {
            if ($inferred !== $stateCode) {
                $this->errors()->add('state_code', 'The state code does not match the GSTIN-derived state.');
            }
        }

        if ($gstin !== '' && $stateCode === '' && $inferred !== null) {
            $stateCode = $inferred;
        }

        $this->merge([
            'state_code' => $stateCode !== '' ? $stateCode : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tenant.customers', 'name')
                    ->ignore($this->route('customer'))
                    ->whereNull('deleted_at'),
            ],
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('tenant.customers', 'code')
                    ->ignore($this->route('customer'))
                    ->whereNull('deleted_at'),
            ],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'alternate_phone' => ['nullable', 'string', 'max:50'],
            'gstin' => ['nullable', 'string', 'max:50'],
            'state_code' => IndianGstHelper::stateCodeRules(),
            'website' => ['nullable', 'url', 'max:255'],
            'billing_address' => ['nullable', 'string', 'max:4000'],
            'shipping_address' => ['nullable', 'string', 'max:4000'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
