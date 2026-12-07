<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\ValveDimension;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderManager
{
    public function __construct(private PurchaseOrderNumberGenerator $numberGenerator) {}

    public function create(array $data): PurchaseOrder
    {
        return DB::connection('tenant')->transaction(function () use ($data): PurchaseOrder {
            $supplier = Customer::query()->findOrFail($data['supplier_id']);
            $purchaseOrder = PurchaseOrder::create([
                'order_number' => $this->numberGenerator->next((int) date('Y', strtotime($data['order_date']))),
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'supplier_code' => $supplier->code,
                'supplier_snapshot' => $supplier->only(['name', 'code', 'contact_name', 'email', 'phone', 'gstin', 'billing_address', 'shipping_address']),
                'order_date' => $data['order_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'status' => $data['action'] === 'approve' ? 'approved' : 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by_user_id' => (int) Auth::guard('web')->id(),
            ]);
            $this->replaceItems($purchaseOrder, $data['items']);
            $this->updateTotals($purchaseOrder);

            return $purchaseOrder;
        });
    }

    public function update(PurchaseOrder $purchaseOrder, array $data): PurchaseOrder
    {
        return DB::connection('tenant')->transaction(function () use ($purchaseOrder, $data): PurchaseOrder {
            $supplier = Customer::query()->findOrFail($data['supplier_id']);
            $purchaseOrder->update([
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'supplier_code' => $supplier->code,
                'supplier_snapshot' => $supplier->only(['name', 'code', 'contact_name', 'email', 'phone', 'gstin', 'billing_address', 'shipping_address']),
                'order_date' => $data['order_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'status' => $data['action'] === 'approve' ? 'approved' : 'draft',
                'notes' => $data['notes'] ?? null,
                'updated_by_user_id' => (int) Auth::guard('web')->id(),
            ]);
            $purchaseOrder->items()->delete();
            $this->replaceItems($purchaseOrder, $data['items']);
            $this->updateTotals($purchaseOrder);

            return $purchaseOrder;
        });
    }

    private function replaceItems(PurchaseOrder $purchaseOrder, array $items): void
    {
        foreach (array_values($items) as $index => $item) {
            [$itemType, $itemId, $dimensionId] = $this->resolveItem($item['item_selection'] ?? '', $index);
            $dimension = null;
            $material = null;
            $snapshot = null;

            if ($itemType === 'valve') {
                $dimension = ValveDimension::with('valveModel')->where('valve_model_id', $itemId)->findOrFail($dimensionId);
                $snapshot = [
                    'type' => 'valve',
                    'model_id' => $dimension->valve_model_id,
                    'model_name' => $dimension->valveModel->name,
                    'dimension_id' => $dimension->id,
                    'size_dn' => $dimension->size_dn,
                    'size_inch' => $dimension->size_inch,
                    'pressure_class' => $dimension->pressure_class,
                    'end_connection' => $dimension->end_connection,
                ];
            } elseif ($itemType === 'material') {
                $material = Material::query()->where('is_active', true)->findOrFail($itemId);
                $snapshot = ['type' => 'material', 'id' => $material->id, 'code' => $material->code, 'name' => $material->name, 'category' => $material->category];
            }

            $gross = round((float) $item['quantity'] * (float) $item['unit_price'], 2);
            $discount = round($gross * (float) ($item['discount_percentage'] ?? 0) / 100, 2);
            $tax = round(($gross - $discount) * (float) ($item['tax_percentage'] ?? 0) / 100, 2);
            $purchaseOrder->items()->create([
                'line_number' => $index + 1,
                'item_type' => $itemType,
                'item_id' => $itemType ? $itemId : null,
                'valve_model_id' => $dimension?->valve_model_id,
                'valve_dimension_id' => $dimension?->id,
                'material_id' => $material?->id,
                'item_snapshot' => $snapshot,
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit' => $item['unit'],
                'unit_price' => $item['unit_price'],
                'discount_percentage' => $item['discount_percentage'] ?? 0,
                'discount_amount' => $discount,
                'tax_percentage' => $item['tax_percentage'] ?? 0,
                'tax_amount' => $tax,
                'line_total' => $gross - $discount + $tax,
                'delivery_date' => $item['delivery_date'] ?? null,
                'supply_type' => $item['supply_type'],
            ]);
        }
    }

    private function resolveItem(string $selection, int $index): array
    {
        if ($selection === '') {
            return [null, null, null];
        }
        if (preg_match('/\Avalve:(\d+):(\d+)\z/', $selection, $matches)) {
            return ['valve', (int) $matches[1], (int) $matches[2]];
        }
        if (preg_match('/\Amaterial:(\d+)\z/', $selection, $matches)) {
            return ['material', (int) $matches[1], null];
        }
        throw ValidationException::withMessages(["items.{$index}.item_selection" => 'The selected item is invalid.']);
    }

    private function updateTotals(PurchaseOrder $purchaseOrder): void
    {
        $items = $purchaseOrder->items()->get();
        $subtotal = $items->sum(fn ($item): float => round((float) $item->quantity * (float) $item->unit_price, 2));
        $discount = $items->sum('discount_amount');
        $tax = $items->sum('tax_amount');
        $purchaseOrder->update([
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'tax_total' => $tax,
            'grand_total' => $subtotal - $discount + $tax,
        ]);
    }
}
