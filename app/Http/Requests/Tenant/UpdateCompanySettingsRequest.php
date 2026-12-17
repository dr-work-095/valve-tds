<?php

namespace App\Http\Requests\Tenant;

use App\Support\IndianGstHelper;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $stateCode = trim((string) $this->input('state_code', ''));
        $this->merge([
            'state_code' => $stateCode !== '' ? $stateCode : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:5000'],
            'tax_id_gst' => ['nullable', 'string', 'max:50'],
            'state_code' => IndianGstHelper::stateCodeRules(),
            'header_text' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'default_notes' => ['nullable', 'array', 'max:20'],
            'default_notes.*' => ['nullable', 'string', 'max:500'],
            'allow_over_delivery' => ['nullable', 'boolean'],
            'over_delivery_limit_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
