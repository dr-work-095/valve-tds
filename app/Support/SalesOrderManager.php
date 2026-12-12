<?php

namespace App\Support;

use App\Enums\SalesOrderStatus;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\ValveDimension;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesOrderManager
{
    public function __construct(private SalesOrderNumberGenerator $numberGenerator) {}

    public function create(array $data): SalesOrder
    {
        return DB::connection('tenant')->transaction(function () use ($data): SalesOrder {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            $salesOrder = SalesOrder::create([
                'order_number' => $this->numberGenerator->next((int) date('Y', strtotime($data['order_date']))),
                'customer_id' => $customer->getKey(),
                'customer_name' => $customer->name,
                'customer_code' => $customer->code,
                'customer_snapshot' => $this->customerSnapshot($customer),
                'customer_po_number' => $data['customer_po_number'] ?? null,
                'project_reference' => $data['project_reference'] ?? null,
                'order_date' => $data['order_date'],
                'requested_delivery_date' => $data['requested_delivery_date'] ?? null,
                'status' => ($data['action'] ?? 'draft') === 'approve' ? 'approved' : 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by_user_id' => (int) Auth::guard('web')->id(),
            ]);

            $this->replaceItems($salesOrder, $data['items']);
            $this->updateTotals($salesOrder);

            return $salesOrder;
        });
    }

    public function update(SalesOrder $salesOrder, array $data): SalesOrder
    {
        return DB::connection('tenant')->transaction(function () use ($salesOrder, $data): SalesOrder {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            $salesOrder->update([
                'customer_id' => $customer->getKey(),
                'customer_name' => $customer->name,
                'customer_code' => $customer->code,
                'customer_snapshot' => $this->customerSnapshot($customer),
                'customer_po_number' => $data['customer_po_number'] ?? null,
                'project_reference' => $data['project_reference'] ?? null,
                'order_date' => $data['order_date'],
                'requested_delivery_date' => $data['requested_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => ($data['action'] ?? 'draft') === 'approve' ? 'approved' : 'draft',
                'updated_by_user_id' => (int) Auth::guard('web')->id(),
            ]);

            $salesOrder->items()->delete();
            $this->replaceItems($salesOrder, $data['items']);
            $this->updateTotals($salesOrder);

            return $salesOrder;
        });
    }

    private function customerSnapshot(Customer $customer): array
    {
        return $customer->only([
            'name',
            'code',
            'contact_name',
            'email',
            'phone',
            'gstin',
            'billing_address',
            'shipping_address',
        ]);
    }

    private function replaceItems(SalesOrder $salesOrder, array $items): void
    {
        foreach (array_values($items) as $index => $item) {
            $dimension = null;
            $valveSnapshot = null;

            if (isset($item['valve_dimension_id'])) {
                $dimension = ValveDimension::query()
                    ->with('valveModel')
                    ->where('valve_model_id', $item['valve_model_id'])
                    ->find($item['valve_dimension_id']);

                if (! $dimension) {
                    throw ValidationException::withMessages([
                        "items.{$index}.valve_selection" => 'The selected valve configuration is invalid.',
                    ]);
                }

                $valveSnapshot = [
                    'model_id' => $dimension->valve_model_id,
                    'model_name' => $dimension->valveModel->name,
                    'dimension_id' => $dimension->getKey(),
                    'size_inch' => $dimension->size_inch,
                    'size_dn' => $dimension->size_dn,
                    'pressure_class' => $dimension->pressure_class,
                    'end_connection' => $dimension->end_connection,
                ];
            }

            $gross = round((float) $item['quantity'] * (float) $item['unit_price'], 2);
            $discountAmount = round($gross * (float) ($item['discount_percentage'] ?? 0) / 100, 2);
            $taxable = $gross - $discountAmount;
            $taxAmount = round($taxable * (float) ($item['tax_percentage'] ?? 0) / 100, 2);

            $salesOrder->items()->create([
                'line_number' => $index + 1,
                'valve_model_id' => $item['valve_model_id'] ?? null,
                'valve_dimension_id' => $item['valve_dimension_id'] ?? null,
                'valve_snapshot' => $valveSnapshot,
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit' => $item['unit'],
                'unit_price' => $item['unit_price'],
                'discount_percentage' => $item['discount_percentage'] ?? 0,
                'discount_amount' => $discountAmount,
                'tax_percentage' => $item['tax_percentage'] ?? 0,
                'tax_amount' => $taxAmount,
                'line_total' => $taxable + $taxAmount,
                'delivery_date' => $item['delivery_date'] ?? null,
                'fulfilment_type' => $item['fulfilment_type'],
            ]);
        }
    }

    private function updateTotals(SalesOrder $salesOrder): void
    {
        $items = $salesOrder->items()->get();
        $subtotal = $items->sum(fn ($item): float => round((float) $item->quantity * (float) $item->unit_price, 2));
        $discountTotal = $items->sum('discount_amount');
        $taxTotal = $items->sum('tax_amount');

        $salesOrder->update([
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'tax_total' => $taxTotal,
            'grand_total' => $subtotal - $discountTotal + $taxTotal,
        ]);
    }

    /**
     * Transition a sales order to a valid target status inside a tenant DB lock.
     *
     * @return array{salesOrder: SalesOrder, from: SalesOrderStatus, to: SalesOrderStatus}
     */
    public function transitionStatus(SalesOrder $salesOrder, SalesOrderStatus $targetStatus): array
    {
        return DB::connection('tenant')->transaction(function () use ($salesOrder, $targetStatus): array {
            $locked = SalesOrder::query()
                ->whereKey($salesOrder->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $fromStatus = SalesOrderStatus::fromValue($locked->status);

            if (! $fromStatus->canTransitionTo($targetStatus)) {
                throw ValidationException::withMessages([
                    'status' => "Sales order cannot transition from {$fromStatus->label()} to {$targetStatus->label()}.",
                ]);
            }

            $locked->update([
                'status' => $targetStatus->value,
                'updated_by_user_id' => (int) Auth::guard('web')->id(),
            ]);

            return [
                'salesOrder' => $locked->fresh(),
                'from' => $fromStatus,
                'to' => $targetStatus,
            ];
        });
    }
}
