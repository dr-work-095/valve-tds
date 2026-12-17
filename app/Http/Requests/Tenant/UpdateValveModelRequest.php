<?php

namespace App\Http\Requests\Tenant;

use App\Enums\ValveCategory;
use App\Enums\ValveType;
use App\Support\IndianGstHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateValveModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $hsn = strtoupper(trim((string) $this->input('hsn_code', '')));
        $this->merge([
            'hsn_code' => $hsn !== '' ? $hsn : null,
            'default_tax_group_id' => $this->filled('default_tax_group_id') ? $this->input('default_tax_group_id') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tenant.valve_models', 'name')
                    ->where(fn ($query) => $query->where('valve_type', $this->input('valve_type')))
                    ->ignore($this->route('valveModel')),
            ],
            'valve_category' => ['required', Rule::enum(ValveCategory::class)],
            'valve_type' => ['required', Rule::enum(ValveType::class)],
            'design_standard' => ['required', 'string', 'max:255'],
            'testing_standard' => ['required', 'string', 'max:255'],
            'hsn_code' => IndianGstHelper::hsnCodeRules(),
            'default_tax_group_id' => IndianGstHelper::defaultTaxGroupRules(),
            'face_to_face_standard' => ['nullable', 'string', 'max:255'],
            'end_connection_standard' => ['nullable', 'string', 'max:255'],
            'flange_facing_finish' => ['nullable', 'string', 'max:255'],
            'bonnet_cover_type' => ['nullable', 'string', 'max:255'],
            'bore_port_configuration' => ['nullable', 'string', 'max:255'],
            'flow_characteristic' => ['nullable', 'string', 'max:100'],
            'seat_leakage_class' => ['nullable', 'string', 'max:100'],
            'custom_attributes' => ['nullable', 'array', 'max:50'],
            'custom_attributes.*.key' => ['required_with:custom_attributes', 'string', 'max:100'],
            'custom_attributes.*.value' => ['required_with:custom_attributes', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
            'schematic' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
