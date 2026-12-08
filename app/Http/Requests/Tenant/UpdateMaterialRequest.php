<?php

namespace App\Http\Requests\Tenant;

use App\Enums\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:100', Rule::unique('tenant.materials', 'code')->ignore($this->route('material'))],
            'name' => ['nullable', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'unit' => ['nullable', Rule::enum(Unit::class)],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
