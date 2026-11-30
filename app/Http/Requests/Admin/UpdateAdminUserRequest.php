<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->route('adminUser');

        return $admin instanceof Admin
            && ($this->user('admin')?->can('update', $admin) ?? false);
    }

    public function rules(): array
    {
        $admin = $this->route('adminUser');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('central.admins', 'email')->ignore($admin),
            ],
            'role' => ['required', Rule::in(AdminRole::values())],
            'password' => ['nullable', 'string', 'min:12', 'max:255', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
