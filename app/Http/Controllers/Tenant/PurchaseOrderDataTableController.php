<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\PurchaseOrderDataTableRequest;
use App\Models\Customer;
use App\Models\PurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PurchaseOrderDataTableController extends Controller
{
    private const COLUMNS = [
        0 => 'order_number', 1 => 'supplier_name', 2 => 'order_date', 3 => 'grand_total', 4 => 'status',
    ];

    public function __invoke(PurchaseOrderDataTableRequest $request, ?int $customer = null): JsonResponse
    {
        $validated = $request->validated();
        $query = $customer === null
            ? PurchaseOrder::query()
            : Customer::findOrFail($customer)->purchaseOrders();
        $total = (clone $query)->count();
        $status = trim((string) ($validated['status'] ?? ''));
        if ($status !== '') {
            $query->where('status', $status);
        }
        $search = trim((string) data_get($validated, 'search.value', ''));
        if ($search !== '') {
            $query->where(fn ($query) => $query
                ->where('order_number', 'like', '%'.$search.'%')
                ->orWhere('supplier_name', 'like', '%'.$search.'%'));
        }
        $filtered = (clone $query)->count();
        $column = self::COLUMNS[(int) data_get($validated, 'order.0.column', 2)] ?? 'order_date';
        $orders = $query->orderBy($column, (string) data_get($validated, 'order.0.dir', 'desc'))
            ->orderByDesc('id')->skip((int) ($validated['start'] ?? 0))
            ->take((int) ($validated['length'] ?? 10))->get();

        return response()->json([
            'draw' => (int) ($validated['draw'] ?? 0),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $orders->map(fn (PurchaseOrder $order): array => [
                'order_number' => $order->order_number,
                'supplier_name' => $order->supplier_name,
                'order_date' => $order->order_date?->format('d M Y'),
                'grand_total' => (float) $order->grand_total,
                'status' => Str::headline($order->status),
                'view_url' => route('tenant.purchase-orders.show', $order),
                'edit_url' => route('tenant.purchase-orders.edit', $order),
                'pdf_url' => route('tenant.purchase-orders.pdf', $order),
                'convert_to_sales_order_url' => route('tenant.purchase-orders.convert-to-sales-order', $order),
                'is_editable' => $order->status === 'draft',
            ]),
        ]);
    }
}
