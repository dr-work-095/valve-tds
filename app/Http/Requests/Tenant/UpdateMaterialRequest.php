<?php

namespace App\Http\Requests\Tenant;

use App\Enums\Unit;
use App\Support\IndianGstHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaterialRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:100', Rule::unique('tenant.materials', 'code')->ignore($this->route('material'))],
            'name' => ['nullable', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'unit' => ['nullable', Rule::enum(Unit::class)],
            'hsn_code' => IndianGstHelper::hsnCodeRules(),
            'default_tax_group_id' => IndianGstHelper::defaultTaxGroupRules(),
            'is_active' => ['required', 'boolean'],
        ];
    }
}
