<?php

namespace App\Http\Requests\Tenant;

use App\Support\IndianGstHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSalesOrderRequest extends FormRequest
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

            $selection = trim((string) ($item['valve_selection'] ?? ''));
            if ($selection !== '' && preg_match('/\A(\d+):(\d+)\z/', $selection, $matches)) {
                $item['valve_model_id'] = (int) $matches[1];
                $item['valve_dimension_id'] = (int) $matches[2];
            } else {
                $item['valve_model_id'] = null;
                $item['valve_dimension_id'] = null;
            }

            $hsn = strtoupper(trim((string) ($item['hsn_code'] ?? '')));
            $item['hsn_code'] = $hsn !== '' ? $hsn : null;
            $item['tax_group_id'] = isset($item['tax_group_id']) && $item['tax_group_id'] !== ''
                ? $item['tax_group_id']
                : null;
        }
        unset($item);

        $this->merge([
            'tax_supply_type' => $this->filled('tax_supply_type') ? $this->input('tax_supply_type') : null,
            'place_of_supply' => $this->filled('place_of_supply') ? trim((string) $this->input('place_of_supply')) : null,
            'items' => $items,
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('tenant.customers', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],
            'customer_po_number' => ['nullable', 'string', 'max:100'],
            'project_reference' => ['nullable', 'string', 'max:150'],
            'order_date' => ['required', 'date'],
            'requested_delivery_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'tax_supply_type' => ['nullable', Rule::in(['intra_state', 'inter_state', 'export'])],
            'place_of_supply' => ['nullable', 'string', 'max:100'],
            'action' => ['sometimes', Rule::in(['draft', 'approve'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.valve_selection' => ['nullable', 'string', 'regex:/\A\d+:\d+\z/'],
            'items.*.valve_model_id' => [
                'nullable',
                'integer',
                Rule::exists('tenant.valve_models', 'id')->where('is_active', true),
            ],
            'items.*.valve_dimension_id' => [
                'nullable',
                'integer',
                Rule::exists('tenant.valve_dimensions', 'id'),
            ],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.hsn_code' => IndianGstHelper::hsnCodeRules(),
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'items.*.unit' => ['required', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'items.*.discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_group_id' => [
                'nullable',
                'integer',
                Rule::exists('tenant.tax_groups', 'id')->whereNull('deleted_at'),
            ],
            'items.*.tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.delivery_date' => ['nullable', 'date'],
            'items.*.fulfilment_type' => [
                'required',
                Rule::in(['manufacturing', 'trading', 'outsourcing', 'service']),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach (array_values((array) $this->input('items', [])) as $index => $item) {
                    if (! is_array($item) || empty($item['valve_selection'])) {
                        continue;
                    }

                    if (empty($item['valve_model_id']) || empty($item['valve_dimension_id'])) {
                        $validator->errors()->add(
                            "items.{$index}.valve_selection",
                            'The selected valve configuration is invalid.',
                        );
                    }
                }
            },
        ];
    }
}
