<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\SalesOrder;
use App\Support\OrderConversionService;
use App\Support\UserActivityService;
use Illuminate\Http\RedirectResponse;

class SalesOrderToPurchaseOrderController extends Controller
{
    public function __construct(
        private OrderConversionService $conversions,
        private UserActivityService $activities,
    ) {}

    public function __invoke(int $salesOrder): RedirectResponse
    {
        $salesOrder = SalesOrder::findOrFail($salesOrder);
        $purchaseOrder = $this->conversions->createPurchaseOrderFromSalesOrder($salesOrder);

        $this->activities->addActivityForCurrentUser(
            'purchase_order',
            (int) $purchaseOrder->getKey(),
            "Purchase order {$purchaseOrder->order_number} is linked to sales order {$salesOrder->order_number}.",
        );

        $redirect = $purchaseOrder->status === 'draft'
            ? redirect()->route('tenant.purchase-orders.edit', $purchaseOrder)
            : redirect()->route('tenant.purchase-orders.show', $purchaseOrder);

        return $redirect->with('status', "Purchase order {$purchaseOrder->order_number} is ready.");
    }
}
