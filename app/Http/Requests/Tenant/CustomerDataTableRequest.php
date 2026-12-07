<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerDataTableRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'draw' => ['sometimes', 'integer', 'min:0'],
            'start' => ['sometimes', 'integer', 'min:0'],
            'length' => ['sometimes', 'integer', Rule::in([10, 25, 50, 100])],
            'search' => ['sometimes', 'array'],
            'search.value' => ['nullable', 'string', 'max:100'],
            'order' => ['sometimes', 'array'],
            'order.0.column' => ['nullable', 'integer', Rule::in([0, 1, 2, 3, 4])],
            'order.0.dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
