<?php

namespace App\Http\Requests\Tenant;

use App\Enums\SalesOrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'date_basis' => ['nullable', Rule::in(['order_date', 'delivery_date'])],
            'so_status' => [
                'nullable',
                'string',
                Rule::in(array_merge(
                    SalesOrderStatus::values(),
                    ['open_confirmed', 'fulfilled', 'confirmed', 'all']
                )),
            ],
            'po_status' => ['nullable', Rule::in(['approved', 'draft', 'all'])],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'fulfilment_type' => ['nullable', Rule::in(['manufacturing', 'trading', 'outsourcing', 'service'])],
            'supply_type' => ['nullable', Rule::in(['purchase', 'outsourcing', 'job_work', 'service'])],
            'valve_model_id' => ['nullable', 'integer', 'min:1'],
            'material_id' => ['nullable', 'integer', 'min:1'],
            'project_reference' => ['nullable', 'string', 'max:150'],
            'created_by_user_id' => ['nullable', 'integer', 'min:1'],
            'section' => [
                'nullable',
                Rule::in([
                    'due-sales',
                    'due-purchases',
                    'draft-aging',
                    'execution-pipeline',
                    'sales-summary',
                    'customers',
                    'projects',
                    'fulfilment-mix',
                    'valve-demand',
                    'sales-tax-register',
                    'sales-hsn-summary',
                    'sales-team',
                    'procurement-summary',
                    'suppliers',
                    'supply-mix',
                    'material-demand',
                    'purchase-tax-register',
                    'purchase-hsn-summary',
                    'procurement-team',
                    'so-po-margin',
                    'uncovered-so',
                    'partner-ledger',
                    'datasheet-conversion',
                    'pending-deliveries',
                    'pending-receipts',
                    'on-time-delivery',
                    'delivery-receipt-register',
                ]),
            ],
            'tab' => ['nullable', Rule::in(['overview', 'sales', 'procurement', 'cross-order', 'delivery-receiving'])],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'date_basis' => $validated['date_basis'] ?? 'order_date',
            'so_status' => $validated['so_status'] ?? 'confirmed',
            'po_status' => $validated['po_status'] ?? 'approved',
            'customer_id' => isset($validated['customer_id']) ? (int) $validated['customer_id'] : null,
            'fulfilment_type' => $validated['fulfilment_type'] ?? null,
            'supply_type' => $validated['supply_type'] ?? null,
            'valve_model_id' => isset($validated['valve_model_id']) ? (int) $validated['valve_model_id'] : null,
            'material_id' => isset($validated['material_id']) ? (int) $validated['material_id'] : null,
            'project_reference' => isset($validated['project_reference']) ? trim($validated['project_reference']) : null,
            'created_by_user_id' => isset($validated['created_by_user_id']) ? (int) $validated['created_by_user_id'] : null,
        ];
    }
}
