<?php

namespace App\Support;

use App\Enums\SalesOrderStatus;
use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderSalesOrderReference;
use App\Models\SalesOrder;
use App\Models\SalesOrderPurchaseOrderReference;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderConversionService
{
    public function __construct(
        private SalesOrderManager $salesOrderManager,
        private PurchaseOrderManager $purchaseOrderManager,
    ) {}

    public function createSalesOrderFromPurchaseOrder(PurchaseOrder $source): SalesOrder
    {
        return DB::connection('tenant')->transaction(function () use ($source): SalesOrder {
            $purchaseOrder = PurchaseOrder::query()
                ->with('items')
                ->whereKey($source->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $existing = PurchaseOrderSalesOrderReference::query()
                ->where('purchase_order_id', $purchaseOrder->getKey())
                ->with(['salesOrder'])
                ->lockForUpdate()
                ->orderByDesc('id')
                ->get()
                ->first(fn (PurchaseOrderSalesOrderReference $reference): bool => $reference->salesOrder !== null);

            if ($existing) {
                return $existing->salesOrder;
            }

            $customer = $this->findActiveCustomer(
                $purchaseOrder->supplier_id,
                'The purchase order supplier is inactive or unavailable.',
                'supplier_id',
            );

            $salesOrder = $this->salesOrderManager->create([
                'customer_id' => $customer->getKey(),
                'customer_po_number' => $purchaseOrder->order_number,
                'project_reference' => null,
                'order_date' => $purchaseOrder->order_date->toDateString(),
                'requested_delivery_date' => $purchaseOrder->expected_delivery_date?->toDateString(),
                'notes' => $purchaseOrder->notes,
                'tax_supply_type' => $purchaseOrder->tax_supply_type,
                'place_of_supply' => $purchaseOrder->place_of_supply,
                'action' => 'draft',
                'items' => $purchaseOrder->items->map(function ($item): array {
                    return [
                        'valve_model_id' => $item->item_type === 'valve' ? $item->valve_model_id : null,
                        'valve_dimension_id' => $item->item_type === 'valve' ? $item->valve_dimension_id : null,
                        'valve_selection' => $item->item_type === 'valve'
                            ? $item->valve_model_id.':'.$item->valve_dimension_id
                            : '',
                        'description' => $item->description,
                        'hsn_code' => $item->hsn_code,
                        'quantity' => (float) $item->quantity,
                        'unit' => $item->unit,
                        'unit_price' => (float) $item->unit_price,
                        'discount_percentage' => (float) $item->discount_percentage,
                        'tax_group_id' => $item->tax_group_id,
                        'tax_percentage' => (float) $item->tax_percentage,
                        'delivery_date' => $item->delivery_date?->toDateString(),
                        'fulfilment_type' => match ($item->supply_type) {
                            'outsourcing', 'job_work' => 'outsourcing',
                            'service' => 'service',
                            default => 'trading',
                        },
                    ];
                })->all(),
            ]);

            PurchaseOrderSalesOrderReference::create([
                'purchase_order_id' => $purchaseOrder->getKey(),
                'sales_order_id' => $salesOrder->getKey(),
                'created_by_user_id' => (int) Auth::guard('web')->id(),
            ]);

            return $salesOrder;
        });
    }

    public function createPurchaseOrderFromSalesOrder(SalesOrder $source): PurchaseOrder
    {
        return DB::connection('tenant')->transaction(function () use ($source): PurchaseOrder {
            $salesOrder = SalesOrder::query()
                ->with('items')
                ->whereKey($source->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $status = SalesOrderStatus::fromValue($salesOrder->status);
            if ($status === SalesOrderStatus::Draft) {
                throw ValidationException::withMessages([
                    'sales_order' => 'A purchase order cannot be created from a draft sales order. Approve the sales order first.',
                ]);
            }

            if (! $status->canCreatePurchaseOrder()) {
                throw ValidationException::withMessages([
                    'sales_order' => "A purchase order cannot be created while the sales order is {$status->label()}.",
                ]);
            }

            $existing = SalesOrderPurchaseOrderReference::query()
                ->where('sales_order_id', $salesOrder->getKey())
                ->with(['purchaseOrder'])
                ->lockForUpdate()
                ->orderByDesc('id')
                ->get()
                ->first(fn (SalesOrderPurchaseOrderReference $reference): bool => $reference->purchaseOrder !== null);

            if ($existing) {
                return $existing->purchaseOrder;
            }

            $supplier = $this->findActiveCustomer(
                $salesOrder->customer_id,
                'The sales order customer is inactive or unavailable.',
                'customer_id',
            );

            $purchaseOrder = $this->purchaseOrderManager->create([
                'supplier_id' => $supplier->getKey(),
                'order_date' => $salesOrder->order_date->toDateString(),
                'expected_delivery_date' => $salesOrder->requested_delivery_date?->toDateString(),
                'notes' => $salesOrder->notes,
                'tax_supply_type' => $salesOrder->tax_supply_type,
                'place_of_supply' => $salesOrder->place_of_supply,
                'action' => 'draft',
                'items' => $salesOrder->items->map(function ($item): array {
                    $itemSelection = $item->valve_model_id && $item->valve_dimension_id
                        ? 'valve:'.$item->valve_model_id.':'.$item->valve_dimension_id
                        : '';

                    return [
                        'item_selection' => $itemSelection,
                        'description' => $item->description,
                        'hsn_code' => $item->hsn_code,
                        'quantity' => (float) $item->quantity,
                        'unit' => $item->unit,
                        'unit_price' => (float) $item->unit_price,
                        'discount_percentage' => (float) $item->discount_percentage,
                        'tax_group_id' => $item->tax_group_id,
                        'tax_percentage' => (float) $item->tax_percentage,
                        'delivery_date' => $item->delivery_date?->toDateString(),
                        'supply_type' => match ($item->fulfilment_type) {
                            'outsourcing' => 'outsourcing',
                            'service' => 'service',
                            default => 'purchase',
                        },
                    ];
                })->all(),
            ]);

            SalesOrderPurchaseOrderReference::create([
                'sales_order_id' => $salesOrder->getKey(),
                'purchase_order_id' => $purchaseOrder->getKey(),
                'created_by_user_id' => (int) Auth::guard('web')->id(),
            ]);

            return $purchaseOrder;
        });
    }

    private function findActiveCustomer(int $customerId, string $message, string $field): Customer
    {
        $customer = Customer::query()
            ->whereKey($customerId)
            ->where('is_active', true)
            ->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                $field => $message,
            ]);
        }

        return $customer;
    }
}
