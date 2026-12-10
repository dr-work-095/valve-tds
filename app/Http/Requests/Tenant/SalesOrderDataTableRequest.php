<?php

namespace App\Http\Requests\Tenant;

use App\Enums\SalesOrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalesOrderDataTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'draw' => ['sometimes', 'integer', 'min:0'],
            'start' => ['sometimes', 'integer', 'min:0'],
            'length' => ['sometimes', 'integer', Rule::in([10, 25, 50, 100])],
            'search' => ['sometimes', 'array'],
            'search.value' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                'string',
                Rule::in(array_merge(SalesOrderStatus::values(), ['open_confirmed', 'fulfilled', 'confirmed'])),
            ],
            'order' => ['sometimes', 'array'],
            'order.0.column' => ['nullable', 'integer', Rule::in([0, 1, 2, 3, 4, 5])],
            'order.0.dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
