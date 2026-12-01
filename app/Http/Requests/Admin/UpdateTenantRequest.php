<?php

namespace App\Http\Requests\Admin;

use App\Models\Tenant;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTenantRequest extends FormRequest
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
            'company_name' => ['required', 'string', 'max:255'],
        ];
    }
}
