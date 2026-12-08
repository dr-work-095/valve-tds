<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Support\OrderConversionService;
use App\Support\UserActivityService;
use Illuminate\Http\RedirectResponse;

class PurchaseOrderToSalesOrderController extends Controller
{
    public function __construct(
        private OrderConversionService $conversions,
        private UserActivityService $activities,
    ) {}

    public function __invoke(int $purchaseOrder): RedirectResponse
    {
        $purchaseOrder = PurchaseOrder::findOrFail($purchaseOrder);
        $salesOrder = $this->conversions->createSalesOrderFromPurchaseOrder($purchaseOrder);

        $this->activities->addActivityForCurrentUser(
            'sales_order',
            (int) $salesOrder->getKey(),
            "Sales order {$salesOrder->order_number} is linked to purchase order {$purchaseOrder->order_number}.",
        );

        $redirect = $salesOrder->status === 'draft'
            ? redirect()->route('tenant.sales-orders.edit', $salesOrder)
            : redirect()->route('tenant.sales-orders.show', $salesOrder);

        return $redirect->with('status', "Sales order {$salesOrder->order_number} is ready.");
    }
}
