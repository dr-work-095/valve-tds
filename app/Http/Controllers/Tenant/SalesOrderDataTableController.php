<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\SalesOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\SalesOrderDataTableRequest;
use App\Models\Customer;
use App\Models\SalesOrder;
use Illuminate\Http\JsonResponse;

class SalesOrderDataTableController extends Controller
{
    private const COLUMNS = [
        0 => 'order_number',
        1 => 'customer_name',
        2 => 'customer_po_number',
        3 => 'order_date',
        4 => 'grand_total',
        5 => 'status',
    ];

    public function __invoke(SalesOrderDataTableRequest $request, ?int $customer = null): JsonResponse
    {
        $validated = $request->validated();
        $query = $customer === null
            ? SalesOrder::query()
            : Customer::findOrFail($customer)->salesOrders();
        $recordsTotal = (clone $query)->count();
        $statusFilter = trim((string) ($validated['status'] ?? ''));

        if ($statusFilter !== '') {
            match ($statusFilter) {
                'open_confirmed' => $query->whereIn('status', SalesOrderStatus::openConfirmedValues()),
                'fulfilled' => $query->whereIn('status', SalesOrderStatus::fulfilledValues()),
                'confirmed' => $query->whereIn('status', SalesOrderStatus::confirmedValues()),
                default => $query->where('status', $statusFilter),
            };
        }

        $search = trim((string) data_get($validated, 'search.value', ''));

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('order_number', 'like', '%'.$search.'%')
                    ->orWhere('customer_name', 'like', '%'.$search.'%')
                    ->orWhere('customer_po_number', 'like', '%'.$search.'%')
                    ->orWhere('project_reference', 'like', '%'.$search.'%');
            });
        }

        $recordsFiltered = (clone $query)->count();
        $orderColumn = self::COLUMNS[(int) data_get($validated, 'order.0.column', 3)] ?? 'order_date';
        $orderDirection = (string) data_get($validated, 'order.0.dir', 'desc');
        $salesOrders = $query->withCount('items')
            ->orderBy($orderColumn, $orderDirection)
            ->orderByDesc('id')
            ->skip((int) ($validated['start'] ?? 0))
            ->take((int) ($validated['length'] ?? 10))
            ->get();

        return response()->json([
            'draw' => (int) ($validated['draw'] ?? 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $salesOrders->map(function (SalesOrder $salesOrder): array {
                $status = $salesOrder->statusEnum();

                return [
                    'id' => $salesOrder->getKey(),
                    'order_number' => $salesOrder->order_number,
                    'customer_name' => $salesOrder->customer_name,
                    'customer_po_number' => $salesOrder->customer_po_number,
                    'order_date' => $salesOrder->order_date?->format('d M Y'),
                    'grand_total' => (float) $salesOrder->grand_total,
                    'status' => $status->label(),
                    'status_key' => $status->value,
                    'status_badge_classes' => $status->badgeClasses(),
                    'items_count' => $salesOrder->items_count,
                    'view_url' => route('tenant.sales-orders.show', $salesOrder),
                    'edit_url' => route('tenant.sales-orders.edit', $salesOrder),
                    'pdf_url' => route('tenant.sales-orders.pdf', $salesOrder),
                    'convert_to_purchase_order_url' => route('tenant.sales-orders.convert-to-purchase-order', $salesOrder),
                    'is_editable' => $status === SalesOrderStatus::Draft,
                    'can_create_purchase_order' => $status->canCreatePurchaseOrder(),
                ];
            }),
        ]);
    }
}
