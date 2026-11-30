<?php

namespace App\Http\Requests\Admin;

use App\Enums\TenantPlan;
use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeTenantPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') instanceof Admin;
    }

    public function rules(): array
    {
        return [
            'plan' => ['required', Rule::in(TenantPlan::values())],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ];
    }
}
