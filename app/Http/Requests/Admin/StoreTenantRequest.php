<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('create', Tenant::class) ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'company_name' => ['required', 'string', 'max:255'],
            'plan_id' => [
                'required',
                'integer',
                Rule::exists('central.plans', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', Rule::unique('central.users', 'email')],
            'temporary_password' => ['required', 'string', 'min:12', 'max:255'],
        ];

        $admin = $this->user('admin');

        if ($admin instanceof Admin && $admin->role === AdminRole::Admin) {
            return [
                ...$rules,
                'admin_notes' => ['nullable', 'string', 'max:5000'],
                'active_users_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
                'active_valve_models_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
                'monthly_pdfs_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            ];
        }

        return $rules;
    }
}
