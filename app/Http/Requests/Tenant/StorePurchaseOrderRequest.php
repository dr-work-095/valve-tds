<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $items = array_values((array) $this->input('items', []));
        foreach ($items as &$item) {
            if (! is_array($item)) {
                continue;
            }
            $item['item_selection'] = trim((string) ($item['item_selection'] ?? ''));
        }
        unset($item);
        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'supplier_id' => [
                'required', 'integer',
                Rule::exists('tenant.customers', 'id')->whereNull('deleted_at')->where('is_active', true),
            ],
            'order_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'action' => ['required', Rule::in(['draft', 'approve'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_selection' => ['nullable', 'string', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'items.*.unit' => ['required', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'items.*.discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.delivery_date' => ['nullable', 'date'],
            'items.*.supply_type' => ['required', Rule::in(['purchase', 'outsourcing', 'job_work', 'service'])],
        ];
    }
}
