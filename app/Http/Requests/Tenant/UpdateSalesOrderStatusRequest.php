<?php

namespace App\Http\Requests\Tenant;

use App\Enums\SalesOrderStatus;
use App\Models\SalesOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSalesOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $salesOrderId = (int) $this->route('salesOrder');
        $salesOrder = SalesOrder::find($salesOrderId);
        $allowed = $salesOrder
            ? array_map(static fn (SalesOrderStatus $s): string => $s->value, $salesOrder->allowedNextStatuses())
            : SalesOrderStatus::values();

        return [
            'status' => ['required', 'string', Rule::in($allowed)],
            'status_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'This status transition is not allowed for the current sales order status.',
        ];
    }
}
