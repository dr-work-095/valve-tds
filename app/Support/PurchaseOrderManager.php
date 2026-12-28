<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\TaxGroup;
use App\Models\ValveDimension;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderManager
{
    public function __construct(
        private PurchaseOrderNumberGenerator $numberGenerator,
        private GstTaxCalculator $taxCalculator,
    ) {}

    public function create(array $data): PurchaseOrder
    {
        return DB::connection('tenant')->transaction(function () use ($data): PurchaseOrder {
            $supplier = Customer::query()->findOrFail($data['supplier_id']);
            [$supplyType, $placeOfSupply] = $this->resolveTaxContext($supplier, $data);

            $purchaseOrder = PurchaseOrder::create([
                'order_number' => $this->numberGenerator->next((int) date('Y', strtotime($data['order_date']))),
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'supplier_code' => $supplier->code,
                'supplier_snapshot' => $this->supplierSnapshot($supplier),
                'order_date' => $data['order_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'status' => $data['action'] === 'approve' ? 'approved' : 'draft',
                'notes' => $data['notes'] ?? null,
                'tax_supply_type' => $supplyType,
                'place_of_supply' => $placeOfSupply,
                'created_by_user_id' => (int) Auth::guard('web')->id(),
            ]);
            $this->replaceItems($purchaseOrder, $data['items'], $supplyType);
            $this->updateTotals($purchaseOrder);

            return $purchaseOrder;
        });
    }

    public function update(PurchaseOrder $purchaseOrder, array $data): PurchaseOrder
    {
        return DB::connection('tenant')->transaction(function () use ($purchaseOrder, $data): PurchaseOrder {
            $purchaseOrder = PurchaseOrder::query()
                ->whereKey($purchaseOrder->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($purchaseOrder->status === 'draft', 403, 'Only draft purchase orders can be changed.');

            $supplier = Customer::query()->findOrFail($data['supplier_id']);
            [$supplyType, $placeOfSupply] = $this->resolveTaxContext($supplier, $data);

            $purchaseOrder->update([
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'supplier_code' => $supplier->code,
                'supplier_snapshot' => $this->supplierSnapshot($supplier),
                'order_date' => $data['order_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'status' => $data['action'] === 'approve' ? 'approved' : 'draft',
                'notes' => $data['notes'] ?? null,
                'tax_supply_type' => $supplyType,
                'place_of_supply' => $placeOfSupply,
                'updated_by_user_id' => (int) Auth::guard('web')->id(),
            ]);
            $purchaseOrder->items()->delete();
            $this->replaceItems($purchaseOrder, $data['items'], $supplyType);
            $this->updateTotals($purchaseOrder);

            return $purchaseOrder;
        });
    }

    public function delete(PurchaseOrder $purchaseOrder): string
    {
        return DB::connection('tenant')->transaction(function () use ($purchaseOrder): string {
            $purchaseOrder = PurchaseOrder::query()
                ->whereKey($purchaseOrder->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($purchaseOrder->status === 'draft', 403, 'Only draft purchase orders can be changed.');

            $orderNumber = $purchaseOrder->order_number;
            $purchaseOrder->delete();

            return $orderNumber;
        });
    }

    private function supplierSnapshot(Customer $supplier): array
    {
        return $supplier->only([
            'name',
            'code',
            'contact_name',
            'email',
            'phone',
            'gstin',
            'state_code',
            'state_name',
            'billing_address',
            'shipping_address',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: ?string}
     */
    private function resolveTaxContext(Customer $supplier, array $data): array
    {
        $companyStateCode = DB::connection('tenant')
            ->table('company_settings')
            ->where('id', 1)
            ->value('state_code');

        $supplyType = filled($data['tax_supply_type'] ?? null)
            ? (string) $data['tax_supply_type']
            : IndianGstHelper::resolveSupplyType($companyStateCode, $supplier->state_code);

        $placeOfSupply = filled($data['place_of_supply'] ?? null)
            ? (string) $data['place_of_supply']
            : IndianGstHelper::formatStateLabel($supplier->state_code, $supplier->state_name);

        return [$supplyType, $placeOfSupply];
    }

    private function replaceItems(PurchaseOrder $purchaseOrder, array $items, string $supplyType): void
    {
        $taxGroupIds = collect($items)
            ->pluck('tax_group_id')
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        $taxGroups = $taxGroupIds->isNotEmpty()
            ? TaxGroup::query()->with('components')->whereIn('id', $taxGroupIds)->get()->keyBy('id')
            : collect();

        foreach (array_values($items) as $index => $item) {
            [$itemType, $itemId, $dimensionId] = $this->resolveItem($item['item_selection'] ?? '', $index);
            $dimension = null;
            $material = null;
            $snapshot = null;
            $defaultHsn = null;

            if ($itemType === 'valve') {
                $dimension = ValveDimension::with('valveModel')->where('valve_model_id', $itemId)->findOrFail($dimensionId);
                $defaultHsn = $dimension->valveModel->hsn_code;
                $snapshot = [
                    'type' => 'valve',
                    'model_id' => $dimension->valve_model_id,
                    'model_name' => $dimension->valveModel->name,
                    'hsn_code' => $dimension->valveModel->hsn_code,
                    'dimension_id' => $dimension->id,
                    'size_dn' => $dimension->size_dn,
                    'size_inch' => $dimension->size_inch,
                    'pressure_class' => $dimension->pressure_class,
                    'end_connection' => $dimension->end_connection,
                ];
            } elseif ($itemType === 'material') {
                $material = Material::query()->where('is_active', true)->findOrFail($itemId);
                $defaultHsn = $material->hsn_code;
                $snapshot = [
                    'type' => 'material',
                    'id' => $material->id,
                    'code' => $material->code,
                    'name' => $material->name,
                    'category' => $material->category,
                    'hsn_code' => $material->hsn_code,
                ];
            }

            $taxGroup = isset($item['tax_group_id'])
                ? $taxGroups->get((int) $item['tax_group_id'])
                : null;

            $calculated = $this->taxCalculator->calculateLine($item, $taxGroup, $supplyType);
            $hsnCode = filled($item['hsn_code'] ?? null)
                ? strtoupper(trim((string) $item['hsn_code']))
                : ($defaultHsn ?: null);

            $orderItem = $purchaseOrder->items()->create([
                'line_number' => $index + 1,
                'item_type' => $itemType,
                'item_id' => $itemType ? $itemId : null,
                'valve_model_id' => $dimension?->valve_model_id,
                'valve_dimension_id' => $dimension?->id,
                'material_id' => $material?->id,
                'item_snapshot' => $snapshot,
                'description' => $item['description'],
                'hsn_code' => $hsnCode,
                'quantity' => $item['quantity'],
                'unit' => $item['unit'],
                'unit_price' => $item['unit_price'],
                'discount_percentage' => $calculated['discount_percentage'],
                'discount_amount' => $calculated['discount_amount'],
                'tax_group_id' => $calculated['tax_group_id'],
                'tax_group_name' => $calculated['tax_group_name'],
                'taxable_amount' => $calculated['taxable_amount'],
                'tax_percentage' => $calculated['tax_percentage'],
                'tax_amount' => $calculated['tax_amount'],
                'line_total' => $calculated['line_total'],
                'delivery_date' => $item['delivery_date'] ?? null,
                'supply_type' => $item['supply_type'],
            ]);

            if ($calculated['tax_rows'] !== []) {
                $orderItem->taxes()->createMany($calculated['tax_rows']);
            }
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
        $items = $purchaseOrder->items()->with('taxes')->get();
        $summary = $this->taxCalculator->summarizeOrder($items);

        $purchaseOrder->update([
            'subtotal' => $summary['subtotal'],
            'discount_total' => $summary['discount_total'],
            'taxable_total' => $summary['taxable_total'],
            'tax_total' => $summary['tax_total'],
            'tax_summary' => $summary['tax_summary'],
            'grand_total' => $summary['grand_total'],
        ]);
    }
}
