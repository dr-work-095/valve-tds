<?php

namespace App\Support;

use App\Enums\TaxComponentScope;
use App\Models\TaxGroup;
use App\Models\TaxGroupComponent;
use Illuminate\Support\Collection;

class GstTaxCalculator
{
    /**
     * Calculate line-level taxable amount, nested component taxes, and line total.
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     gross: float,
     *     discount_percentage: float,
     *     discount_amount: float,
     *     taxable_amount: float,
     *     tax_group_id: ?int,
     *     tax_group_name: ?string,
     *     tax_percentage: float,
     *     tax_amount: float,
     *     line_total: float,
     *     tax_rows: list<array<string, mixed>>,
     * }
     */
    public function calculateLine(array $input, ?TaxGroup $taxGroup, string $supplyType): array
    {
        $quantity = (float) ($input['quantity'] ?? 0);
        $unitPrice = (float) ($input['unit_price'] ?? 0);
        $discountPercentage = round((float) ($input['discount_percentage'] ?? 0), 2);

        $gross = round($quantity * $unitPrice, 2);
        $discountAmount = round($gross * $discountPercentage / 100, 2);
        $taxableAmount = round($gross - $discountAmount, 2);

        if ($taxGroup !== null) {
            $taxRows = [];
            $effectiveRate = 0.0;
            $taxAmountTotal = 0.0;

            foreach ($taxGroup->components as $index => $component) {
                /** @var TaxGroupComponent $component */
                if (! $component->appliesToSupplyType($supplyType)) {
                    continue;
                }

                $rate = round((float) $component->rate, 2);
                $componentTax = round($taxableAmount * $rate / 100, 2);
                $scopeValue = $component->scope instanceof TaxComponentScope
                    ? $component->scope->value
                    : (string) $component->scope;

                $taxRows[] = [
                    'tax_group_component_id' => $component->getKey(),
                    'component_name' => $component->name,
                    'component_code' => $component->code ?: strtoupper((string) $component->name),
                    'scope' => $scopeValue,
                    'rate' => $rate,
                    'taxable_amount' => $taxableAmount,
                    'tax_amount' => $componentTax,
                    'sort_order' => (int) ($component->sort_order ?: ($index + 1)),
                ];

                $effectiveRate += $rate;
                $taxAmountTotal += $componentTax;
            }

            $effectiveRate = round($effectiveRate, 2);
            $taxAmountTotal = round($taxAmountTotal, 2);

            return [
                'gross' => $gross,
                'discount_percentage' => $discountPercentage,
                'discount_amount' => $discountAmount,
                'taxable_amount' => $taxableAmount,
                'tax_group_id' => (int) $taxGroup->getKey(),
                'tax_group_name' => $taxGroup->name,
                'tax_percentage' => $effectiveRate,
                'tax_amount' => $taxAmountTotal,
                'line_total' => round($taxableAmount + $taxAmountTotal, 2),
                'tax_rows' => $taxRows,
            ];
        }

        // Fallback when no TaxGroup is selected (e.g., legacy flat rate or 0% tax)
        $fallbackRate = $supplyType === 'export'
            ? 0.0
            : round((float) ($input['tax_percentage'] ?? 0), 2);
        $fallbackTax = round($taxableAmount * $fallbackRate / 100, 2);

        return [
            'gross' => $gross,
            'discount_percentage' => $discountPercentage,
            'discount_amount' => $discountAmount,
            'taxable_amount' => $taxableAmount,
            'tax_group_id' => null,
            'tax_group_name' => null,
            'tax_percentage' => $fallbackRate,
            'tax_amount' => $fallbackTax,
            'line_total' => round($taxableAmount + $fallbackTax, 2),
            'tax_rows' => [],
        ];
    }

    /**
     * Aggregate order-level totals and component tax summary from saved order items.
     *
     * @param  Collection<int, mixed>  $items
     * @return array{
     *     subtotal: float,
     *     discount_total: float,
     *     taxable_total: float,
     *     tax_total: float,
     *     grand_total: float,
     *     tax_summary: list<array{name: string, code: string, rate: float, taxable_amount: float, tax_amount: float}>,
     * }
     */
    public function summarizeOrder(Collection $items): array
    {
        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxableTotal = 0.0;
        $taxTotal = 0.0;
        $summaryBuckets = [];

        foreach ($items as $item) {
            $gross = round((float) $item->quantity * (float) $item->unit_price, 2);
            $discount = round((float) $item->discount_amount, 2);
            $taxable = round((float) $item->taxable_amount, 2);
            $taxAmount = round((float) $item->tax_amount, 2);

            $subtotal += $gross;
            $discountTotal += $discount;
            $taxableTotal += $taxable;
            $taxTotal += $taxAmount;

            $taxes = $item->relationLoaded('taxes') ? $item->taxes : $item->taxes()->get();

            foreach ($taxes as $tax) {
                $code = strtoupper((string) ($tax->component_code ?: $tax->component_name));
                $rate = round((float) $tax->rate, 2);
                $bucketKey = $code.'|'.number_format($rate, 2, '.', '');

                if (! isset($summaryBuckets[$bucketKey])) {
                    $summaryBuckets[$bucketKey] = [
                        'name' => $tax->component_name,
                        'code' => $code,
                        'rate' => $rate,
                        'taxable_amount' => 0.0,
                        'tax_amount' => 0.0,
                        '_sort' => (int) $tax->sort_order,
                    ];
                }

                $summaryBuckets[$bucketKey]['taxable_amount'] = round(
                    $summaryBuckets[$bucketKey]['taxable_amount'] + (float) $tax->taxable_amount,
                    2,
                );
                $summaryBuckets[$bucketKey]['tax_amount'] = round(
                    $summaryBuckets[$bucketKey]['tax_amount'] + (float) $tax->tax_amount,
                    2,
                );
            }
        }

        uasort($summaryBuckets, static function (array $a, array $b): int {
            return [$a['_sort'], $a['rate'], $a['name']] <=> [$b['_sort'], $b['rate'], $b['name']];
        });

        $taxSummary = array_values(array_map(static function (array $bucket): array {
            unset($bucket['_sort']);

            return $bucket;
        }, $summaryBuckets));

        $subtotal = round($subtotal, 2);
        $discountTotal = round($discountTotal, 2);
        $taxableTotal = round($taxableTotal, 2);
        $taxTotal = round($taxTotal, 2);

        return [
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'taxable_total' => $taxableTotal,
            'tax_total' => $taxTotal,
            'grand_total' => round($taxableTotal + $taxTotal, 2),
            'tax_summary' => $taxSummary,
        ];
    }

    /**
     * Build an HSN/SAC-wise summary from already-saved items and their nested taxes without recalculating rates.
     *
     * @param  iterable<int, mixed>  $items
     * @return list<array{
     *     hsn_code: string,
     *     taxable_amount: float,
     *     cgst_amount: float,
     *     sgst_amount: float,
     *     igst_amount: float,
     *     other_tax_amount: float,
     *     tax_amount: float,
     * }>
     */
    public function buildHsnSummary(iterable $items): array
    {
        $groups = [];

        foreach ($items as $item) {
            $hsn = filled($item->hsn_code) ? (string) $item->hsn_code : '—';

            if (! isset($groups[$hsn])) {
                $groups[$hsn] = [
                    'hsn_code' => $hsn,
                    'taxable_amount' => 0.0,
                    'cgst_amount' => 0.0,
                    'sgst_amount' => 0.0,
                    'igst_amount' => 0.0,
                    'other_tax_amount' => 0.0,
                    'tax_amount' => 0.0,
                ];
            }

            $taxable = (float) ($item->taxable_amount > 0
                ? $item->taxable_amount
                : round((float) $item->line_total - (float) $item->tax_amount, 2));

            $groups[$hsn]['taxable_amount'] = round($groups[$hsn]['taxable_amount'] + $taxable, 2);
            $groups[$hsn]['tax_amount'] = round($groups[$hsn]['tax_amount'] + (float) $item->tax_amount, 2);

            $taxes = $item->relationLoaded('taxes') ? $item->taxes : $item->taxes()->get();
            foreach ($taxes as $tax) {
                $code = strtoupper((string) ($tax->component_code ?: $tax->component_name));
                $amount = (float) $tax->tax_amount;

                if ($code === 'CGST') {
                    $groups[$hsn]['cgst_amount'] = round($groups[$hsn]['cgst_amount'] + $amount, 2);
                } elseif ($code === 'SGST' || $code === 'UTGST') {
                    $groups[$hsn]['sgst_amount'] = round($groups[$hsn]['sgst_amount'] + $amount, 2);
                } elseif ($code === 'IGST') {
                    $groups[$hsn]['igst_amount'] = round($groups[$hsn]['igst_amount'] + $amount, 2);
                } else {
                    $groups[$hsn]['other_tax_amount'] = round($groups[$hsn]['other_tax_amount'] + $amount, 2);
                }
            }
        }

        ksort($groups);

        return array_values($groups);
    }

    public static function supplyTypeLabel(?string $supplyType): string
    {
        return match ($supplyType) {
            'inter_state' => 'Inter-state (IGST)',
            'export' => 'Export / Zero-rated',
            default => 'Intra-state (CGST + SGST)',
        };
    }
}
