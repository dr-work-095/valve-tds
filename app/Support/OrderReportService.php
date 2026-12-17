<?php

namespace App\Support;

use App\Enums\PurchaseLineReceivingStatus;
use App\Enums\SalesLineFulfilmentStatus;
use App\Enums\SalesOrderStatus;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\GeneratedDatasheet;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReceipt;
use App\Models\SalesDelivery;
use App\Models\SalesOrder;
use App\Models\SalesOrderPurchaseOrderReference;
use App\Models\User;
use App\Models\ValveModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class OrderReportService
{
    /**
     * @return array<string, mixed>
     */
    public function filterOptions(): array
    {
        $tenantUid = (string) (tenancy()->tenant?->tenant_uid ?? '');

        return [
            'customers' => Customer::query()
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'is_active']),
            'valveModels' => ValveModel::query()
                ->orderBy('name')
                ->get(['id', 'name', 'valve_category', 'valve_type']),
            'materials' => Material::query()
                ->orderBy('code')
                ->get(['id', 'code', 'name', 'category']),
            'projectReferences' => SalesOrder::query()
                ->whereNotNull('project_reference')
                ->where('project_reference', '!=', '')
                ->distinct()
                ->orderBy('project_reference')
                ->pluck('project_reference'),
            'users' => $tenantUid !== ''
                ? User::on('central')
                    ->where('tenant_id', $tenantUid)
                    ->orderBy('name')
                    ->get(['id', 'name', 'role'])
                : collect(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function kpis(array $filters): array
    {
        $allSalesOrders = $this->baseSalesOrderQuery($filters, ignoreStatusFilter: true)
            ->with('items')
            ->get();
        $allPurchaseOrders = $this->basePurchaseOrderQuery($filters, ignoreStatusFilter: true)
            ->with('items')
            ->get();

        $confirmedSos = $allSalesOrders->filter(
            fn (SalesOrder $so): bool => ! in_array($so->status, [SalesOrderStatus::Draft->value, SalesOrderStatus::Cancelled->value], true)
        );
        $openConfirmedSos = $confirmedSos->filter(
            fn (SalesOrder $so): bool => in_array($so->status, SalesOrderStatus::openConfirmedValues(), true)
        );
        $fulfilledSos = $confirmedSos->filter(
            fn (SalesOrder $so): bool => in_array($so->status, SalesOrderStatus::fulfilledValues(), true)
        );
        $draftSos = $allSalesOrders->where('status', SalesOrderStatus::Draft->value);
        $cancelledSos = $allSalesOrders->where('status', SalesOrderStatus::Cancelled->value);

        $approvedPos = $allPurchaseOrders->where('status', 'approved');
        $draftPos = $allPurchaseOrders->where('status', 'draft');

        $dueSales = $this->buildDueSalesSchedule($openConfirmedSos, $filters);
        $duePurchases = $this->buildDuePurchaseSchedule($approvedPos, $filters);

        $overdueSales = $dueSales['lines']->where('is_overdue', true);
        $overduePurchases = $duePurchases['lines']->where('is_overdue', true);

        $uncoveredSos = $this->buildUncoveredSalesOrders($openConfirmedSos);

        $stageBreakdown = collect(SalesOrderStatus::cases())->map(function (SalesOrderStatus $status) use ($allSalesOrders): array {
            $matching = $allSalesOrders->where('status', $status->value);

            return [
                'key' => $status->value,
                'label' => $status->label(),
                'badge_classes' => $status->badgeClasses(),
                'stage_group' => $status->stageGroup(),
                'count' => $matching->count(),
                'value' => round((float) $matching->sum('grand_total'), 2),
            ];
        });

        return [
            'confirmed_sales_value' => round((float) $confirmedSos->sum('grand_total'), 2),
            'confirmed_sales_count' => $confirmedSos->count(),
            'open_confirmed_value' => round((float) $openConfirmedSos->sum('grand_total'), 2),
            'open_confirmed_count' => $openConfirmedSos->count(),
            'fulfilled_sales_value' => round((float) $fulfilledSos->sum('grand_total'), 2),
            'fulfilled_sales_count' => $fulfilledSos->count(),
            'draft_sales_value' => round((float) $draftSos->sum('grand_total'), 2),
            'draft_sales_count' => $draftSos->count(),
            'cancelled_sales_value' => round((float) $cancelledSos->sum('grand_total'), 2),
            'cancelled_sales_count' => $cancelledSos->count(),
            'approved_purchase_value' => round((float) $approvedPos->sum('grand_total'), 2),
            'approved_purchase_count' => $approvedPos->count(),
            'draft_purchase_value' => round((float) $draftPos->sum('grand_total'), 2),
            'draft_purchase_count' => $draftPos->count(),
            'overdue_sales_count' => $overdueSales->count(),
            'overdue_sales_value' => round((float) $overdueSales->sum('line_total'), 2),
            'overdue_purchase_count' => $overduePurchases->count(),
            'overdue_purchase_value' => round((float) $overduePurchases->sum('line_total'), 2),
            'uncovered_so_count' => $uncoveredSos->count(),
            'uncovered_so_value' => round((float) $uncoveredSos->sum('uncovered_value'), 2),
            'stage_breakdown' => $stageBreakdown,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function overviewData(array $filters): array
    {
        $salesOrders = $this->baseSalesOrderQuery($filters)
            ->with('items')
            ->get();
        $openConfirmedSos = $this->baseSalesOrderQuery($filters, ignoreStatusFilter: true)
            ->whereIn('status', SalesOrderStatus::openConfirmedValues())
            ->with('items')
            ->get();
        $approvedPos = $this->basePurchaseOrderQuery($filters, ignoreStatusFilter: true)
            ->where('status', 'approved')
            ->with('items')
            ->get();

        return [
            'kpis' => $this->kpis($filters),
            'pipeline' => $this->buildExecutionPipeline($salesOrders),
            'dueSales' => $this->buildDueSalesSchedule($openConfirmedSos, $filters),
            'duePurchases' => $this->buildDuePurchaseSchedule($approvedPos, $filters),
            'draftAging' => $this->buildDraftAging($filters),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function salesData(array $filters): array
    {
        $allSalesOrders = $this->baseSalesOrderQuery($filters, ignoreStatusFilter: true)
            ->with(['items.valveModel', 'items.taxes'])
            ->get();
        $filteredSalesOrders = $this->baseSalesOrderQuery($filters)
            ->with(['items.valveModel', 'items.taxes'])
            ->get();

        $totalConfirmedValue = max((float) $filteredSalesOrders->sum('grand_total'), 0.0);
        $userNames = $this->centralUserNames($allSalesOrders->pluck('created_by_user_id')->merge($allSalesOrders->pluck('updated_by_user_id')));

        // A4: Monthly sales order book
        $monthlyBook = $allSalesOrders
            ->groupBy(fn (SalesOrder $so): string => $so->order_date?->format('Y-m') ?? 'Unknown')
            ->sortKeys()
            ->map(function (Collection $group, string $monthKey): array {
                $drafts = $group->where('status', SalesOrderStatus::Draft->value);
                $open = $group->filter(fn (SalesOrder $so): bool => in_array($so->status, SalesOrderStatus::openConfirmedValues(), true));
                $fulfilled = $group->filter(fn (SalesOrder $so): bool => in_array($so->status, SalesOrderStatus::fulfilledValues(), true));
                $cancelled = $group->where('status', SalesOrderStatus::Cancelled->value);
                $confirmed = $group->filter(fn (SalesOrder $so): bool => ! in_array($so->status, [SalesOrderStatus::Draft->value, SalesOrderStatus::Cancelled->value], true));
                $confirmedTotal = (float) $confirmed->sum('grand_total');
                $totalNonDraft = $confirmed->count() + $cancelled->count();

                return [
                    'month_key' => $monthKey,
                    'month_label' => $monthKey !== 'Unknown' ? Carbon::createFromFormat('Y-m', $monthKey)->format('M Y') : 'Unknown',
                    'draft_count' => $drafts->count(),
                    'open_count' => $open->count(),
                    'fulfilled_count' => $fulfilled->count(),
                    'cancelled_count' => $cancelled->count(),
                    'confirmed_count' => $confirmed->count(),
                    'line_count' => $confirmed->sum(fn (SalesOrder $so): int => $so->items->count()),
                    'subtotal' => round((float) $confirmed->sum('subtotal'), 2),
                    'discount_total' => round((float) $confirmed->sum('discount_total'), 2),
                    'tax_total' => round((float) $confirmed->sum('tax_total'), 2),
                    'grand_total' => round($confirmedTotal, 2),
                    'avg_order_value' => $confirmed->count() > 0 ? round($confirmedTotal / $confirmed->count(), 2) : 0.0,
                    'conversion_rate' => $group->count() > 0 ? round(($confirmed->count() / $group->count()) * 100, 1) : 0.0,
                    'cancellation_rate' => $totalNonDraft > 0 ? round(($cancelled->count() / $totalNonDraft) * 100, 1) : 0.0,
                    'mom_growth' => null,
                ];
            })
            ->values();

        $monthlyBook = $monthlyBook->map(function (array $row, int $idx) use ($monthlyBook): array {
            if ($idx > 0) {
                $prev = $monthlyBook[$idx - 1]['grand_total'];
                $row['mom_growth'] = $prev > 0 ? round((($row['grand_total'] - $prev) / $prev) * 100, 1) : null;
            }

            return $row;
        });

        // A5: Customer-wise sales & concentration
        $customersMap = Customer::query()->get()->keyBy('id');
        $customerRows = $filteredSalesOrders
            ->groupBy('customer_id')
            ->map(function (Collection $group, int|string $customerId) use ($customersMap, $totalConfirmedValue): array {
                /** @var SalesOrder $first */
                $first = $group->first();
                $customer = $customersMap->get((int) $customerId);
                $subtotal = (float) $group->sum('subtotal');
                $discount = (float) $group->sum('discount_total');
                $tax = (float) $group->sum('tax_total');
                $grand = (float) $group->sum('grand_total');
                $lastDate = $group->max(fn (SalesOrder $so): string => $so->order_date?->toDateString() ?? '');

                return [
                    'customer_id' => (int) $customerId,
                    'customer_name' => $customer?->name ?? $first->customer_name,
                    'customer_code' => $customer?->code ?? $first->customer_code,
                    'gstin' => $customer?->gstin ?? data_get($first->customer_snapshot, 'gstin'),
                    'is_active' => $customer?->is_active ?? true,
                    'order_count' => $group->count(),
                    'subtotal' => round($subtotal, 2),
                    'discount_total' => round($discount, 2),
                    'tax_total' => round($tax, 2),
                    'grand_total' => round($grand, 2),
                    'revenue_share' => $totalConfirmedValue > 0 ? round(($grand / $totalConfirmedValue) * 100, 1) : 0.0,
                    'avg_order_value' => $group->count() > 0 ? round($grand / $group->count(), 2) : 0.0,
                    'avg_discount_pct' => $subtotal > 0 ? round(($discount / $subtotal) * 100, 1) : 0.0,
                    'last_order_date' => $lastDate !== '' ? Carbon::parse($lastDate)->format('d M Y') : '—',
                ];
            })
            ->sortByDesc('grand_total')
            ->values();

        $top5Share = round((float) $customerRows->take(5)->sum('revenue_share'), 1);
        $repeatCustomerCount = $customerRows->where('order_count', '>', 1)->count();
        $cutoff60 = now()->subDays(60)->toDateString();
        $recentCustomerIds = SalesOrder::query()
            ->where('status', '!=', SalesOrderStatus::Cancelled->value)
            ->where('order_date', '>=', $cutoff60)
            ->distinct()
            ->pluck('customer_id')
            ->all();
        $dormantCustomers = Customer::query()
            ->where('is_active', true)
            ->whereHas('salesOrders', fn (Builder $q) => $q->where('status', '!=', SalesOrderStatus::Cancelled->value))
            ->whereNotIn('id', $recentCustomerIds)
            ->withMax('salesOrders', 'order_date')
            ->orderBy('name')
            ->get()
            ->map(fn (Customer $c): array => [
                'id' => $c->getKey(),
                'name' => $c->name,
                'code' => $c->code,
                'last_order_date' => $c->sales_orders_max_order_date
                    ? Carbon::parse($c->sales_orders_max_order_date)->format('d M Y')
                    : '—',
            ]);

        // A6: Project & Customer PO Tracking
        $projectRows = $filteredSalesOrders
            ->filter(fn (SalesOrder $so): bool => filled($so->project_reference) || filled($so->customer_po_number))
            ->groupBy(fn (SalesOrder $so): string => ($so->project_reference ?: 'NO-PRJ').'|'.($so->customer_po_number ?: 'NO-PO'))
            ->map(function (Collection $group): array {
                /** @var SalesOrder $first */
                $first = $group->first();
                $types = $group->flatMap->items->pluck('fulfilment_type')->unique()->map(fn (string $t): string => Str::headline($t))->join(', ');

                return [
                    'project_reference' => $first->project_reference ?: '—',
                    'customer_po_number' => $first->customer_po_number ?: '—',
                    'customer_name' => $first->customer_name,
                    'order_count' => $group->count(),
                    'line_count' => $group->sum(fn (SalesOrder $so): int => $so->items->count()),
                    'grand_total' => round((float) $group->sum('grand_total'), 2),
                    'earliest_order_date' => $group->min('order_date')?->format('d M Y') ?? '—',
                    'latest_delivery_date' => $group->max('requested_delivery_date')?->format('d M Y') ?? '—',
                    'fulfilment_mix' => $types ?: '—',
                ];
            })
            ->sortByDesc('grand_total')
            ->values();

        // A7: Fulfilment Mix
        $filteredItems = $filteredSalesOrders->flatMap(function (SalesOrder $so) use ($filters) {
            return $so->items->filter(fn ($item): bool => $this->matchesSalesItemFilters($item, $filters))
                ->map(fn ($item): array => ['order' => $so, 'item' => $item]);
        });
        $totalItemValue = max((float) $filteredItems->sum(fn (array $row): float => (float) $row['item']->line_total), 0.0);

        $fulfilmentMix = collect(['manufacturing', 'trading', 'outsourcing', 'service'])
            ->map(function (string $type) use ($filteredItems, $totalItemValue): array {
                $matching = $filteredItems->filter(fn (array $row): bool => $row['item']->fulfilment_type === $type);
                $lineTotal = (float) $matching->sum(fn (array $row): float => (float) $row['item']->line_total);
                $netTotal = (float) $matching->sum(fn (array $row): float => (float) $row['item']->line_total - (float) $row['item']->tax_amount);

                return [
                    'fulfilment_type' => $type,
                    'label' => Str::headline($type),
                    'order_count' => $matching->pluck('order.id')->unique()->count(),
                    'line_count' => $matching->count(),
                    'total_quantity' => round((float) $matching->sum(fn (array $row): float => (float) $row['item']->quantity), 3),
                    'net_value' => round($netTotal, 2),
                    'line_total' => round($lineTotal, 2),
                    'share_pct' => $totalItemValue > 0 ? round(($lineTotal / $totalItemValue) * 100, 1) : 0.0,
                ];
            });

        // A8: Valve Model, Size, Pressure Class & End Connection Demand
        $valveDemand = $filteredItems
            ->groupBy(function (array $row): string {
                $item = $row['item'];
                if ($item->valve_model_id && $item->valve_dimension_id) {
                    return 'valve:'.$item->valve_model_id.':'.$item->valve_dimension_id.':'.$item->unit;
                }

                return 'custom:'.$item->unit;
            })
            ->map(function (Collection $group, string $key): array {
                $firstItem = $group->first()['item'];
                $snap = $firstItem->valve_snapshot ?? [];
                $isCatalog = str_starts_with($key, 'valve:');
                $qty = (float) $group->sum(fn (array $row): float => (float) $row['item']->quantity);
                $value = (float) $group->sum(fn (array $row): float => (float) $row['item']->line_total);
                $net = (float) $group->sum(fn (array $row): float => (float) $row['item']->line_total - (float) $row['item']->tax_amount);

                return [
                    'is_catalog' => $isCatalog,
                    'valve_category' => $firstItem->valveModel?->valve_category ?? ($isCatalog ? 'Catalog' : 'Custom / Service'),
                    'valve_type' => $firstItem->valveModel?->valve_type ?? '—',
                    'model_name' => $snap['model_name'] ?? $firstItem->valveModel?->name ?? 'Custom / Non-Catalog Lines',
                    'size' => trim(($snap['size_dn'] ?? '').' '.($snap['size_inch'] ?? '')) ?: '—',
                    'pressure_class' => $snap['pressure_class'] ?? '—',
                    'end_connection' => $snap['end_connection'] ?? '—',
                    'unit' => $firstItem->unit,
                    'order_count' => $group->pluck('order.id')->unique()->count(),
                    'customer_count' => $group->pluck('order.customer_id')->unique()->count(),
                    'total_quantity' => round($qty, 3),
                    'avg_unit_price' => $qty > 0 ? round($net / $qty, 2) : 0.0,
                    'line_total' => round($value, 2),
                ];
            })
            ->sortByDesc('line_total')
            ->values();

        // A9: Sales Discount & GST Tax Register + HSN Summary
        $salesTaxRegister = $this->buildTaxRegister($filteredItems);
        $salesHsnSummary = $this->buildHsnReportSummary($filteredItems);

        $highDiscountOrders = $filteredSalesOrders->filter(function (SalesOrder $so): bool {
            return (float) $so->subtotal > 0 && (((float) $so->discount_total / (float) $so->subtotal) * 100) > 10.0;
        })->map(fn (SalesOrder $so): array => [
            'id' => $so->getKey(),
            'order_number' => $so->order_number,
            'customer_name' => $so->customer_name,
            'subtotal' => (float) $so->subtotal,
            'discount_total' => (float) $so->discount_total,
            'discount_pct' => round(((float) $so->discount_total / (float) $so->subtotal) * 100, 1),
        ])->values();

        // A10: Sales Team Activity
        $salesTeam = $allSalesOrders
            ->groupBy('created_by_user_id')
            ->map(function (Collection $group, int|string $userId) use ($userNames): array {
                $confirmed = $group->filter(fn (SalesOrder $so): bool => ! in_array($so->status, [SalesOrderStatus::Draft->value, SalesOrderStatus::Cancelled->value], true));
                $drafts = $group->where('status', SalesOrderStatus::Draft->value);
                $cancelled = $group->where('status', SalesOrderStatus::Cancelled->value);

                return [
                    'user_id' => (int) $userId,
                    'user_name' => $userNames[(int) $userId] ?? 'User #'.$userId,
                    'total_created' => $group->count(),
                    'draft_count' => $drafts->count(),
                    'confirmed_count' => $confirmed->count(),
                    'cancelled_count' => $cancelled->count(),
                    'confirmed_value' => round((float) $confirmed->sum('grand_total'), 2),
                ];
            })
            ->sortByDesc('confirmed_value')
            ->values();

        return [
            'kpis' => $this->kpis($filters),
            'monthlyBook' => $monthlyBook,
            'customerRows' => $customerRows,
            'customerConcentration' => [
                'top5_share' => $top5Share,
                'repeat_customers' => $repeatCustomerCount,
                'dormant_customers' => $dormantCustomers,
            ],
            'projectRows' => $projectRows,
            'fulfilmentMix' => $fulfilmentMix,
            'valveDemand' => $valveDemand,
            'salesTaxRegister' => $salesTaxRegister,
            'salesHsnSummary' => $salesHsnSummary,
            'highDiscountOrders' => $highDiscountOrders,
            'salesTeam' => $salesTeam,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function procurementData(array $filters): array
    {
        $allPurchaseOrders = $this->basePurchaseOrderQuery($filters, ignoreStatusFilter: true)
            ->with(['items.taxes'])
            ->get();
        $filteredPurchaseOrders = $this->basePurchaseOrderQuery($filters)
            ->with(['items.taxes'])
            ->get();

        $totalSpend = max((float) $filteredPurchaseOrders->sum('grand_total'), 0.0);
        $userNames = $this->centralUserNames($allPurchaseOrders->pluck('created_by_user_id'));

        // A11: Monthly Procurement Spend Summary
        $monthlySpend = $allPurchaseOrders
            ->groupBy(fn (PurchaseOrder $po): string => $po->order_date?->format('Y-m') ?? 'Unknown')
            ->sortKeys()
            ->map(function (Collection $group, string $monthKey): array {
                $approved = $group->where('status', 'approved');
                $drafts = $group->where('status', 'draft');
                $approvedTotal = (float) $approved->sum('grand_total');

                return [
                    'month_key' => $monthKey,
                    'month_label' => $monthKey !== 'Unknown' ? Carbon::createFromFormat('Y-m', $monthKey)->format('M Y') : 'Unknown',
                    'draft_count' => $drafts->count(),
                    'approved_count' => $approved->count(),
                    'line_count' => $approved->sum(fn (PurchaseOrder $po): int => $po->items->count()),
                    'subtotal' => round((float) $approved->sum('subtotal'), 2),
                    'discount_total' => round((float) $approved->sum('discount_total'), 2),
                    'tax_total' => round((float) $approved->sum('tax_total'), 2),
                    'grand_total' => round($approvedTotal, 2),
                    'avg_po_value' => $approved->count() > 0 ? round($approvedTotal / $approved->count(), 2) : 0.0,
                    'mom_growth' => null,
                ];
            })
            ->values();

        $monthlySpend = $monthlySpend->map(function (array $row, int $idx) use ($monthlySpend): array {
            if ($idx > 0) {
                $prev = $monthlySpend[$idx - 1]['grand_total'];
                $row['mom_growth'] = $prev > 0 ? round((($row['grand_total'] - $prev) / $prev) * 100, 1) : null;
            }

            return $row;
        });

        // A12: Supplier-Wise Spend & Lead-Time
        $suppliersMap = Customer::query()->get()->keyBy('id');
        $supplierRows = $filteredPurchaseOrders
            ->groupBy('supplier_id')
            ->map(function (Collection $group, int|string $supplierId) use ($suppliersMap, $totalSpend): array {
                /** @var PurchaseOrder $first */
                $first = $group->first();
                $supplier = $suppliersMap->get((int) $supplierId);
                $grand = (float) $group->sum('grand_total');
                $leadTimes = $group->filter(fn (PurchaseOrder $po): bool => $po->order_date !== null && $po->expected_delivery_date !== null)
                    ->map(fn (PurchaseOrder $po): int => (int) $po->order_date->diffInDays($po->expected_delivery_date, false));
                $lastDate = $group->max(fn (PurchaseOrder $po): string => $po->order_date?->toDateString() ?? '');

                return [
                    'supplier_id' => (int) $supplierId,
                    'supplier_name' => $supplier?->name ?? $first->supplier_name,
                    'supplier_code' => $supplier?->code ?? $first->supplier_code,
                    'gstin' => $supplier?->gstin ?? data_get($first->supplier_snapshot, 'gstin'),
                    'po_count' => $group->count(),
                    'subtotal' => round((float) $group->sum('subtotal'), 2),
                    'discount_total' => round((float) $group->sum('discount_total'), 2),
                    'tax_total' => round((float) $group->sum('tax_total'), 2),
                    'grand_total' => round($grand, 2),
                    'spend_share' => $totalSpend > 0 ? round(($grand / $totalSpend) * 100, 1) : 0.0,
                    'min_lead_days' => $leadTimes->isNotEmpty() ? $leadTimes->min() : null,
                    'avg_lead_days' => $leadTimes->isNotEmpty() ? round((float) $leadTimes->avg(), 1) : null,
                    'max_lead_days' => $leadTimes->isNotEmpty() ? $leadTimes->max() : null,
                    'last_po_date' => $lastDate !== '' ? Carbon::parse($lastDate)->format('d M Y') : '—',
                ];
            })
            ->sortByDesc('grand_total')
            ->values();

        // A13: Supply Type & Item Category Spend Breakdown
        $filteredItems = $filteredPurchaseOrders->flatMap(function (PurchaseOrder $po) use ($filters) {
            return $po->items->filter(fn ($item): bool => $this->matchesPurchaseItemFilters($item, $filters))
                ->map(fn ($item): array => ['order' => $po, 'item' => $item]);
        });
        $totalItemSpend = max((float) $filteredItems->sum(fn (array $row): float => (float) $row['item']->line_total), 0.0);

        $supplyMix = $filteredItems
            ->groupBy(fn (array $row): string => $row['item']->supply_type.'|'.($row['item']->item_type ?: 'custom'))
            ->map(function (Collection $group, string $key) use ($totalItemSpend): array {
                [$supplyType, $itemType] = explode('|', $key);
                $lineTotal = (float) $group->sum(fn (array $row): float => (float) $row['item']->line_total);

                return [
                    'supply_type' => Str::headline($supplyType),
                    'item_type' => Str::headline($itemType),
                    'po_count' => $group->pluck('order.id')->unique()->count(),
                    'line_count' => $group->count(),
                    'line_total' => round($lineTotal, 2),
                    'share_pct' => $totalItemSpend > 0 ? round(($lineTotal / $totalItemSpend) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('line_total')
            ->values();

        // A14: Material & Valve Procurement Demand + Unit Price Variance
        $materialValveDemand = $filteredItems
            ->filter(fn (array $row): bool => $row['item']->material_id !== null || ($row['item']->valve_model_id !== null && $row['item']->valve_dimension_id !== null))
            ->groupBy(function (array $row): string {
                $item = $row['item'];
                if ($item->material_id !== null) {
                    return 'material:'.$item->material_id.':'.$item->unit;
                }

                return 'valve:'.$item->valve_model_id.':'.$item->valve_dimension_id.':'.$item->unit;
            })
            ->map(function (Collection $group): array {
                $sorted = $group->sortBy(fn (array $row): string => ($row['order']->order_date?->toDateString() ?? '').'-'.$row['order']->id);
                $firstItem = $sorted->first()['item'];
                $latestItem = $sorted->last()['item'];
                $snap = $firstItem->item_snapshot ?? [];

                $label = ($snap['type'] ?? $firstItem->item_type) === 'material'
                    ? trim(($snap['code'] ?? '').' — '.($snap['name'] ?? $firstItem->description))
                    : trim(($snap['model_name'] ?? '').' / '.($snap['size_dn'] ?? '').' '.($snap['size_inch'] ?? '').' / '.($snap['pressure_class'] ?? ''));

                $qty = (float) $group->sum(fn (array $row): float => (float) $row['item']->quantity);
                $total = (float) $group->sum(fn (array $row): float => (float) $row['item']->line_total);
                $prices = $group->map(fn (array $row): float => (float) $row['item']->unit_price);

                return [
                    'item_type' => ($snap['type'] ?? $firstItem->item_type) === 'material' ? 'Material' : 'Valve',
                    'item_label' => $label !== '' ? $label : $firstItem->description,
                    'unit' => $firstItem->unit,
                    'supplier_count' => $group->pluck('order.supplier_id')->unique()->count(),
                    'po_count' => $group->pluck('order.id')->unique()->count(),
                    'total_quantity' => round($qty, 3),
                    'min_unit_price' => round((float) $prices->min(), 2),
                    'max_unit_price' => round((float) $prices->max(), 2),
                    'avg_unit_price' => round((float) $prices->avg(), 2),
                    'latest_unit_price' => round((float) $latestItem->unit_price, 2),
                    'line_total' => round($total, 2),
                ];
            })
            ->sortByDesc('line_total')
            ->values();

        // A9 (Purchase): Purchase Discount & Tax Register + HSN Summary
        $purchaseTaxRegister = $this->buildTaxRegister($filteredItems);
        $purchaseHsnSummary = $this->buildHsnReportSummary($filteredItems);

        // A10 (Purchase): Procurement Team Activity
        $procurementTeam = $allPurchaseOrders
            ->groupBy('created_by_user_id')
            ->map(function (Collection $group, int|string $userId) use ($userNames): array {
                $approved = $group->where('status', 'approved');
                $drafts = $group->where('status', 'draft');

                return [
                    'user_id' => (int) $userId,
                    'user_name' => $userNames[(int) $userId] ?? 'User #'.$userId,
                    'total_created' => $group->count(),
                    'draft_count' => $drafts->count(),
                    'approved_count' => $approved->count(),
                    'approved_value' => round((float) $approved->sum('grand_total'), 2),
                ];
            })
            ->sortByDesc('approved_value')
            ->values();

        return [
            'kpis' => $this->kpis($filters),
            'monthlySpend' => $monthlySpend,
            'supplierRows' => $supplierRows,
            'top3SpendShare' => round((float) $supplierRows->take(3)->sum('spend_share'), 1),
            'supplyMix' => $supplyMix,
            'materialValveDemand' => $materialValveDemand,
            'purchaseTaxRegister' => $purchaseTaxRegister,
            'purchaseHsnSummary' => $purchaseHsnSummary,
            'procurementTeam' => $procurementTeam,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function crossOrderData(array $filters): array
    {
        $salesOrders = $this->baseSalesOrderQuery($filters)
            ->with(['items', 'purchaseOrderReferences.purchaseOrder'])
            ->get();
        $openConfirmedSos = $this->baseSalesOrderQuery($filters, ignoreStatusFilter: true)
            ->whereIn('status', SalesOrderStatus::openConfirmedValues())
            ->with(['items', 'purchaseOrderReferences'])
            ->get();

        // A15: Linked SO <-> PO Margin & Schedule Alignment
        $linkedMargins = $salesOrders
            ->filter(fn (SalesOrder $so): bool => $so->purchaseOrderReferences->contains(fn ($ref): bool => $ref->purchaseOrder !== null))
            ->map(function (SalesOrder $so): array {
                $linkedPos = $so->purchaseOrderReferences
                    ->pluck('purchaseOrder')
                    ->filter(fn (?PurchaseOrder $po): bool => $po !== null);
                $soSubtotal = (float) $so->subtotal;
                $poSubtotal = (float) $linkedPos->sum('subtotal');
                $margin = $soSubtotal - $poSubtotal;
                $marginPct = $soSubtotal > 0 ? round(($margin / $soSubtotal) * 100, 1) : 0.0;

                $latestPoDate = $linkedPos->map(fn (PurchaseOrder $po): ?Carbon => $po->expected_delivery_date)->filter()->max();
                $scheduleStatus = 'Dates match';
                if ($so->requested_delivery_date && $latestPoDate) {
                    if ($latestPoDate->gt($so->requested_delivery_date)) {
                        $scheduleStatus = 'Late risk (purchase after customer date)';
                    } elseif ($latestPoDate->diffInDays($so->requested_delivery_date, false) < 2) {
                        $scheduleStatus = 'Very little time gap (less than 2 days)';
                    }
                } elseif (! $latestPoDate || ! $so->requested_delivery_date) {
                    $scheduleStatus = 'Date not given';
                }

                return [
                    'sales_order_id' => $so->getKey(),
                    'so_number' => $so->order_number,
                    'so_status' => $so->statusLabel(),
                    'customer_name' => $so->customer_name,
                    'order_date' => $so->order_date?->format('d M Y') ?? '—',
                    'so_requested_delivery' => $so->requested_delivery_date?->format('d M Y') ?? '—',
                    'so_subtotal' => round($soSubtotal, 2),
                    'po_numbers' => $linkedPos->pluck('order_number')->join(', '),
                    'supplier_names' => $linkedPos->pluck('supplier_name')->unique()->join(', '),
                    'po_expected_delivery' => $latestPoDate?->format('d M Y') ?? '—',
                    'po_subtotal' => round($poSubtotal, 2),
                    'estimated_margin' => round($margin, 2),
                    'estimated_margin_pct' => $marginPct,
                    'schedule_status' => $scheduleStatus,
                ];
            })
            ->values();

        // A16: Uncovered Outsourcing / Trading Sales Orders
        $uncoveredSos = $this->buildUncoveredSalesOrders($openConfirmedSos);

        // A17: Dual-Role Business Partner Summary
        $soAll = $this->baseSalesOrderQuery($filters)->get();
        $poAll = $this->basePurchaseOrderQuery($filters)->get();
        $partnerIds = $soAll->pluck('customer_id')->merge($poAll->pluck('supplier_id'))->unique()->filter()->values();
        $partners = Customer::query()
            ->whereIn('id', $partnerIds->all())
            ->orderBy('name')
            ->get()
            ->map(function (Customer $contact) use ($soAll, $poAll): array {
                $customerSos = $soAll->where('customer_id', $contact->getKey());
                $supplierPos = $poAll->where('supplier_id', $contact->getKey());
                $salesTotal = (float) $customerSos->sum('grand_total');
                $purchaseTotal = (float) $supplierPos->sum('grand_total');

                return [
                    'contact_id' => $contact->getKey(),
                    'name' => $contact->name,
                    'code' => $contact->code,
                    'is_dual_role' => $customerSos->isNotEmpty() && $supplierPos->isNotEmpty(),
                    'so_count' => $customerSos->count(),
                    'sales_total' => round($salesTotal, 2),
                    'po_count' => $supplierPos->count(),
                    'purchase_total' => round($purchaseTotal, 2),
                    'net_balance' => round($salesTotal - $purchaseTotal, 2),
                ];
            })
            ->sortByDesc(fn (array $row): float => $row['sales_total'] + $row['purchase_total'])
            ->values();

        // A18: Datasheet-to-Sales-Order Reference Correlation
        $datasheetsQuery = GeneratedDatasheet::query()
            ->where('status', 'generated')
            ->with('valveModel');
        if ($filters['valve_model_id']) {
            $datasheetsQuery->where('valve_model_id', $filters['valve_model_id']);
        }
        if ($filters['project_reference']) {
            $datasheetsQuery->where('project_reference', 'like', '%'.$filters['project_reference'].'%');
        }
        if ($filters['date_from']) {
            $datasheetsQuery->where('created_at', '>=', $filters['date_from'].' 00:00:00');
        }
        if ($filters['date_to']) {
            $datasheetsQuery->where('created_at', '<=', $filters['date_to'].' 23:59:59');
        }
        $datasheets = $datasheetsQuery->get();

        $confirmedSosForDs = $this->baseSalesOrderQuery($filters, ignoreStatusFilter: true)
            ->whereNotIn('status', [SalesOrderStatus::Draft->value, SalesOrderStatus::Cancelled->value])
            ->with('items')
            ->get();

        $datasheetCorrelation = $datasheets
            ->groupBy('valve_model_id')
            ->map(function (Collection $group, int|string $modelId) use ($confirmedSosForDs): array {
                /** @var GeneratedDatasheet $first */
                $first = $group->first();
                $dsProjects = $group->pluck('project_reference')->filter()->map(fn (string $v): string => mb_strtolower(trim($v)))->unique()->all();
                $dsClients = $group->pluck('client_name')->filter()->map(fn (string $v): string => mb_strtolower(trim($v)))->unique()->all();

                $matchingSos = $confirmedSosForDs->filter(function (SalesOrder $so) use ($modelId, $dsProjects, $dsClients): bool {
                    $hasModel = $so->items->contains(fn ($item): bool => (int) $item->valve_model_id === (int) $modelId);
                    $projMatch = $so->project_reference && in_array(mb_strtolower(trim($so->project_reference)), $dsProjects, true);
                    $clientMatch = in_array(mb_strtolower(trim($so->customer_name)), $dsClients, true);

                    return $hasModel || $projMatch || $clientMatch;
                });

                return [
                    'valve_model_id' => (int) $modelId,
                    'model_name' => $first->valveModel?->name ?? 'Model #'.$modelId,
                    'datasheet_count' => $group->count(),
                    'distinct_projects' => count($dsProjects),
                    'matched_so_count' => $matchingSos->count(),
                    'matched_so_value' => round((float) $matchingSos->sum('grand_total'), 2),
                ];
            })
            ->sortByDesc('datasheet_count')
            ->values();

        return [
            'kpis' => $this->kpis($filters),
            'linkedMargins' => $linkedMargins,
            'uncoveredSos' => $uncoveredSos,
            'partners' => $partners,
            'datasheetCorrelation' => $datasheetCorrelation,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{filename: string, headers: list<string>, rows: list<list<string|int|float>>}
     */
    public function deliveryReceivingData(array $filters): array
    {
        return [
            'kpis' => $this->kpis($filters),
            'pendingDeliveries' => $this->buildPendingDeliveries($filters),
            'pendingReceipts' => $this->buildPendingReceipts($filters),
            'onTime' => $this->buildOnTime($filters),
            'register' => $this->buildRegister($filters),
        ];
    }

    private function pendingQtySales($item): float
    {
        $st = SalesLineFulfilmentStatus::fromValue($item->fulfilment_status ?? 'pending');

        return SalesLineFulfilmentStatus::pendingQuantityFor((float) $item->quantity, (float) ($item->delivered_quantity ?? 0), $st);
    }

    private function pendingQtyPurchase($item): float
    {
        $st = PurchaseLineReceivingStatus::fromValue($item->receiving_status ?? 'pending');

        return $st === PurchaseLineReceivingStatus::Closed ? 0.0 : max(0.0, round((float) $item->quantity - (float) ($item->received_quantity ?? 0), 3));
    }

    private function agingLabel(?Carbon $due, Carbon $today): string
    {
        if (! $due) {
            return 'Date not given';
        }
        $d = (int) $today->diffInDays($due, false);
        if ($d >= 0) {
            return 'On time';
        }
        $late = -$d;
        if ($late <= 7) {
            return '1–7 days late';
        }
        if ($late <= 30) {
            return '8–30 days late';
        }
        if ($late <= 60) {
            return '31–60 days late';
        }

        return '60+ days late';
    }

    private function buildPendingDeliveries(array $filters): array
    {
        $sos = $this->baseSalesOrderQuery($filters, ignoreStatusFilter: true)
            ->whereNotIn('status', [SalesOrderStatus::Draft->value, SalesOrderStatus::Cancelled->value, SalesOrderStatus::Delivered->value])
            ->with('items')->get();
        $today = now()->startOfDay();
        $rows = collect();
        foreach ($sos as $so) {
            foreach ($so->items as $item) {
                if (! $this->matchesSalesItemFilters($item, $filters)) {
                    continue;
                }
                $pending = $this->pendingQtySales($item);
                if ($pending <= 0) {
                    continue;
                }
                $ordered = (float) $item->quantity;
                $due = $item->delivery_date ?? $so->requested_delivery_date;
                $st = SalesLineFulfilmentStatus::fromValue($item->fulfilment_status ?? 'pending');
                $rows->push([
                    'sales_order_id' => $so->getKey(), 'order_number' => $so->order_number, 'url' => route('tenant.sales-orders.show', $so),
                    'customer_name' => $so->customer_name, 'customer_po_number' => $so->customer_po_number ?: '—', 'project_reference' => $so->project_reference ?: '—',
                    'line_number' => $item->line_number, 'description' => $item->description, 'fulfilment_label' => Str::headline($item->fulfilment_type),
                    'ordered_quantity' => round($ordered, 3), 'delivered_quantity' => round((float) ($item->delivered_quantity ?? 0), 3), 'pending_quantity' => round($pending, 3),
                    'unit' => $item->unit, 'pending_ratio' => $ordered > 0 ? round($pending / $ordered, 4) : 0,
                    'pending_value' => round((float) $item->line_total * ($ordered > 0 ? $pending / $ordered : 0), 2),
                    'due_date' => $due?->format('d M Y') ?? 'Not set', 'due_sort' => $due?->toDateString() ?? '9999-12-31',
                    'overdue_days' => $due ? (int) $today->diffInDays($due, false) : null, 'aging' => $this->agingLabel($due, $today),
                    'status_key' => $st->value, 'status_label' => $st->label(), 'badge_classes' => $st->badgeClasses(),
                    'is_partial' => (float) ($item->delivered_quantity ?? 0) > 0,
                ]);
            }
        }
        $rows = $rows->sortBy('due_sort')->values();

        return ['lines' => $rows, 'total_pending_value' => round((float) $rows->sum('pending_value'), 2), 'total_pending_qty' => round((float) $rows->sum('pending_quantity'), 3),
            'unshipped_count' => $rows->where('is_partial', false)->count(), 'partial_count' => $rows->where('is_partial', true)->count(),
            'aging_buckets' => ['On time' => $rows->where('aging', 'On time')->count(), '1–7 days late' => $rows->where('aging', '1–7 days late')->count(), '8–30 days late' => $rows->where('aging', '8–30 days late')->count(), '31–60 days late' => $rows->where('aging', '31–60 days late')->count(), '60+ days late' => $rows->where('aging', '60+ days late')->count(), 'Date not given' => $rows->where('aging', 'Date not given')->count()]];
    }

    private function buildPendingReceipts(array $filters): array
    {
        $pos = $this->basePurchaseOrderQuery($filters, ignoreStatusFilter: true)->where('status', 'approved')->with('items')->get();
        $today = now()->startOfDay();
        $rows = collect();
        $totalAcc = 0.0;
        $totalRej = 0.0;
        foreach ($pos as $po) {
            foreach ($po->items as $item) {
                if (! $this->matchesPurchaseItemFilters($item, $filters)) {
                    continue;
                }
                $pending = $this->pendingQtyPurchase($item);
                if ($pending <= 0) {
                    continue;
                }
                $ordered = (float) $item->quantity;
                $due = $item->delivery_date ?? $po->expected_delivery_date;
                $st = PurchaseLineReceivingStatus::fromValue($item->receiving_status ?? 'pending');
                $totalAcc += (float) ($item->received_quantity ?? 0);
                $totalRej += (float) ($item->rejected_quantity ?? 0);
                $rows->push(['purchase_order_id' => $po->getKey(), 'order_number' => $po->order_number, 'url' => route('tenant.purchase-orders.show', $po),
                    'supplier_name' => $po->supplier_name, 'line_number' => $item->line_number, 'item_type' => Str::headline($item->item_type ?: 'custom'),
                    'description' => $item->description, 'supply_label' => Str::headline($item->supply_type),
                    'ordered_quantity' => round($ordered, 3), 'received_quantity' => round((float) ($item->received_quantity ?? 0), 3), 'rejected_quantity' => round((float) ($item->rejected_quantity ?? 0), 3),
                    'pending_quantity' => round($pending, 3), 'unit' => $item->unit,
                    'pending_value' => round((float) $item->line_total * ($ordered > 0 ? $pending / $ordered : 0), 2),
                    'due_date' => $due?->format('d M Y') ?? 'Not set', 'due_sort' => $due?->toDateString() ?? '9999-12-31',
                    'overdue_days' => $due ? (int) $today->diffInDays($due, false) : null, 'aging' => $this->agingLabel($due, $today),
                    'status_key' => $st->value, 'status_label' => $st->label(), 'badge_classes' => $st->badgeClasses(),
                    'is_partial' => (float) ($item->received_quantity ?? 0) > 0]);
            }
        }
        $rows = $rows->sortBy('due_sort')->values();
        $partialPos = $rows->where('is_partial', true)->pluck('purchase_order_id')->unique()->count();

        return ['lines' => $rows, 'total_pending_value' => round((float) $rows->sum('pending_value'), 2), 'total_pending_qty' => round((float) $rows->sum('pending_quantity'), 3),
            'partial_po_count' => $partialPos, 'rejected_rate' => ($totalAcc + $totalRej) > 0 ? round($totalRej / ($totalAcc + $totalRej) * 100, 1) : 0.0,
            'aging_buckets' => ['On time' => $rows->where('aging', 'On time')->count(), '1–7 days late' => $rows->where('aging', '1–7 days late')->count(), '8–30 days late' => $rows->where('aging', '8–30 days late')->count(), '31–60 days late' => $rows->where('aging', '31–60 days late')->count(), '60+ days late' => $rows->where('aging', '60+ days late')->count(), 'Date not given' => $rows->where('aging', 'Date not given')->count()]];
    }

    private function buildOnTime(array $filters): array
    {
        $sos = $this->baseSalesOrderQuery($filters, ignoreStatusFilter: true)->with(['items', 'deliveries.items'])->get();
        $pos = $this->basePurchaseOrderQuery($filters, ignoreStatusFilter: true)->with(['items', 'receipts.items'])->get();
        $salesRows = collect();
        $purchaseRows = collect();
        $salesLead = [];
        $purchaseLead = [];
        $salesSlip = [];
        $purchaseSlip = [];
        foreach ($sos as $so) {
            if (in_array($so->status, [SalesOrderStatus::Draft->value, SalesOrderStatus::Cancelled->value], true)) {
                continue;
            }
            foreach ($so->items as $item) {
                if (! $this->matchesSalesItemFilters($item, $filters)) {
                    continue;
                }
                $st = SalesLineFulfilmentStatus::fromValue($item->fulfilment_status ?? 'pending');
                if ($st !== SalesLineFulfilmentStatus::Delivered) {
                    continue;
                }
                $final = collect();
                foreach ($so->deliveries as $d) {
                    foreach ($d->items as $di) {
                        if ((int) $di->sales_order_item_id === (int) $item->getKey()) {
                            $final->push($d->delivery_date);
                        }
                    }
                }
                $finalDate = $final->filter()->max();
                $promised = $item->delivery_date ?? $so->requested_delivery_date;
                if (! $finalDate || ! $promised) {
                    continue;
                }
                $onTime = $finalDate->lte($promised);
                $slip = (int) $promised->diffInDays($finalDate, false);
                if (! $onTime) {
                    $salesSlip[] = $slip;
                }
                if ($so->order_date) {
                    $salesLead[] = (int) $so->order_date->diffInDays($finalDate, false);
                }
                $salesRows->push(['type' => 'Sales order', 'order_number' => $so->order_number, 'partner' => $so->customer_name, 'line_number' => $item->line_number, 'description' => $item->description, 'promised_date' => $promised->format('d M Y'), 'final_date' => $finalDate->format('d M Y'), 'on_time' => $onTime, 'days_delta' => $slip]);
            }
        }
        foreach ($pos as $po) {
            if ($po->status !== 'approved') {
                continue;
            }
            foreach ($po->items as $item) {
                if (! $this->matchesPurchaseItemFilters($item, $filters)) {
                    continue;
                }
                $st = PurchaseLineReceivingStatus::fromValue($item->receiving_status ?? 'pending');
                if ($st !== PurchaseLineReceivingStatus::Received) {
                    continue;
                }
                $final = collect();
                foreach ($po->receipts as $r) {
                    foreach ($r->items as $ri) {
                        if ((int) $ri->purchase_order_item_id === (int) $item->getKey() && (float) $ri->accepted_quantity > 0) {
                            $final->push($r->received_date);
                        }
                    }
                }
                $finalDate = $final->filter()->max();
                $promised = $item->delivery_date ?? $po->expected_delivery_date;
                if (! $finalDate || ! $promised) {
                    continue;
                }
                $onTime = $finalDate->lte($promised);
                $slip = (int) $promised->diffInDays($finalDate, false);
                if (! $onTime) {
                    $purchaseSlip[] = $slip;
                }
                if ($po->order_date) {
                    $purchaseLead[] = (int) $po->order_date->diffInDays($finalDate, false);
                }
                $purchaseRows->push(['type' => 'Purchase order', 'order_number' => $po->order_number, 'partner' => $po->supplier_name, 'line_number' => $item->line_number, 'description' => $item->description, 'promised_date' => $promised->format('d M Y'), 'final_date' => $finalDate->format('d M Y'), 'on_time' => $onTime, 'days_delta' => $slip]);
            }
        }
        $salesRows = $salesRows->sortBy('order_number')->values();
        $purchaseRows = $purchaseRows->sortBy('order_number')->values();

        return ['sales_lines' => $salesRows, 'purchase_lines' => $purchaseRows,
            'customer_otd_pct' => $salesRows->count() > 0 ? round($salesRows->where('on_time', true)->count() / $salesRows->count() * 100, 1) : null,
            'supplier_otd_pct' => $purchaseRows->count() > 0 ? round($purchaseRows->where('on_time', true)->count() / $purchaseRows->count() * 100, 1) : null,
            'customer_completed_count' => $salesRows->count(), 'supplier_completed_count' => $purchaseRows->count(),
            'avg_sales_lead_days' => $salesLead !== [] ? round(array_sum($salesLead) / count($salesLead), 1) : null,
            'avg_purchase_lead_days' => $purchaseLead !== [] ? round(array_sum($purchaseLead) / count($purchaseLead), 1) : null,
            'avg_sales_slip_days' => $salesSlip !== [] ? round(array_sum($salesSlip) / count($salesSlip), 1) : 0.0,
            'avg_purchase_slip_days' => $purchaseSlip !== [] ? round(array_sum($purchaseSlip) / count($purchaseSlip), 1) : 0.0];
    }

    private function buildRegister(array $filters): array
    {
        $deliveries = SalesDelivery::query()->with(['salesOrder', 'items.salesOrderItem'])->orderByDesc('delivery_date')->orderByDesc('id')->get()
            ->filter(fn ($d) => $this->orderMatchesFilters($d->salesOrder, $filters));
        $receipts = PurchaseReceipt::query()->with(['purchaseOrder', 'items.purchaseOrderItem'])->orderByDesc('received_date')->orderByDesc('id')->get()
            ->filter(fn ($r) => $this->orderMatchesFilters($r->purchaseOrder, $filters));
        $rows = collect();
        foreach ($deliveries as $d) {
            $qty = 0.0;
            $val = 0.0;
            foreach ($d->items as $di) {
                $qty += (float) $di->quantity;
                $oi = $di->salesOrderItem;
                if ($oi && (float) $oi->quantity > 0) {
                    $val += (float) $oi->line_total * ((float) $di->quantity / (float) $oi->quantity);
                }
            }
            $rows->push(['kind' => 'Sent to customer', 'date' => $d->delivery_date?->format('d M Y') ?? '—', 'date_sort' => $d->delivery_date?->toDateString() ?? '', 'doc_number' => $d->delivery_number, 'order_number' => $d->salesOrder?->order_number ?? '—', 'partner' => $d->salesOrder?->customer_name ?? '—', 'challan' => $d->challan_number ?? '—', 'quantity' => round($qty, 3), 'value' => round($val, 2)]);
        }
        foreach ($receipts as $r) {
            $acc = 0.0;
            $rej = 0.0;
            $val = 0.0;
            foreach ($r->items as $ri) {
                $acc += (float) $ri->accepted_quantity;
                $rej += (float) $ri->rejected_quantity;
                $oi = $ri->purchaseOrderItem;
                if ($oi && (float) $oi->quantity > 0) {
                    $val += (float) $oi->line_total * ((float) $ri->accepted_quantity / (float) $oi->quantity);
                }
            }
            $rows->push(['kind' => 'Received from supplier', 'date' => $r->received_date?->format('d M Y') ?? '—', 'date_sort' => $r->received_date?->toDateString() ?? '', 'doc_number' => $r->receipt_number, 'order_number' => $r->purchaseOrder?->order_number ?? '—', 'partner' => $r->purchaseOrder?->supplier_name ?? '—', 'challan' => $r->supplier_challan_number ?? '—', 'quantity' => round($acc, 3), 'rejected_quantity' => round($rej, 3), 'value' => round($val, 2)]);
        }
        $rows = $rows->sortByDesc('date_sort')->values();

        return ['rows' => $rows, 'sent_count' => $deliveries->count(), 'received_count' => $receipts->count(),
            'sent_value' => round((float) $rows->where('kind', 'Sent to customer')->sum('value'), 2), 'received_value' => round((float) $rows->where('kind', 'Received from supplier')->sum('value'), 2)];
    }

    private function orderMatchesFilters($order, array $filters): bool
    {
        if (! $order) {
            return false;
        }
        if (! empty($filters['customer_id'])) {
            $pid = $order->customer_id ?? $order->supplier_id ?? null;
            if ((int) $pid !== (int) $filters['customer_id']) {
                return false;
            }
        }
        if (! empty($filters['project_reference']) && stripos((string) ($order->project_reference ?? ''), $filters['project_reference']) === false) {
            return false;
        }
        if (! empty($filters['created_by_user_id']) && (int) $order->created_by_user_id !== (int) $filters['created_by_user_id']) {
            return false;
        }
        if (! empty($filters['date_from'] ?? null)) {
            $d = $filters['date_basis'] === 'delivery_date' ? ($order->requested_delivery_date ?? $order->expected_delivery_date) : $order->order_date;
            if ($d && $d->toDateString() < $filters['date_from']) {
                return false;
            }
        }
        if (! empty($filters['date_to'] ?? null)) {
            $d = $filters['date_basis'] === 'delivery_date' ? ($order->requested_delivery_date ?? $order->expected_delivery_date) : $order->order_date;
            if ($d && $d->toDateString() > $filters['date_to']) {
                return false;
            }
        }

        return true;
    }

    public function csvPayload(string $section, array $filters): array
    {
        return match ($section) {
            'execution-pipeline' => $this->csvFromCollection(
                'so-execution-pipeline.csv',
                ['Sales Order Number', 'Customer', 'Project', 'Order Date', 'Customer Delivery Date', 'Status', 'Item Types', 'Final Total', 'Days in Current Step', 'Last Updated By', 'Last Note'],
                $this->overviewData($filters)['pipeline']['orders'],
                fn (array $r): array => [$r['order_number'], $r['customer_name'], $r['project_reference'], $r['order_date'], $r['requested_delivery_date'], $r['status_label'], $r['fulfilment_mix'], $r['grand_total'], $r['days_in_status'], $r['last_actor'], $r['last_note']]
            ),
            'due-sales' => $this->csvFromCollection(
                'due-sales-schedule.csv',
                ['Sales Order Number', 'Order Date', 'Status', 'Customer', 'Customer Order Number', 'Project', 'Item No.', 'Description', 'How Item Is Made', 'Quantity', 'Unit', 'Item Total', 'Delivery Date', 'On Time?', 'Days Early / Late'],
                $this->overviewData($filters)['dueSales']['lines'],
                fn (array $r): array => [$r['order_number'], $r['order_date'], $r['status_label'], $r['customer_name'], $r['customer_po_number'], $r['project_reference'], $r['line_number'], $r['description'], $r['fulfilment_type'], $r['quantity'], $r['unit'], $r['line_total'], $r['due_date'], $r['schedule_status'], $r['days_delta']]
            ),
            'due-purchases' => $this->csvFromCollection(
                'expected-purchase-receiving.csv',
                ['Purchase Order Number', 'Order Date', 'Supplier', 'Item No.', 'Item Kind', 'Description', 'Purchase Type', 'Quantity', 'Unit', 'Item Total', 'Expected Delivery Date', 'On Time?', 'Days Early / Late'],
                $this->overviewData($filters)['duePurchases']['lines'],
                fn (array $r): array => [$r['order_number'], $r['order_date'], $r['supplier_name'], $r['line_number'], $r['item_type'], $r['description'], $r['supply_type'], $r['quantity'], $r['unit'], $r['line_total'], $r['due_date'], $r['schedule_status'], $r['days_delta']]
            ),
            'draft-aging' => $this->csvFromCollection(
                'draft-aging-report.csv',
                ['Type', 'Order Number', 'Partner', 'Order Date', 'Delivery Date', 'Final Total', 'Created By', 'Days Waiting', 'Waiting Period', 'Needs Fast Approval?'],
                $this->overviewData($filters)['draftAging']['orders'],
                fn (array $r): array => [$r['order_type'], $r['order_number'], $r['partner_name'], $r['order_date'], $r['target_delivery_date'], $r['grand_total'], $r['created_by'], $r['days_in_draft'], $r['aging_bucket'], $r['at_risk'] ? 'Yes' : 'No']
            ),
            'sales-summary' => $this->csvFromCollection(
                'sales-order-book.csv',
                ['Month', 'Draft (Not Approved)', 'Open', 'Sent / Delivered', 'Cancelled', 'Total Approved', 'Items', 'Before Discount & Tax', 'Discount', 'Tax', 'Final Total', 'Average Per Order', 'Approved %', 'Cancelled %'],
                $this->salesData($filters)['monthlyBook'],
                fn (array $r): array => [$r['month_label'], $r['draft_count'], $r['open_count'], $r['fulfilled_count'], $r['cancelled_count'], $r['confirmed_count'], $r['line_count'], $r['subtotal'], $r['discount_total'], $r['tax_total'], $r['grand_total'], $r['avg_order_value'], $r['conversion_rate'], $r['cancellation_rate']]
            ),
            'customers' => $this->csvFromCollection(
                'customer-sales-report.csv',
                ['Customer', 'Code', 'GSTIN', 'Active', 'Orders', 'Before Discount & Tax', 'Discount', 'Tax', 'Final Total', 'Share of Total %', 'Average Per Order', 'Last Order'],
                $this->salesData($filters)['customerRows'],
                fn (array $r): array => [$r['customer_name'], $r['customer_code'], $r['gstin'], $r['is_active'] ? 'Active' : 'Inactive', $r['order_count'], $r['subtotal'], $r['discount_total'], $r['tax_total'], $r['grand_total'], $r['revenue_share'], $r['avg_order_value'], $r['last_order_date']]
            ),
            'projects' => $this->csvFromCollection(
                'project-po-tracking.csv',
                ['Project', 'Customer Order Number', 'Customer', 'Sales Orders', 'Items', 'Final Total', 'First Order Date', 'Last Delivery Date', 'Item Types'],
                $this->salesData($filters)['projectRows'],
                fn (array $r): array => [$r['project_reference'], $r['customer_po_number'], $r['customer_name'], $r['order_count'], $r['line_count'], $r['grand_total'], $r['earliest_order_date'], $r['latest_delivery_date'], $r['fulfilment_mix']]
            ),
            'fulfilment-mix' => $this->csvFromCollection(
                'sales-fulfilment-mix.csv',
                ['How Item Is Made', 'Orders', 'Items', 'Total Quantity', 'Value Before Discount & Tax', 'Item Total', 'Share of Total %'],
                $this->salesData($filters)['fulfilmentMix'],
                fn (array $r): array => [$r['label'], $r['order_count'], $r['line_count'], $r['total_quantity'], $r['net_value'], $r['line_total'], $r['share_pct']]
            ),
            'valve-demand' => $this->csvFromCollection(
                'valve-configuration-demand.csv',
                ['Category', 'Type', 'Model', 'Size', 'Pressure Class', 'End Connection', 'Unit', 'Orders', 'Customers', 'Quantity', 'Average Price Per Piece', 'Item Total'],
                $this->salesData($filters)['valveDemand'],
                fn (array $r): array => [$r['valve_category'], $r['valve_type'], $r['model_name'], $r['size'], $r['pressure_class'], $r['end_connection'], $r['unit'], $r['order_count'], $r['customer_count'], $r['total_quantity'], $r['avg_unit_price'], $r['line_total']]
            ),
            'sales-tax-register' => $this->csvFromCollection(
                'sales-gst-register.csv',
                ['Tax %', 'Items', 'Discount', 'Before Tax', 'CGST', 'SGST', 'IGST', 'Tax', 'Final Total'],
                $this->salesData($filters)['salesTaxRegister'],
                fn (array $r): array => [$r['tax_percentage'], $r['line_count'], $r['discount_total'], $r['taxable_value'], $r['cgst_amount'], $r['sgst_amount'], $r['igst_amount'], $r['tax_amount'], $r['line_total']]
            ),
            'sales-hsn-summary' => $this->csvFromCollection(
                'sales-hsn-summary.csv',
                ['HSN / SAC', 'Items', 'Total Quantity', 'Before Tax', 'CGST', 'SGST', 'IGST', 'Other Tax', 'Total Tax', 'Final Total'],
                $this->salesData($filters)['salesHsnSummary'],
                fn (array $r): array => [$r['hsn_code'], $r['line_count'], $r['total_quantity'], $r['taxable_value'], $r['cgst_amount'], $r['sgst_amount'], $r['igst_amount'], $r['other_tax_amount'], $r['tax_amount'], $r['line_total']]
            ),
            'sales-team' => $this->csvFromCollection(
                'sales-team-activity.csv',
                ['Team Member', 'Total Created', 'Draft (Not Approved)', 'Approved', 'Cancelled', 'Approved Sales Value'],
                $this->salesData($filters)['salesTeam'],
                fn (array $r): array => [$r['user_name'], $r['total_created'], $r['draft_count'], $r['confirmed_count'], $r['cancelled_count'], $r['confirmed_value']]
            ),
            'procurement-summary' => $this->csvFromCollection(
                'procurement-spend-summary.csv',
                ['Month', 'Draft (Not Approved)', 'Approved', 'Items', 'Before Discount & Tax', 'Discount', 'Tax', 'Final Total', 'Average Per Order'],
                $this->procurementData($filters)['monthlySpend'],
                fn (array $r): array => [$r['month_label'], $r['draft_count'], $r['approved_count'], $r['line_count'], $r['subtotal'], $r['discount_total'], $r['tax_total'], $r['grand_total'], $r['avg_po_value']]
            ),
            'suppliers' => $this->csvFromCollection(
                'supplier-spend-leadtime.csv',
                ['Supplier', 'Code', 'GSTIN', 'Purchase Orders', 'Before Discount & Tax', 'Discount', 'Tax', 'Final Total', 'Share of Total %', 'Lowest Delivery Days', 'Average Delivery Days', 'Highest Delivery Days', 'Last Order'],
                $this->procurementData($filters)['supplierRows'],
                fn (array $r): array => [$r['supplier_name'], $r['supplier_code'], $r['gstin'], $r['po_count'], $r['subtotal'], $r['discount_total'], $r['tax_total'], $r['grand_total'], $r['spend_share'], $r['min_lead_days'], $r['avg_lead_days'], $r['max_lead_days'], $r['last_po_date']]
            ),
            'supply-mix' => $this->csvFromCollection(
                'purchase-supply-mix.csv',
                ['Purchase Type', 'Item Kind', 'Purchase Orders', 'Items', 'Item Total', 'Share of Total %'],
                $this->procurementData($filters)['supplyMix'],
                fn (array $r): array => [$r['supply_type'], $r['item_type'], $r['po_count'], $r['line_count'], $r['line_total'], $r['share_pct']]
            ),
            'material-demand' => $this->csvFromCollection(
                'material-valve-price-variance.csv',
                ['Item Kind', 'Item', 'Unit', 'Suppliers', 'Purchase Orders', 'Total Quantity', 'Lowest Price', 'Average Price', 'Highest Price', 'Latest Price', 'Total Paid'],
                $this->procurementData($filters)['materialValveDemand'],
                fn (array $r): array => [$r['item_type'], $r['item_label'], $r['unit'], $r['supplier_count'], $r['po_count'], $r['total_quantity'], $r['min_unit_price'], $r['avg_unit_price'], $r['max_unit_price'], $r['latest_unit_price'], $r['line_total']]
            ),
            'purchase-tax-register' => $this->csvFromCollection(
                'purchase-gst-register.csv',
                ['Tax %', 'Items', 'Discount', 'Before Tax', 'CGST', 'SGST', 'IGST', 'Tax', 'Final Total'],
                $this->procurementData($filters)['purchaseTaxRegister'],
                fn (array $r): array => [$r['tax_percentage'], $r['line_count'], $r['discount_total'], $r['taxable_value'], $r['cgst_amount'], $r['sgst_amount'], $r['igst_amount'], $r['tax_amount'], $r['line_total']]
            ),
            'purchase-hsn-summary' => $this->csvFromCollection(
                'purchase-hsn-summary.csv',
                ['HSN / SAC', 'Items', 'Total Quantity', 'Before Tax', 'CGST', 'SGST', 'IGST', 'Other Tax', 'Total Tax', 'Final Total'],
                $this->procurementData($filters)['purchaseHsnSummary'],
                fn (array $r): array => [$r['hsn_code'], $r['line_count'], $r['total_quantity'], $r['taxable_value'], $r['cgst_amount'], $r['sgst_amount'], $r['igst_amount'], $r['other_tax_amount'], $r['tax_amount'], $r['line_total']]
            ),
            'procurement-team' => $this->csvFromCollection(
                'procurement-team-activity.csv',
                ['Team Member', 'Total Created', 'Draft (Not Approved)', 'Approved', 'Approved Purchases Value'],
                $this->procurementData($filters)['procurementTeam'],
                fn (array $r): array => [$r['user_name'], $r['total_created'], $r['draft_count'], $r['approved_count'], $r['approved_value']]
            ),
            'so-po-margin' => $this->csvFromCollection(
                'so-po-margin-alignment.csv',
                ['Sales Order Number', 'Status', 'Customer', 'Order Date', 'Customer Delivery Date', 'Sales Amount Before Tax', 'Linked Purchase Orders', 'Suppliers', 'Purchase Delivery Date', 'Purchase Amount Before Tax', 'Estimated Profit', 'Estimated Profit %', 'Dates Match?'],
                $this->crossOrderData($filters)['linkedMargins'],
                fn (array $r): array => [$r['so_number'], $r['so_status'], $r['customer_name'], $r['order_date'], $r['so_requested_delivery'], $r['so_subtotal'], $r['po_numbers'], $r['supplier_names'], $r['po_expected_delivery'], $r['po_subtotal'], $r['estimated_margin'], $r['estimated_margin_pct'], $r['schedule_status']]
            ),
            'uncovered-so' => $this->csvFromCollection(
                'uncovered-outsourcing-trading-so.csv',
                ['Sales Order Number', 'Status', 'Customer', 'Order Date', 'Customer Delivery Date', 'Items Waiting for Purchase', 'Value Without Purchase Order', 'On Hold?'],
                $this->crossOrderData($filters)['uncoveredSos'],
                fn (array $r): array => [$r['order_number'], $r['status_label'], $r['customer_name'], $r['order_date'], $r['requested_delivery_date'], $r['uncovered_line_count'], $r['uncovered_value'], $r['is_on_hold'] ? 'On Hold' : 'Active']
            ),
            'partner-ledger' => $this->csvFromCollection(
                'dual-role-partner-summary.csv',
                ['Partner', 'Code', 'Both Customer and Supplier?', 'Sales Orders', 'Total Sold', 'Purchase Orders', 'Total Bought', 'Difference (Sold − Bought)'],
                $this->crossOrderData($filters)['partners'],
                fn (array $r): array => [$r['name'], $r['code'], $r['is_dual_role'] ? 'Yes' : 'No', $r['so_count'], $r['sales_total'], $r['po_count'], $r['purchase_total'], $r['net_balance']]
            ),
            'pending-deliveries' => $this->csvFromCollection(
                'items-still-to-send.csv',
                ['Sales Order Number', 'Customer', 'Customer Order Number', 'Project', 'Item Number', 'Description', 'How Item Is Made', 'Ordered Quantity', 'Sent So Far', 'Still to Send', 'Unit', 'Value Still to Send', 'Promised Delivery Date', 'Status', 'Late Period'],
                $this->deliveryReceivingData($filters)['pendingDeliveries']['lines'],
                fn (array $r): array => [$r['order_number'], $r['customer_name'], $r['customer_po_number'], $r['project_reference'], $r['line_number'], $r['description'], $r['fulfilment_label'], $r['ordered_quantity'], $r['delivered_quantity'], $r['pending_quantity'], $r['unit'], $r['pending_value'], $r['due_date'], $r['status_label'], $r['aging']]
            ),
            'pending-receipts' => $this->csvFromCollection(
                'items-still-to-receive.csv',
                ['Purchase Order Number', 'Supplier', 'Item Number', 'Item Kind', 'Description', 'Purchase Type', 'Ordered Quantity', 'Received So Far', 'Rejected So Far', 'Still to Receive', 'Unit', 'Value Still to Receive', 'Expected Date', 'Status', 'Late Period'],
                $this->deliveryReceivingData($filters)['pendingReceipts']['lines'],
                fn (array $r): array => [$r['order_number'], $r['supplier_name'], $r['line_number'], $r['item_type'], $r['description'], $r['supply_label'], $r['ordered_quantity'], $r['received_quantity'], $r['rejected_quantity'], $r['pending_quantity'], $r['unit'], $r['pending_value'], $r['due_date'], $r['status_label'], $r['aging']]
            ),
            'on-time-delivery' => $this->csvFromCollection(
                'delivered-on-time.csv',
                ['Order Type', 'Order Number', 'Customer / Supplier', 'Item Number', 'Description', 'Promised Date', 'Final Date', 'Delivered on Time?', 'Days Early (-) / Late (+)'],
                collect([...$this->deliveryReceivingData($filters)['onTime']['sales_lines']->all(), ...$this->deliveryReceivingData($filters)['onTime']['purchase_lines']->all()]),
                fn (array $r): array => [$r['type'], $r['order_number'], $r['partner'], $r['line_number'], $r['description'], $r['promised_date'], $r['final_date'], $r['on_time'] ? 'Yes' : 'No', $r['days_delta']]
            ),
            'delivery-receipt-register' => $this->csvFromCollection(
                'sending-receiving-register.csv',
                ['Type', 'Date', 'Challan / Goods Receipt Number', 'Order Number', 'Customer / Supplier', 'Party Challan Number', 'Quantity', 'Rejected Quantity', 'Value'],
                $this->deliveryReceivingData($filters)['register']['rows'],
                fn (array $r): array => [$r['kind'], $r['date'], $r['doc_number'], $r['order_number'], $r['partner'], $r['challan'], $r['quantity'], $r['rejected_quantity'] ?? 0, $r['value']]
            ),
            default => $this->csvFromCollection(
                'datasheet-to-sales-order.csv',
                ['Valve Model', 'Generated Datasheets', 'Different Projects', 'Matching Sales Orders', 'Matching Sales Order Value'],
                $this->crossOrderData($filters)['datasheetCorrelation'],
                fn (array $r): array => [$r['model_name'], $r['datasheet_count'], $r['distinct_projects'], $r['matched_so_count'], $r['matched_so_value']]
            ),
        };
    }

    /**
     * @param  Collection<int, SalesOrder>  $salesOrders
     * @return array<string, mixed>
     */
    private function buildExecutionPipeline(Collection $salesOrders): array
    {
        $orderIds = $salesOrders->pluck('id')->all();
        $logs = $orderIds !== []
            ? ActivityLog::query()
                ->where('module', 'sales_order')
                ->whereIn('module_ref_id', $orderIds)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->groupBy('module_ref_id')
            : collect();

        $userIds = $logs->flatten(1)->pluck('user_id')->merge($salesOrders->pluck('created_by_user_id'))->unique();
        $userNames = $this->centralUserNames($userIds);
        $now = now();

        $transitionDurations = [
            'approved_to_in_production' => [],
            'in_production_to_production_completed' => [],
            'production_completed_to_ready_for_dispatch' => [],
            'ready_for_dispatch_to_dispatched' => [],
        ];
        $holdOrderIds = [];

        $orderRows = $salesOrders->map(function (SalesOrder $so) use ($logs, $userNames, $now, &$transitionDurations, &$holdOrderIds): array {
            $statusEnum = $so->statusEnum();
            $soLogs = $logs->get($so->getKey(), collect());
            $stageTimes = $this->extractStageTimestamps($so, $soLogs);

            if (isset($stageTimes['on_hold']) || $so->status === SalesOrderStatus::OnHold->value) {
                $holdOrderIds[] = $so->getKey();
            }

            $this->recordCycleDuration($transitionDurations['approved_to_in_production'], $stageTimes['approved'] ?? null, $stageTimes['in_production'] ?? null);
            $this->recordCycleDuration($transitionDurations['in_production_to_production_completed'], $stageTimes['in_production'] ?? null, $stageTimes['production_completed'] ?? null);
            $this->recordCycleDuration($transitionDurations['production_completed_to_ready_for_dispatch'], $stageTimes['production_completed'] ?? null, $stageTimes['ready_for_dispatch'] ?? null);
            $this->recordCycleDuration($transitionDurations['ready_for_dispatch_to_dispatched'], $stageTimes['ready_for_dispatch'] ?? null, $stageTimes['dispatched'] ?? null);

            $statusLogs = $soLogs->filter(fn (ActivityLog $l): bool => str_contains((string) $l->message, 'status changed from') || str_contains((string) $l->message, 'created and approved') || str_contains((string) $l->message, 'created in draft'));
            /** @var ?ActivityLog $latestStatusLog */
            $latestStatusLog = $statusLogs->last();
            $statusEnteredAt = $latestStatusLog?->created_at ?? $so->updated_at ?? $so->created_at;
            $daysInStatus = $statusEnteredAt ? (int) $statusEnteredAt->diffInDays($now) : 0;

            $note = '—';
            if ($latestStatusLog && str_contains((string) $latestStatusLog->message, ' Note: ')) {
                $note = Str::after((string) $latestStatusLog->message, ' Note: ');
            }

            return [
                'id' => $so->getKey(),
                'order_number' => $so->order_number,
                'customer_name' => $so->customer_name,
                'project_reference' => $so->project_reference ?: '—',
                'order_date' => $so->order_date?->format('d M Y') ?? '—',
                'requested_delivery_date' => $so->requested_delivery_date?->format('d M Y') ?? '—',
                'is_overdue' => $so->requested_delivery_date !== null
                    && $so->requested_delivery_date->lt($now->copy()->startOfDay())
                    && in_array($so->status, SalesOrderStatus::openConfirmedValues(), true),
                'status_key' => $statusEnum->value,
                'status_label' => $statusEnum->label(),
                'badge_classes' => $statusEnum->badgeClasses(),
                'fulfilment_mix' => $so->items->pluck('fulfilment_type')->unique()->map(fn (string $t): string => Str::headline($t))->join(', ') ?: '—',
                'grand_total' => (float) $so->grand_total,
                'days_in_status' => $daysInStatus,
                'last_actor' => $latestStatusLog ? ($userNames[$latestStatusLog->user_id] ?? 'User #'.$latestStatusLog->user_id) : ($userNames[$so->created_by_user_id] ?? '—'),
                'last_note' => $note,
            ];
        })->sortByDesc('days_in_status')->values();

        $funnel = collect(SalesOrderStatus::cases())->map(function (SalesOrderStatus $status) use ($orderRows): array {
            $matching = $orderRows->where('status_key', $status->value);

            return [
                'key' => $status->value,
                'label' => $status->label(),
                'badge_classes' => $status->badgeClasses(),
                'count' => $matching->count(),
                'value' => round((float) $matching->sum('grand_total'), 2),
                'avg_days' => $matching->isNotEmpty() ? round((float) $matching->avg('days_in_status'), 1) : 0.0,
            ];
        });

        $onHoldOrders = $orderRows->where('status_key', SalesOrderStatus::OnHold->value)->values();
        $holdBuckets = [
            '0–2 days' => $onHoldOrders->whereBetween('days_in_status', [0, 2])->count(),
            '3–7 days' => $onHoldOrders->whereBetween('days_in_status', [3, 7])->count(),
            '8–14 days' => $onHoldOrders->whereBetween('days_in_status', [8, 14])->count(),
            '15+ days' => $onHoldOrders->where('days_in_status', '>=', 15)->count(),
        ];

        $dispatchQueue = $orderRows->whereIn('status_key', [
            SalesOrderStatus::ProductionCompleted->value,
            SalesOrderStatus::UnderInspection->value,
            SalesOrderStatus::ReadyForDispatch->value,
        ])->values();

        $confirmedCount = $salesOrders->filter(
            fn (SalesOrder $so): bool => ! in_array($so->status, [SalesOrderStatus::Draft->value, SalesOrderStatus::Cancelled->value], true)
        )->count();
        $cancelledCount = $salesOrders->where('status', SalesOrderStatus::Cancelled->value)->count();
        $nonDraftCount = $confirmedCount + $cancelledCount;

        return [
            'funnel' => $funnel,
            'orders' => $orderRows,
            'on_hold_orders' => $onHoldOrders,
            'hold_buckets' => $holdBuckets,
            'dispatch_queue_count' => $dispatchQueue->count(),
            'dispatch_queue_value' => round((float) $dispatchQueue->sum('grand_total'), 2),
            'hold_rate' => $nonDraftCount > 0 ? round((count(array_unique($holdOrderIds)) / $nonDraftCount) * 100, 1) : 0.0,
            'cancellation_rate' => $nonDraftCount > 0 ? round(($cancelledCount / $nonDraftCount) * 100, 1) : 0.0,
            'cycle_times' => [
                'approved_to_in_production' => $this->averageOrNull($transitionDurations['approved_to_in_production']),
                'in_production_to_completed' => $this->averageOrNull($transitionDurations['in_production_to_production_completed']),
                'completed_to_ready' => $this->averageOrNull($transitionDurations['production_completed_to_ready_for_dispatch']),
                'ready_to_dispatched' => $this->averageOrNull($transitionDurations['ready_for_dispatch_to_dispatched']),
            ],
        ];
    }

    /**
     * @param  Collection<int, SalesOrder>  $openConfirmedSos
     * @param  array<string, mixed>  $filters
     * @return array{total_count: int, total_value: float, lines: Collection}
     */
    private function buildDueSalesSchedule(Collection $openConfirmedSos, array $filters): array
    {
        $today = now()->startOfDay();
        $lines = $openConfirmedSos->flatMap(function (SalesOrder $so) use ($filters, $today) {
            return $so->items->filter(fn ($item): bool => $this->matchesSalesItemFilters($item, $filters))
                ->map(function ($item) use ($so, $today): array {
                    $dueDate = $item->delivery_date ?? $so->requested_delivery_date;
                    [$scheduleStatus, $delta, $isOverdue] = $this->scheduleStatus($dueDate, $today);
                    $status = $so->statusEnum();

                    return [
                        'sales_order_id' => $so->getKey(),
                        'order_number' => $so->order_number,
                        'order_date' => $so->order_date?->format('d M Y') ?? '—',
                        'status_label' => $status->label(),
                        'badge_classes' => $status->badgeClasses(),
                        'customer_name' => $so->customer_name,
                        'customer_po_number' => $so->customer_po_number ?: '—',
                        'project_reference' => $so->project_reference ?: '—',
                        'line_number' => $item->line_number,
                        'description' => $item->description,
                        'fulfilment_type' => Str::headline($item->fulfilment_type),
                        'quantity' => (float) $item->quantity,
                        'unit' => $item->unit,
                        'line_total' => (float) $item->line_total,
                        'due_date' => $dueDate?->format('d M Y') ?? 'Not set',
                        'due_date_sort' => $dueDate?->toDateString() ?? '9999-12-31',
                        'schedule_status' => $scheduleStatus,
                        'is_overdue' => $isOverdue,
                        'days_delta' => $delta,
                    ];
                });
        })->sortBy('due_date_sort')->values();

        return [
            'total_count' => $lines->count(),
            'total_value' => round((float) $lines->sum('line_total'), 2),
            'lines' => $lines,
        ];
    }

    /**
     * @param  Collection<int, PurchaseOrder>  $approvedPos
     * @param  array<string, mixed>  $filters
     * @return array{total_count: int, total_value: float, lines: Collection}
     */
    private function buildDuePurchaseSchedule(Collection $approvedPos, array $filters): array
    {
        $today = now()->startOfDay();
        $lines = $approvedPos->flatMap(function (PurchaseOrder $po) use ($filters, $today) {
            return $po->items->filter(fn ($item): bool => $this->matchesPurchaseItemFilters($item, $filters))
                ->map(function ($item) use ($po, $today): array {
                    $dueDate = $item->delivery_date ?? $po->expected_delivery_date;
                    [$scheduleStatus, $delta, $isOverdue] = $this->scheduleStatus($dueDate, $today);

                    return [
                        'purchase_order_id' => $po->getKey(),
                        'order_number' => $po->order_number,
                        'order_date' => $po->order_date?->format('d M Y') ?? '—',
                        'supplier_name' => $po->supplier_name,
                        'line_number' => $item->line_number,
                        'item_type' => Str::headline($item->item_type ?: 'custom'),
                        'description' => $item->description,
                        'supply_type' => Str::headline($item->supply_type),
                        'quantity' => (float) $item->quantity,
                        'unit' => $item->unit,
                        'line_total' => (float) $item->line_total,
                        'due_date' => $dueDate?->format('d M Y') ?? 'Not set',
                        'due_date_sort' => $dueDate?->toDateString() ?? '9999-12-31',
                        'schedule_status' => $scheduleStatus,
                        'is_overdue' => $isOverdue,
                        'days_delta' => $delta,
                    ];
                });
        })->sortBy('due_date_sort')->values();

        return [
            'total_count' => $lines->count(),
            'total_value' => round((float) $lines->sum('line_total'), 2),
            'lines' => $lines,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildDraftAging(array $filters): array
    {
        $soDrafts = $this->baseSalesOrderQuery($filters, ignoreStatusFilter: true)
            ->where('status', SalesOrderStatus::Draft->value)
            ->get();
        $poDrafts = $this->basePurchaseOrderQuery($filters, ignoreStatusFilter: true)
            ->where('status', 'draft')
            ->get();

        $userNames = $this->centralUserNames($soDrafts->pluck('created_by_user_id')->merge($poDrafts->pluck('created_by_user_id')));
        $now = now();
        $riskCutoff = $now->copy()->addDays(7)->endOfDay();

        $rows = collect();
        foreach ($soDrafts as $so) {
            $days = $so->created_at ? (int) $so->created_at->diffInDays($now) : 0;
            $rows->push([
                'order_type' => 'Sales Order',
                'order_number' => $so->order_number,
                'url' => route('tenant.sales-orders.show', $so),
                'partner_name' => $so->customer_name,
                'order_date' => $so->order_date?->format('d M Y') ?? '—',
                'target_delivery_date' => $so->requested_delivery_date?->format('d M Y') ?? '—',
                'grand_total' => (float) $so->grand_total,
                'created_by' => $userNames[$so->created_by_user_id] ?? 'User #'.$so->created_by_user_id,
                'days_in_draft' => $days,
                'aging_bucket' => $this->agingBucket($days),
                'at_risk' => $so->requested_delivery_date !== null && $so->requested_delivery_date->lte($riskCutoff),
            ]);
        }

        foreach ($poDrafts as $po) {
            $days = $po->created_at ? (int) $po->created_at->diffInDays($now) : 0;
            $rows->push([
                'order_type' => 'Purchase Order',
                'order_number' => $po->order_number,
                'url' => route('tenant.purchase-orders.show', $po),
                'partner_name' => $po->supplier_name,
                'order_date' => $po->order_date?->format('d M Y') ?? '—',
                'target_delivery_date' => $po->expected_delivery_date?->format('d M Y') ?? '—',
                'grand_total' => (float) $po->grand_total,
                'created_by' => $userNames[$po->created_by_user_id] ?? 'User #'.$po->created_by_user_id,
                'days_in_draft' => $days,
                'aging_bucket' => $this->agingBucket($days),
                'at_risk' => $po->expected_delivery_date !== null && $po->expected_delivery_date->lte($riskCutoff),
            ]);
        }

        $orders = $rows->sortByDesc('days_in_draft')->values();

        // Approval turnaround (days) from ActivityLog for approved SOs
        $approvedLogs = ActivityLog::query()
            ->where('module', 'sales_order')
            ->where('message', 'like', '%status changed from Draft to Approved%')
            ->get();
        $turnaroundDays = [];
        if ($approvedLogs->isNotEmpty()) {
            $soCreatedMap = SalesOrder::query()
                ->whereIn('id', $approvedLogs->pluck('module_ref_id')->unique()->all())
                ->pluck('created_at', 'id');
            foreach ($approvedLogs as $log) {
                $createdAt = $soCreatedMap->get($log->module_ref_id);
                if ($createdAt && $log->created_at) {
                    $turnaroundDays[] = round($createdAt->diffInHours($log->created_at) / 24, 1);
                }
            }
        }

        return [
            'orders' => $orders,
            'buckets' => [
                '0–2 days' => $orders->where('aging_bucket', '0–2 days')->count(),
                '3–7 days' => $orders->where('aging_bucket', '3–7 days')->count(),
                '8–14 days' => $orders->where('aging_bucket', '8–14 days')->count(),
                '15+ days' => $orders->where('aging_bucket', '15+ days')->count(),
            ],
            'at_risk_count' => $orders->where('at_risk', true)->count(),
            'avg_approval_days' => $this->averageOrNull($turnaroundDays),
        ];
    }

    /**
     * @param  Collection<int, SalesOrder>  $openConfirmedSos
     * @return Collection<int, array<string, mixed>>
     */
    private function buildUncoveredSalesOrders(Collection $openConfirmedSos): Collection
    {
        if ($openConfirmedSos->isEmpty()) {
            return collect();
        }

        $linkedSoIds = SalesOrderPurchaseOrderReference::query()
            ->whereIn('sales_order_id', $openConfirmedSos->pluck('id')->all())
            ->whereHas('purchaseOrder')
            ->pluck('sales_order_id')
            ->unique()
            ->all();

        $now = now()->startOfDay();

        return $openConfirmedSos
            ->reject(fn (SalesOrder $so): bool => in_array($so->getKey(), $linkedSoIds, true))
            ->map(function (SalesOrder $so) use ($now): ?array {
                $externalLines = $so->items->whereIn('fulfilment_type', ['outsourcing', 'trading']);
                if ($externalLines->isEmpty()) {
                    return null;
                }
                $status = $so->statusEnum();

                return [
                    'sales_order_id' => $so->getKey(),
                    'order_number' => $so->order_number,
                    'status_label' => $status->label(),
                    'badge_classes' => $status->badgeClasses(),
                    'is_on_hold' => $status === SalesOrderStatus::OnHold,
                    'customer_name' => $so->customer_name,
                    'order_date' => $so->order_date?->format('d M Y') ?? '—',
                    'requested_delivery_date' => $so->requested_delivery_date?->format('d M Y') ?? '—',
                    'days_until_delivery' => $so->requested_delivery_date ? (int) $now->diffInDays($so->requested_delivery_date, false) : null,
                    'uncovered_line_count' => $externalLines->count(),
                    'uncovered_value' => round((float) $externalLines->sum('line_total'), 2),
                ];
            })
            ->filter()
            ->sortBy('days_until_delivery')
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseSalesOrderQuery(array $filters, bool $ignoreStatusFilter = false): Builder
    {
        $query = SalesOrder::query();

        if (! $ignoreStatusFilter) {
            $soStatus = $filters['so_status'] ?? 'confirmed';
            match ($soStatus) {
                'all' => null,
                'confirmed' => $query->whereIn('status', SalesOrderStatus::confirmedValues()),
                'open_confirmed' => $query->whereIn('status', SalesOrderStatus::openConfirmedValues()),
                'fulfilled' => $query->whereIn('status', SalesOrderStatus::fulfilledValues()),
                default => $query->where('status', $soStatus),
            };
        }

        $dateColumn = ($filters['date_basis'] ?? 'order_date') === 'delivery_date'
            ? 'requested_delivery_date'
            : 'order_date';

        if (! empty($filters['date_from'])) {
            $query->where($dateColumn, '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->where($dateColumn, '<=', $filters['date_to']);
        }
        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }
        if (! empty($filters['project_reference'])) {
            $query->where('project_reference', 'like', '%'.$filters['project_reference'].'%');
        }
        if (! empty($filters['created_by_user_id'])) {
            $query->where('created_by_user_id', $filters['created_by_user_id']);
        }
        if (! empty($filters['fulfilment_type']) || ! empty($filters['valve_model_id'])) {
            $query->whereHas('items', function (Builder $itemQuery) use ($filters): void {
                if (! empty($filters['fulfilment_type'])) {
                    $itemQuery->where('fulfilment_type', $filters['fulfilment_type']);
                }
                if (! empty($filters['valve_model_id'])) {
                    $itemQuery->where('valve_model_id', $filters['valve_model_id']);
                }
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function basePurchaseOrderQuery(array $filters, bool $ignoreStatusFilter = false): Builder
    {
        $query = PurchaseOrder::query();

        if (! $ignoreStatusFilter) {
            $poStatus = $filters['po_status'] ?? 'approved';
            if ($poStatus !== 'all') {
                $query->where('status', $poStatus);
            }
        }

        $dateColumn = ($filters['date_basis'] ?? 'order_date') === 'delivery_date'
            ? 'expected_delivery_date'
            : 'order_date';

        if (! empty($filters['date_from'])) {
            $query->where($dateColumn, '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->where($dateColumn, '<=', $filters['date_to']);
        }
        if (! empty($filters['customer_id'])) {
            $query->where('supplier_id', $filters['customer_id']);
        }
        if (! empty($filters['created_by_user_id'])) {
            $query->where('created_by_user_id', $filters['created_by_user_id']);
        }
        if (! empty($filters['supply_type']) || ! empty($filters['valve_model_id']) || ! empty($filters['material_id'])) {
            $query->whereHas('items', function (Builder $itemQuery) use ($filters): void {
                if (! empty($filters['supply_type'])) {
                    $itemQuery->where('supply_type', $filters['supply_type']);
                }
                if (! empty($filters['valve_model_id'])) {
                    $itemQuery->where('valve_model_id', $filters['valve_model_id']);
                }
                if (! empty($filters['material_id'])) {
                    $itemQuery->where('material_id', $filters['material_id']);
                }
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function matchesSalesItemFilters(object $item, array $filters): bool
    {
        if (! empty($filters['fulfilment_type']) && $item->fulfilment_type !== $filters['fulfilment_type']) {
            return false;
        }
        if (! empty($filters['valve_model_id']) && (int) $item->valve_model_id !== (int) $filters['valve_model_id']) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function matchesPurchaseItemFilters(object $item, array $filters): bool
    {
        if (! empty($filters['supply_type']) && $item->supply_type !== $filters['supply_type']) {
            return false;
        }
        if (! empty($filters['valve_model_id']) && (int) $item->valve_model_id !== (int) $filters['valve_model_id']) {
            return false;
        }
        if (! empty($filters['material_id']) && (int) $item->material_id !== (int) $filters['material_id']) {
            return false;
        }

        return true;
    }

    /**
     * @return array{0: string, 1: int|null, 2: bool}
     */
    private function scheduleStatus(?Carbon $dueDate, Carbon $today): array
    {
        if (! $dueDate) {
            return ['Date not given', null, false];
        }

        $delta = (int) $today->diffInDays($dueDate->copy()->startOfDay(), false);

        if ($delta < 0) {
            return ['Late', $delta, true];
        }

        return ['On time', $delta, false];
    }

    private function agingBucket(int $days): string
    {
        return match (true) {
            $days <= 2 => '0–2 days',
            $days <= 7 => '3–7 days',
            $days <= 14 => '8–14 days',
            default => '15+ days',
        };
    }

    /**
     * @param  Collection<int, ActivityLog>  $logs
     * @return array<string, Carbon>
     */
    private function extractStageTimestamps(SalesOrder $so, Collection $logs): array
    {
        $timestamps = [];
        $labelToKey = [];
        foreach (SalesOrderStatus::cases() as $status) {
            $labelToKey[mb_strtolower($status->label())] = $status->value;
        }

        if ($so->status === SalesOrderStatus::Approved->value && $so->created_at) {
            $timestamps['approved'] = $so->created_at;
        }

        foreach ($logs as $log) {
            $message = (string) $log->message;
            if (! $log->created_at) {
                continue;
            }
            if (str_contains($message, 'created and approved')) {
                $timestamps['approved'] ??= $log->created_at;

                continue;
            }
            if (preg_match('/status changed from .+ to ([^.]+)\./i', $message, $matches)) {
                $key = $labelToKey[mb_strtolower(trim($matches[1]))] ?? null;
                if ($key !== null && ! isset($timestamps[$key])) {
                    $timestamps[$key] = $log->created_at;
                }
            }
        }

        return $timestamps;
    }

    /**
     * @param  list<float>  $target
     */
    private function recordCycleDuration(array &$target, ?Carbon $from, ?Carbon $to): void
    {
        if ($from && $to && $to->gte($from)) {
            $target[] = round($from->diffInHours($to) / 24, 1);
        }
    }

    /**
     * @param  list<float>  $values
     */
    private function averageOrNull(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        return round(array_sum($values) / count($values), 1);
    }

    /**
     * @param  Collection<int, mixed>  $userIds
     * @return Collection<int, string>
     */
    private function centralUserNames(Collection $userIds): Collection
    {
        $ids = $userIds->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();
        if ($ids === []) {
            return collect();
        }

        return User::on('central')->whereIn('id', $ids)->pluck('name', 'id');
    }

    /**
     * @param  list<string>  $headers
     * @param  callable(array<string, mixed>): list<string|int|float|null>  $mapper
     * @return array{filename: string, headers: list<string>, rows: list<list<string|int|float>>}
     */
    private function csvFromCollection(string $filename, array $headers, Collection $collection, callable $mapper): array
    {
        $rows = $collection->map(function (array $row) use ($mapper): array {
            return array_map(function ($cell): string|int|float {
                if ($cell === null) {
                    return '';
                }
                if (is_int($cell) || is_float($cell)) {
                    return $cell;
                }
                $text = (string) $cell;
                if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$text;
                }

                return $text;
            }, $mapper($row));
        })->values()->all();

        return [
            'filename' => $filename,
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    /**
     * Group order items by tax rate and aggregate component-level GST totals from saved nested tax rows.
     *
     * @param  Collection<int, array<string, mixed>>  $filteredItems
     * @return Collection<int, array<string, mixed>>
     */
    private function buildTaxRegister(Collection $filteredItems): Collection
    {
        return $filteredItems
            ->groupBy(fn (array $row): string => number_format((float) $row['item']->tax_percentage, 2))
            ->map(function (Collection $group, string $rate): array {
                $taxable = (float) $group->sum(fn (array $row): float => (float) ($row['item']->taxable_amount > 0
                    ? $row['item']->taxable_amount
                    : ((float) $row['item']->line_total - (float) $row['item']->tax_amount)));
                $discount = (float) $group->sum(fn (array $row): float => (float) $row['item']->discount_amount);
                $tax = (float) $group->sum(fn (array $row): float => (float) $row['item']->tax_amount);
                $total = (float) $group->sum(fn (array $row): float => (float) $row['item']->line_total);
                $components = $this->sumComponentTaxes($group);

                return [
                    'tax_percentage' => (float) $rate,
                    'line_count' => $group->count(),
                    'discount_total' => round($discount, 2),
                    'taxable_value' => round($taxable, 2),
                    'cgst_amount' => $components['cgst'],
                    'sgst_amount' => $components['sgst'],
                    'igst_amount' => $components['igst'],
                    'other_tax_amount' => $components['other'],
                    'tax_amount' => round($tax, 2),
                    'line_total' => round($total, 2),
                ];
            })
            ->sortBy('tax_percentage')
            ->values();
    }

    /**
     * Group order items by HSN/SAC code and aggregate component-level GST totals.
     *
     * @param  Collection<int, array<string, mixed>>  $filteredItems
     * @return Collection<int, array<string, mixed>>
     */
    private function buildHsnReportSummary(Collection $filteredItems): Collection
    {
        return $filteredItems
            ->groupBy(fn (array $row): string => filled($row['item']->hsn_code) ? (string) $row['item']->hsn_code : '—')
            ->map(function (Collection $group, string $hsnCode): array {
                $qty = (float) $group->sum(fn (array $row): float => (float) $row['item']->quantity);
                $taxable = (float) $group->sum(fn (array $row): float => (float) ($row['item']->taxable_amount > 0
                    ? $row['item']->taxable_amount
                    : ((float) $row['item']->line_total - (float) $row['item']->tax_amount)));
                $tax = (float) $group->sum(fn (array $row): float => (float) $row['item']->tax_amount);
                $total = (float) $group->sum(fn (array $row): float => (float) $row['item']->line_total);
                $components = $this->sumComponentTaxes($group);

                return [
                    'hsn_code' => $hsnCode,
                    'line_count' => $group->count(),
                    'total_quantity' => round($qty, 3),
                    'taxable_value' => round($taxable, 2),
                    'cgst_amount' => $components['cgst'],
                    'sgst_amount' => $components['sgst'],
                    'igst_amount' => $components['igst'],
                    'other_tax_amount' => $components['other'],
                    'tax_amount' => round($tax, 2),
                    'line_total' => round($total, 2),
                ];
            })
            ->sortBy('hsn_code')
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $group
     * @return array{cgst: float, sgst: float, igst: float, other: float}
     */
    private function sumComponentTaxes(Collection $group): array
    {
        $cgst = 0.0;
        $sgst = 0.0;
        $igst = 0.0;
        $other = 0.0;

        foreach ($group as $row) {
            $item = $row['item'];
            $taxes = $item->relationLoaded('taxes') ? $item->taxes : $item->taxes()->get();

            foreach ($taxes as $tax) {
                $code = strtoupper((string) ($tax->component_code ?: $tax->component_name));
                $amount = (float) $tax->tax_amount;

                if ($code === 'CGST') {
                    $cgst += $amount;
                } elseif ($code === 'SGST' || $code === 'UTGST') {
                    $sgst += $amount;
                } elseif ($code === 'IGST') {
                    $igst += $amount;
                } else {
                    $other += $amount;
                }
            }
        }

        return [
            'cgst' => round($cgst, 2),
            'sgst' => round($sgst, 2),
            'igst' => round($igst, 2),
            'other' => round($other, 2),
        ];
    }
}
