<?php

namespace App\Http\Requests\Admin;

use App\Enums\TenantSubscriptionStatus;
use App\Models\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantBillingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tenant = $this->route('tenant');

        return $tenant instanceof Tenant
            && ($this->user('admin')?->can('update', $tenant) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in([
                TenantSubscriptionStatus::Active->value,
                TenantSubscriptionStatus::Suspended->value,
            ])],
            'payment_note' => ['nullable', 'string', 'max:2000'],
            'active_users_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'active_valve_models_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'monthly_pdfs_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
