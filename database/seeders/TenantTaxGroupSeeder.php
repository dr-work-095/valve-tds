<?php

namespace Database\Seeders;

use App\Enums\TaxComponentScope;
use App\Models\TaxGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TenantTaxGroupSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedIfEmpty();
    }

    /**
     * Seed standard Indian GST tax slabs when no tax groups exist yet.
     */
    public function seedIfEmpty(): int
    {
        if (TaxGroup::withTrashed()->exists()) {
            return 0;
        }

        $presets = [
            [
                'name' => 'GST 0% (Exempt / Nil)',
                'code' => 'GST_0',
                'description' => 'Zero-rated or GST-exempt supplies',
                'total_rate' => 0.00,
                'is_default' => false,
                'sort_order' => 1,
                'components' => [
                    ['name' => 'CGST', 'code' => 'CGST', 'rate' => 0.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 1],
                    ['name' => 'SGST', 'code' => 'SGST', 'rate' => 0.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 2],
                    ['name' => 'IGST', 'code' => 'IGST', 'rate' => 0.00, 'scope' => TaxComponentScope::InterState->value, 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'GST 5%',
                'code' => 'GST_5',
                'description' => 'Standard 5% GST slab (CGST 2.5% + SGST 2.5% / IGST 5%)',
                'total_rate' => 5.00,
                'is_default' => false,
                'sort_order' => 2,
                'components' => [
                    ['name' => 'CGST', 'code' => 'CGST', 'rate' => 2.50, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 1],
                    ['name' => 'SGST', 'code' => 'SGST', 'rate' => 2.50, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 2],
                    ['name' => 'IGST', 'code' => 'IGST', 'rate' => 5.00, 'scope' => TaxComponentScope::InterState->value, 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'GST 12%',
                'code' => 'GST_12',
                'description' => 'Standard 12% GST slab (CGST 6% + SGST 6% / IGST 12%)',
                'total_rate' => 12.00,
                'is_default' => false,
                'sort_order' => 3,
                'components' => [
                    ['name' => 'CGST', 'code' => 'CGST', 'rate' => 6.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 1],
                    ['name' => 'SGST', 'code' => 'SGST', 'rate' => 6.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 2],
                    ['name' => 'IGST', 'code' => 'IGST', 'rate' => 12.00, 'scope' => TaxComponentScope::InterState->value, 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'GST 18%',
                'code' => 'GST_18',
                'description' => 'Standard 18% GST slab (CGST 9% + SGST 9% / IGST 18%)',
                'total_rate' => 18.00,
                'is_default' => true,
                'sort_order' => 4,
                'components' => [
                    ['name' => 'CGST', 'code' => 'CGST', 'rate' => 9.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 1],
                    ['name' => 'SGST', 'code' => 'SGST', 'rate' => 9.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 2],
                    ['name' => 'IGST', 'code' => 'IGST', 'rate' => 18.00, 'scope' => TaxComponentScope::InterState->value, 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'GST 28%',
                'code' => 'GST_28',
                'description' => 'Standard 28% GST slab (CGST 14% + SGST 14% / IGST 28%)',
                'total_rate' => 28.00,
                'is_default' => false,
                'sort_order' => 5,
                'components' => [
                    ['name' => 'CGST', 'code' => 'CGST', 'rate' => 14.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 1],
                    ['name' => 'SGST', 'code' => 'SGST', 'rate' => 14.00, 'scope' => TaxComponentScope::IntraState->value, 'sort_order' => 2],
                    ['name' => 'IGST', 'code' => 'IGST', 'rate' => 28.00, 'scope' => TaxComponentScope::InterState->value, 'sort_order' => 3],
                ],
            ],
        ];

        DB::connection('tenant')->transaction(function () use ($presets): void {
            foreach ($presets as $preset) {
                $components = $preset['components'];
                unset($preset['components']);

                $group = TaxGroup::create([
                    ...$preset,
                    'is_active' => true,
                ]);

                $group->components()->createMany($components);
            }
        });

        return count($presets);
    }
}
