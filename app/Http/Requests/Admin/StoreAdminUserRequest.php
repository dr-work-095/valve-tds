<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('create', Admin::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('central.admins', 'email')],
            'role' => ['required', Rule::in(AdminRole::values())],
            'password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
