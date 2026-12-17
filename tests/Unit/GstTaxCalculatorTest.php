<?php

namespace Tests\Unit;

use App\Enums\TaxComponentScope;
use App\Models\TaxGroup;
use App\Models\TaxGroupComponent;
use App\Support\GstTaxCalculator;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class GstTaxCalculatorTest extends TestCase
{
    public function test_intra_state_applies_cgst_sgst_and_all_components_with_component_rounding(): void
    {
        $group = $this->makeTaxGroup('GST 18%', [
            ['id' => 1, 'name' => 'CGST', 'code' => 'CGST', 'rate' => 9.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 1],
            ['id' => 2, 'name' => 'SGST', 'code' => 'SGST', 'rate' => 9.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 2],
            ['id' => 3, 'name' => 'IGST', 'code' => 'IGST', 'rate' => 18.00, 'scope' => TaxComponentScope::InterState->value, 'sort_order' => 3],
        ]);

        $calculator = new GstTaxCalculator;
        // 100.05 * 9% = 9.0045 -> 9.00 each -> 18.00 total (not 18.01)
        $result = $calculator->calculateLine([
            'quantity' => 1,
            'unit_price' => 100.05,
            'discount_percentage' => 0,
        ], $group, 'intra_state');

        $this->assertSame(100.05, $result['taxable_amount']);
        $this->assertSame(18.0, $result['tax_percentage']);
        $this->assertSame(18.0, $result['tax_amount']);
        $this->assertSame(118.05, $result['line_total']);
        $this->assertCount(2, $result['tax_rows']);
        $this->assertSame('CGST', $result['tax_rows'][0]['component_code']);
        $this->assertSame(9.0, $result['tax_rows'][0]['tax_amount']);
        $this->assertSame('SGST', $result['tax_rows'][1]['component_code']);
        $this->assertSame(9.0, $result['tax_rows'][1]['tax_amount']);
    }

    public function test_inter_state_and_export_apply_correct_components(): void
    {
        $group = $this->makeTaxGroup('GST 28% + Cess', [
            ['id' => 1, 'name' => 'CGST', 'code' => 'CGST', 'rate' => 14.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 1],
            ['id' => 2, 'name' => 'SGST', 'code' => 'SGST', 'rate' => 14.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 2],
            ['id' => 3, 'name' => 'IGST', 'code' => 'IGST', 'rate' => 28.00, 'scope' => TaxComponentScope::InterState->value, 'sort_order' => 3],
            ['id' => 4, 'name' => 'Cess', 'code' => 'CESS', 'rate' => 1.00, 'scope' => TaxComponentScope::All->value, 'sort_order' => 4],
        ]);

        $calculator = new GstTaxCalculator;

        $inter = $calculator->calculateLine([
            'quantity' => 2,
            'unit_price' => 500,
            'discount_percentage' => 10,
        ], $group, 'inter_state');

        $this->assertSame(900.0, $inter['taxable_amount']);
        $this->assertSame(29.0, $inter['tax_percentage']);
        $this->assertSame(261.0, $inter['tax_amount']);
        $this->assertSame(1161.0, $inter['line_total']);
        $this->assertCount(2, $inter['tax_rows']);
        $this->assertSame('IGST', $inter['tax_rows'][0]['component_code']);
        $this->assertSame('CESS', $inter['tax_rows'][1]['component_code']);

        $export = $calculator->calculateLine([
            'quantity' => 2,
            'unit_price' => 500,
            'discount_percentage' => 10,
        ], $group, 'export');

        $this->assertSame(900.0, $export['taxable_amount']);
        $this->assertSame(0.0, $export['tax_percentage']);
        $this->assertSame(0.0, $export['tax_amount']);
        $this->assertSame(900.0, $export['line_total']);
        $this->assertSame([], $export['tax_rows']);
    }

    public function test_summarize_order_and_hsn_summary_aggregate_saved_rows(): void
    {
        $item1 = (object) [
            'hsn_code' => '8481',
            'quantity' => 2,
            'unit_price' => 1000,
            'discount_amount' => 0,
            'taxable_amount' => 2000,
            'tax_amount' => 360,
            'line_total' => 2360,
            'taxes' => new Collection([
                (object) ['component_name' => 'CGST', 'component_code' => 'CGST', 'rate' => 9, 'taxable_amount' => 2000, 'tax_amount' => 180, 'sort_order' => 1],
                (object) ['component_name' => 'SGST', 'component_code' => 'SGST', 'rate' => 9, 'taxable_amount' => 2000, 'tax_amount' => 180, 'sort_order' => 2],
            ]),
        ];
        $item1->relationLoaded = true;

        $itemWrapper = new class($item1)
        {
            public function __construct(private object $inner) {}

            public function __get(string $name): mixed
            {
                return $this->inner->{$name};
            }

            public function relationLoaded(string $key): bool
            {
                return $key === 'taxes';
            }
        };

        $calculator = new GstTaxCalculator;
        $summary = $calculator->summarizeOrder(new Collection([$itemWrapper]));
        $hsnSummary = $calculator->buildHsnSummary([$itemWrapper]);

        $this->assertSame(2000.0, $summary['subtotal']);
        $this->assertSame(2000.0, $summary['taxable_total']);
        $this->assertSame(360.0, $summary['tax_total']);
        $this->assertSame(2360.0, $summary['grand_total']);
        $this->assertCount(2, $summary['tax_summary']);
        $this->assertSame('CGST', $summary['tax_summary'][0]['code']);
        $this->assertSame(180.0, $summary['tax_summary'][0]['tax_amount']);

        $this->assertCount(1, $hsnSummary);
        $this->assertSame('8481', $hsnSummary[0]['hsn_code']);
        $this->assertSame(180.0, $hsnSummary[0]['cgst_amount']);
        $this->assertSame(180.0, $hsnSummary[0]['sgst_amount']);
        $this->assertSame(0.0, $hsnSummary[0]['igst_amount']);
    }

    /**
     * @param  list<array<string, mixed>>  $components
     */
    private function makeTaxGroup(string $name, array $components): TaxGroup
    {
        $group = new TaxGroup(['name' => $name]);
        $group->id = 1;

        $componentModels = new Collection(array_map(function (array $data): TaxGroupComponent {
            $component = new TaxGroupComponent($data);
            $component->id = $data['id'];

            return $component;
        }, $components));

        $group->setRelation('components', $componentModels);

        return $group;
    }
}
