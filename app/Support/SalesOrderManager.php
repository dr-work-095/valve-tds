<?php

namespace App\Support;

use App\Enums\SalesOrderStatus;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\TaxGroup;
use App\Models\ValveDimension;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesOrderManager
{
    public function __construct(
        private SalesOrderNumberGenerator $numberGenerator,
        private GstTaxCalculator $taxCalculator,
    ) {}

    public function create(array $data): SalesOrder
    {
        return DB::connection('tenant')->transaction(function () use ($data): SalesOrder {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            [$supplyType, $placeOfSupply] = $this->resolveTaxContext($customer, $data);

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
                'tax_supply_type' => $supplyType,
                'place_of_supply' => $placeOfSupply,
                'created_by_user_id' => (int) Auth::guard('web')->id(),
            ]);

            $this->replaceItems($salesOrder, $data['items'], $supplyType);
            $this->updateTotals($salesOrder);

            return $salesOrder;
        });
    }

    public function update(SalesOrder $salesOrder, array $data): SalesOrder
    {
        return DB::connection('tenant')->transaction(function () use ($salesOrder, $data): SalesOrder {
            $salesOrder = SalesOrder::query()
                ->whereKey($salesOrder->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($salesOrder->status === 'draft', 403, 'Only draft sales orders can be changed.');

            $customer = Customer::query()->findOrFail($data['customer_id']);
            [$supplyType, $placeOfSupply] = $this->resolveTaxContext($customer, $data);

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
                'tax_supply_type' => $supplyType,
                'place_of_supply' => $placeOfSupply,
                'status' => ($data['action'] ?? 'draft') === 'approve' ? 'approved' : 'draft',
                'updated_by_user_id' => (int) Auth::guard('web')->id(),
            ]);

            $salesOrder->items()->delete();
            $this->replaceItems($salesOrder, $data['items'], $supplyType);
            $this->updateTotals($salesOrder);

            return $salesOrder;
        });
    }

    public function delete(SalesOrder $salesOrder): string
    {
        return DB::connection('tenant')->transaction(function () use ($salesOrder): string {
            $salesOrder = SalesOrder::query()
                ->whereKey($salesOrder->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($salesOrder->status === 'draft', 403, 'Only draft sales orders can be changed.');

            $orderNumber = $salesOrder->order_number;
            $salesOrder->delete();

            return $orderNumber;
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
    private function resolveTaxContext(Customer $customer, array $data): array
    {
        $companyStateCode = DB::connection('tenant')
            ->table('company_settings')
            ->where('id', 1)
            ->value('state_code');

        $supplyType = IndianGstHelper::resolveSupplyType($companyStateCode, $customer->state_code);
        $placeOfSupply = IndianGstHelper::formatStateLabel($customer->state_code, $customer->state_name);

        return [$supplyType, $placeOfSupply];
    }

    private function replaceItems(SalesOrder $salesOrder, array $items, string $supplyType): void
    {
        $tenantDefaultTaxGroupId = TaxGroup::query()
            ->where('is_default', true)
            ->where('is_active', true)
            ->value('id');

        $taxGroupIds = collect($items)
            ->pluck('tax_group_id')
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->push($tenantDefaultTaxGroupId)
            ->filter()
            ->unique();

        $dimensionModelDefaults = ValveDimension::query()
            ->with('valveModel')
            ->whereIn(
                'id',
                collect($items)->pluck('valve_dimension_id')->filter()->map(fn (mixed $id): int => (int) $id)->unique()->values()->all(),
            )
            ->get()
            ->map(fn (ValveDimension $dimension): ?int => $dimension->valveModel?->default_tax_group_id);

        $taxGroupIds = $taxGroupIds
            ->concat($dimensionModelDefaults)
            ->filter()
            ->unique()
            ->values();

        $taxGroups = $taxGroupIds->isNotEmpty()
            ? TaxGroup::query()->with('components')->whereIn('id', $taxGroupIds)->get()->keyBy('id')
            : collect();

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
                    'hsn_code' => $dimension->valveModel->hsn_code,
                    'dimension_id' => $dimension->getKey(),
                    'size_inch' => $dimension->size_inch,
                    'size_dn' => $dimension->size_dn,
                    'pressure_class' => $dimension->pressure_class,
                    'end_connection' => $dimension->end_connection,
                ];
            }

            $taxGroup = isset($item['tax_group_id'])
                ? $taxGroups->get((int) $item['tax_group_id'])
                : null;

            if ($taxGroup === null && $dimension?->valveModel?->default_tax_group_id) {
                $taxGroup = $taxGroups->get((int) $dimension->valveModel->default_tax_group_id);
            }

            if ($taxGroup === null && $tenantDefaultTaxGroupId) {
                $taxGroup = $taxGroups->get((int) $tenantDefaultTaxGroupId);
            }

            $calculated = $this->taxCalculator->calculateLine($item, $taxGroup, $supplyType);
            $hsnCode = filled($item['hsn_code'] ?? null)
                ? strtoupper(trim((string) $item['hsn_code']))
                : ($dimension?->valveModel?->hsn_code ?: null);

            $orderItem = $salesOrder->items()->create([
                'line_number' => $index + 1,
                'valve_model_id' => $item['valve_model_id'] ?? null,
                'valve_dimension_id' => $item['valve_dimension_id'] ?? null,
                'valve_snapshot' => $valveSnapshot,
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
                'fulfilment_type' => $item['fulfilment_type'],
            ]);

            if ($calculated['tax_rows'] !== []) {
                $orderItem->taxes()->createMany($calculated['tax_rows']);
            }
        }
    }

    private function updateTotals(SalesOrder $salesOrder): void
    {
        $items = $salesOrder->items()->with('taxes')->get();
        $summary = $this->taxCalculator->summarizeOrder($items);

        $salesOrder->update([
            'subtotal' => $summary['subtotal'],
            'discount_total' => $summary['discount_total'],
            'taxable_total' => $summary['taxable_total'],
            'tax_total' => $summary['tax_total'],
            'tax_summary' => $summary['tax_summary'],
            'grand_total' => $summary['grand_total'],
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
